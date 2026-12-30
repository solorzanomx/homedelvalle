<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalAval;
use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Lee una identificación oficial (INE, pasaporte) subida al Portal con
 * Claude (visión) y la compara contra los datos que el cliente capturó
 * (nombre, CURP, vigencia) — para que el asesor vea de una vez si algo no
 * coincide, en vez de tener que comparar a mano cada documento.
 *
 * Solo lee imágenes (JPG/PNG) — un PDF se marca 'unreadable' sin tronar,
 * no hay soporte de lectura de PDF aquí.
 *
 * Corre síncrono justo después del upload (mismo patrón que el resto del
 * proyecto — cPanel sin queue worker, ver CONTEXTO_PROYECTO.md). Nunca debe
 * tronar la subida del documento: cualquier falla se guarda como
 * ai_verification_status = 'error' y se sigue de largo.
 */
class IdDocumentAIVerificationService
{
    /** Categorías de identificación que vale la pena verificar */
    public const ID_CATEGORIES = ['ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'aval_ine_frente', 'aval_ine_reverso', 'aval_ine_ambas'];

    /** Se lee con IA: imágenes y PDF (antes solo JPG/PNG; la INE con las dos caras suele llegar en PDF). */
    public const MIMES = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];

    public function shouldVerify(Document $document): bool
    {
        return in_array($document->category, self::ID_CATEGORIES, true);
    }

    /**
     * Para subidas del CRM (ficha del cliente, rentas, operaciones): lee la identificación, reacomoda las
     * caras y regresa un aviso para el asesor (o null). Sin cliente: detecta caras y lee datos, sin comparar.
     */
    public function leerAlSubir(Document $document, ?Client $client): ?string
    {
        if (! $this->shouldVerify($document)) {
            return null;
        }
        $antes = $document->category;
        $this->verify($document, $client);
        $document->refresh();
        if ($document->category === $antes) {
            return null;
        }

        return match (true) {
            str_ends_with($document->category, 'ine_ambas') => 'La IA detectó frente y vuelta en el mismo archivo: se guardó como identificación completa.',
            str_ends_with($document->category, 'ine_reverso') => 'La IA detectó que es la vuelta de la INE: se guardó como "Vuelta".',
            default => 'La IA detectó que es el frente de la INE: se guardó como "Frente".',
        };
    }

    public function verify(Document $document, ?Client $client): void
    {
        try {
            if (! in_array($document->mime_type, self::MIMES, true)) {
                $document->update([
                    'ai_verification_status' => 'unreadable',
                    'ai_verification_notes'  => 'Solo se puede leer automáticamente en JPG, PNG o PDF (este archivo es ' . ($document->mime_type ?: 'de otro tipo') . ').',
                ]);
                return;
            }

            $bytes = $this->readFile($document->file_path);
            if ($bytes === null) {
                $document->update([
                    'ai_verification_status' => 'error',
                    'ai_verification_notes'  => 'No se pudo leer el archivo subido.',
                ]);
                return;
            }

            $extracted = $this->extract($bytes, $document->mime_type);

            // ¿Qué caras trae? Frente y vuelta en un archivo → cuenta como identificación completa;
            // la vuelta subida en la casilla del frente (o al revés) se reacomoda (2026-11-29).
            $this->acomodarCaras($document, $extracted['caras'] ?? null);
            // La vuelta de la INE no trae nombre ni CURP: no se compara contra el cliente (antes salía "no coincide")
            if (($extracted['caras'] ?? null) === 'reverso') {
                // CIC, identificador (franja) a la ficha si faltan; lo llenado queda anotado en `_llenado`
                $extracted['_llenado'] = $this->guardarNumerosIne($document, $client, (array) $extracted);
                $document->update([
                    'ai_extracted_data'      => $extracted,
                    'ai_verification_status' => null,
                    'ai_verification_notes'  => 'Vuelta de la INE: los datos se verifican con el frente.',
                ]);
                return;
            }

            if (! $extracted || empty($extracted['legible'])) {
                $document->update([
                    'ai_extracted_data'       => $extracted,
                    'ai_verification_status'  => 'unreadable',
                    'ai_verification_notes'   => 'La imagen no es lo bastante clara para leer los datos automáticamente.',
                ]);
                return;
            }

            // Foto tipo "hoja completa con la credencial chiquita en medio" —
            // el modelo puede leer los datos igual, pero con menos
            // confianza que una foto encuadrada. Se marca para que el
            // asesor lo sepa, en vez de dar por buena una lectura al
            // límite de lo legible.
            // (No aplica a PDF ni a frente y vuelta juntos: ahí las credenciales ocupan una parte de la hoja a propósito.)
            if (array_key_exists('documento_ocupa_mayoria_imagen', $extracted) && $extracted['documento_ocupa_mayoria_imagen'] === false
                && $document->mime_type !== 'application/pdf' && ($extracted['caras'] ?? null) !== 'ambas') {
                $document->update([
                    'ai_extracted_data'      => $extracted,
                    'ai_verification_status' => 'unreadable',
                    'ai_verification_notes'  => 'La identificación se ve muy pequeña dentro de la foto (parece tener mucho espacio alrededor). Pide una foto donde la identificación llene el encuadre — con el botón "Usar cámara" del Portal queda bien de una vez.',
                ]);
                return;
            }

            // INE del aval: se compara contra el AVAL capturado, nunca contra el inquilino (incidente 2026-12-27,
            // renta #13: la INE del aval salía «no coincide» con el nombre y CURP del inquilino).
            if (self::esDelAval($document)) {
                [$status, $notes] = $this->compararConAval($extracted, $document, $client);
            } else {
                // Sin cliente (documento de una operación): se leen los datos, sin comparar contra nadie
                [$status, $notes] = $client ? $this->compare($extracted, $client) : [null, 'Leída por la IA (sin cliente para comparar).'];
            }

            // Lo leído llena la ficha SOLO donde está vacía, y DESPUÉS de comparar: así nunca sale ✓ contra sí mismo (2026-12-29)
            $extracted['_llenado'] = $this->guardarNumerosIne($document, $client, (array) $extracted);
            $document->update([
                'ai_extracted_data'      => $extracted,
                'ai_verification_status' => $status,
                'ai_verification_notes'  => $notes,
            ]);
        } catch (\Throwable $e) {
            Log::warning('IdDocumentAIVerificationService falló', [
                'document_id' => $document->id,
                'error'       => $e->getMessage(),
            ]);
            $document->update([
                'ai_verification_status' => 'error',
                'ai_verification_notes'  => 'No se pudo verificar automáticamente en este momento.',
            ]);
        }
    }

    /**
     * Reacomoda la categoría según las caras que detectó la IA. Solo INE (frente/vuelta/ambas); el pasaporte
     * y la categoría genérica "identificacion" no se tocan. Nunca pisa una cara que ya existe en el mismo
     * expediente: si ya hay una "Vuelta", una segunda vuelta subida como "Frente" se deja donde está.
     */
    public function acomodarCaras(Document $document, ?string $caras): ?string
    {
        $aval = str_starts_with((string) $document->category, 'aval_');
        $pre = $aval ? 'aval_' : '';
        if (! in_array($document->category, [$pre . 'ine_frente', $pre . 'ine_reverso'], true)) {
            return null;
        }
        $nueva = match ($caras) {
            'ambas' => $pre . 'ine_ambas',
            'reverso' => $pre . 'ine_reverso',
            'frente' => $pre . 'ine_frente',
            default => null,
        };
        if (! $nueva || $nueva === $document->category) {
            return null;
        }
        if ($caras !== 'ambas') {
            $yaExiste = Document::where('id', '!=', $document->id)->where('category', $nueva)
                ->where('client_id', $document->client_id)
                ->when($document->rental_process_id, fn ($q) => $q->where('rental_process_id', $document->rental_process_id))
                ->where('status', '!=', 'rejected')->exists();
            if ($yaExiste) {
                return null;
            }
        }
        $antes = $document->category;
        $document->update([
            'category' => $nueva,
            'label' => ($document->label === (Document::CATEGORIES[$antes] ?? null)) ? Document::CATEGORIES[$nueva] : $document->label,
        ]);
        \App\Models\DocumentEvent::log($document, 'reclasificado',
            'La IA detectó ' . ($caras === 'ambas' ? 'frente y vuelta en el mismo archivo' : 'la ' . ($caras === 'reverso' ? 'vuelta' : 'cara del frente'))
            . ': ' . (Document::CATEGORIES[$antes] ?? $antes) . ' → ' . Document::CATEGORIES[$nueva]);

        return $nueva;
    }

    /**
     * «🔎 Leer los números de su INE» (2026-12-29): vuelve a leer una INE YA subida solo para sacar CIC, identificador y
     * clave de elector y guardarlos si faltan. No cambia el estado de revisión del documento.
     *
     * @return array|null lo leído
     */
    public function leerNumeros(Document $document, ?Client $client = null): ?array
    {
        if (! in_array($document->mime_type, self::MIMES, true)) {
            return null;
        }
        $bytes = $this->readFile($document->file_path);
        $data = $bytes ? $this->extract($bytes, $document->mime_type) : null;
        if ($data) {
            $data['_llenado'] = array_values(array_unique(array_merge((array) ($document->ai_extracted_data['_llenado'] ?? []),
                $this->guardarNumerosIne($document, $client, $data))));
            $document->update(['ai_extracted_data' => $data]);
        }

        return $data;
    }

    private function readFile(string $path): ?string
    {
        return \App\Support\SecureFiles::get($path);
    }

    private function extract(string $bytes, string $mimeType): ?array
    {
        $prompt = <<<'PROMPT'
Esta imagen o PDF es una identificación oficial mexicana (INE/IFE, pasaporte, o cédula profesional). Extrae estos datos y responde ÚNICAMENTE con un JSON válido, sin texto adicional, con esta forma exacta:

{
  "legible": true|false,
  "documento_ocupa_mayoria_imagen": true|false,
  "tipo_documento": "INE" | "pasaporte" | "cedula_profesional" | "otro" | null,
  "caras": "frente" | "reverso" | "ambas" | "no_aplica",
  "nombre_completo": "string o null",
  "apellido_paterno": "string o null (INE: primer renglón de NOMBRE)",
  "apellido_materno": "string o null (INE: segundo renglón de NOMBRE; null si no tiene)",
  "nombres": "string o null (INE: tercer renglón de NOMBRE)",
  "sexo": "H" | "M" | "X" | null,
  "domicilio_texto": "string: el DOMICILIO del frente de la INE tal cual, en una línea, o null",
  "domicilio": {"calle_numero": "calle, número e interior", "colonia": "string", "codigo_postal": "5 dígitos", "alcaldia_municipio": "string", "estado": "string"} o null,
  "emision": "string o null (frente: EMISIÓN, si aparece)",
  "curp": "string (18 caracteres) o null",
  "clave_elector": "string (18 caracteres, frente de la INE, junto a «CLAVE DE ELECTOR») o null",
  "cic": "string (9 dígitos del reverso de la INE: los que siguen a «IDMEX» en el primer renglón de la franja de letras) o null",
  "franja_linea1": "string: el primer renglón COMPLETO de la franja de letras del reverso de la INE, tal cual (empieza con IDMEX, con sus < ), o null",
  "franja_linea2": "string: el segundo renglón COMPLETO de la franja del reverso, tal cual (con sus < ), o null",
  "franja_linea3": "string: el tercer renglón COMPLETO de la franja del reverso (apellidos y nombre con < ), o null",
  "modelo": "D" | "E_o_posterior" | null,
  "fecha_nacimiento": "YYYY-MM-DD o null",
  "vigencia_mes": número 1-12 o null,
  "vigencia_anio": número YYYY o null
}

Reglas:
- "legible" es false si la imagen está borrosa, incompleta, o no es una identificación oficial — en ese caso los demás campos van null.
- "documento_ocupa_mayoria_imagen" es false si la identificación se ve chica dentro de la foto (por ejemplo, una hoja tamaño carta fotografiada completa con la credencial en el centro, dejando mucho fondo/mesa/mano alrededor). Es true solo si la identificación llena la mayor parte del encuadre, con poco margen alrededor.
- "caras" (solo INE/IFE): "frente" si se ve solo el lado con foto y nombre; "reverso" si se ve solo el lado de atrás (código de barras/QR, huella); "ambas" si en la imagen o en el PDF (en una o en varias páginas) aparecen los dos lados. Para pasaporte u otros documentos: "no_aplica". Si es "reverso", nombre_completo y curp pueden ir null.
- Vigencia: la INE solo trae AÑOS («VIGENCIA 2019 - 2029»): pon vigencia_anio = el último (2029) y vigencia_mes = null. Pasaporte: mes y año de su fecha de caducidad.
- Nombre de la INE: los tres renglones de NOMBRE van en apellido_paterno, apellido_materno y nombres, tal como están escritos.
- Domicilio, sexo y emisión: solo lo que se lee en el frente; si no se lee con claridad, null.
- Si el documento es una identificación mexicana pero no trae CURP visible (ej. pasaporte), deja curp en null, no lo inventes.
- "modelo": "D" si el reverso NO tiene códigos QR (credencial anterior a 2014, dice IFE); "E_o_posterior" si tiene códigos QR. null si no se ve el reverso.
- "clave_elector" solo en INE/IFE y solo si se lee completa (6 letras, 8 números, H o M, 3 números); "cic" solo si se ve el reverso. Si no se leen con claridad, null: no los inventes.
- No agregues explicación, comentarios ni texto fuera del JSON.
PROMPT;

        $provider = new AnthropicProvider();
        $mediaType = $mimeType === 'image/jpg' ? 'image/jpeg' : $mimeType;

        $raw = $provider->completeVision(base64_encode($bytes), $mediaType, $prompt, null, ['_service' => 'portal.id_verification', 'max_tokens' => 2000]);

        // El modelo a veces envuelve el JSON en ```json ... ``` pese a la instrucción — recortar.
        if (preg_match('/\{.*\}/s', $raw, $m)) {
            $raw = $m[0];
        }

        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Llena la ficha de la persona (o del aval) con lo que trae su INE, SOLO donde está vacío: nunca reemplaza lo
     * capturado (para eso está [Usar] en «🪪 Lo que dice su INE», con una persona decidiendo). 2026-12-29:
     * clave de elector, CIC, identificador, CURP, nombre en 3 partes, nacimiento, sexo y vigencia. El domicilio NO:
     * el contrato lleva el de su comprobante (el de la INE solo se sugiere).
     *
     * @return string[] campos llenados (se anotan en `ai_extracted_data._llenado` del documento)
     */
    public function guardarNumerosIne(Document $document, ?Client $client, array $extracted): array
    {
        if (empty($extracted['legible']) || ! in_array($extracted['tipo_documento'] ?? 'INE', ['INE', null], true)) {
            return [];
        }
        $quien = self::esDelAval($document) ? self::avalDe($document, $client) : ($client ?? $document->client);
        if (! $quien) {
            return [];
        }
        $cambios = array_filter(\App\Support\SuIne::paraLlenar($quien, $extracted), fn ($v) => $v !== null && $v !== '');
        if ($cambios) {
            $quien->forceFill($cambios)->save();
        }

        return array_keys($cambios);
    }

    public static function esDelAval(Document $document): bool
    {
        return str_starts_with((string) $document->category, 'aval_');
    }

    /** El aval del trato del documento (o, sin trato, el último aval del inquilino). */
    public static function avalDe(Document $document, ?Client $client = null): ?RentalAval
    {
        if ($document->rental_process_id) {
            $aval = RentalAval::where('rental_process_id', $document->rental_process_id)->latest()->first();
            if ($aval) {
                return $aval;
            }
        }
        $clientId = $client?->id ?? $document->client_id;

        return $clientId ? RentalAval::where('client_id', $clientId)->latest()->first() : null;
    }

    /**
     * Compara la INE del aval contra los datos del aval (nombre y CURP de rental_avales; si no hay registro, el nombre
     * escrito en el trato). Si el aval no tiene CURP capturado, toma el de su INE (nunca reemplaza uno escrito).
     *
     * @return array{0: ?string, 1: string}
     */
    public function compararConAval(array $extracted, Document $document, ?Client $client = null): array
    {
        $aval = self::avalDe($document, $client);
        $nombre = $aval?->name;
        if (! $nombre && $document->rental_process_id) {
            $nombre = \App\Models\RentalProcess::whereKey($document->rental_process_id)->value('aval_nombre');
        }

        $curpIne = strtoupper(trim((string) ($extracted['curp'] ?? '')));
        if ($aval && ! $aval->curp && preg_match('/^[A-Z0-9]{18}$/', $curpIne)) {
            $aval->update(['curp' => $curpIne]);
        }

        if (! $nombre && ! $aval?->curp) {
            $leido = trim(($extracted['nombre_completo'] ?? '') . ($curpIne ? " · CURP {$curpIne}" : ''));

            return [null, 'INE del aval' . ($leido ? " ({$leido})" : '') . '. Captura los datos del aval para compararla.'];
        }

        [$status, $notes] = $this->compararCon($extracted, (string) $nombre, (string) $aval?->curp);

        return [$status, 'Aval: ' . $notes];
    }

    /**
     * Vuelve a comparar las identificaciones ya leídas (sin llamar a la IA) cuando cambian los datos con los que se
     * comparan: si el CURP o el nombre se corrigieron después de subir la INE, el aviso «no coincide» viejo se quitaba
     * solo hasta volver a subirla (incidente 2026-12-27).
     */
    public function recomparar(Client $client): int
    {
        $n = 0;
        Document::where('client_id', $client->id)
            // También la constancia de CURP (CurpDocumentAIExtractionService compara igual): se quedaba con el «no coincide» viejo
            ->whereIn('category', array_merge(array_values(array_filter(self::ID_CATEGORIES, fn($c) => ! str_starts_with($c, 'aval_'))), ['curp']))
            ->whereNotNull('ai_extracted_data')
            ->get()
            ->each(function (Document $d) use ($client, &$n) {
                $data = $d->ai_extracted_data;
                if (! is_array($data) || empty($data['legible']) || ($data['caras'] ?? null) === 'reverso'
                    || ! in_array($d->ai_verification_status, ['match', 'mismatch', 'expired'], true)) {
                    return;
                }
                [$status, $notes] = $this->compare($data, $client);
                if ($d->category === 'curp' && empty($data['es_constancia_curp'])) {
                    $notes .= ' No parece la constancia oficial de CURP.';
                }
                if ($status !== $d->ai_verification_status || $notes !== $d->ai_verification_notes) {
                    $d->update(['ai_verification_status' => $status, 'ai_verification_notes' => $notes]);
                    $n++;
                }
            });

        return $n;
    }

    /** Lo mismo para las INE del aval cuando se corrigen sus datos. */
    public function recompararAval(RentalAval $aval): int
    {
        $n = 0;
        Document::query()
            ->where(function ($q) use ($aval) {
                $aval->rental_process_id ? $q->where('rental_process_id', $aval->rental_process_id) : $q->where('client_id', $aval->client_id);
            })
            ->whereIn('category', ['aval_ine_frente', 'aval_ine_ambas'])
            ->whereNotNull('ai_extracted_data')
            ->get()
            ->each(function (Document $d) use (&$n) {
                $data = $d->ai_extracted_data;
                if (! is_array($data) || empty($data['legible']) || ($data['caras'] ?? null) === 'reverso') {
                    return;
                }
                [$status, $notes] = $this->compararConAval($data, $d);
                if ($status !== $d->ai_verification_status || $notes !== $d->ai_verification_notes) {
                    $d->update(['ai_verification_status' => $status, 'ai_verification_notes' => $notes]);
                    $n++;
                }
            });

        return $n;
    }

    /** @return array{0: string, 1: string} [status, notes] */
    public function compare(array $extracted, Client $client): array
    {
        return $this->compararCon($extracted, (string) $client->name, (string) $client->curp);
    }

    /** @return array{0: string, 1: string} [status, notes] */
    private function compararCon(array $extracted, string $nombreRegistrado, string $curpRegistrado): array
    {
        $notes = [];
        $hasMismatch = false;

        // Nombre — comparación por tokens (no exacta: acentos, orden, nombres compuestos)
        $extractedName = $this->normalizeName($extracted['nombre_completo'] ?? '');
        $clientName    = $this->normalizeName($nombreRegistrado);
        if ($extractedName && $clientName) {
            $extractedTokens = array_filter(explode(' ', $extractedName));
            $clientTokens    = array_filter(explode(' ', $clientName));
            $overlap = count(array_intersect($extractedTokens, $clientTokens));
            $minTokens = min(count($extractedTokens), count($clientTokens));
            if ($minTokens > 0 && $overlap / $minTokens < 0.6) {
                $hasMismatch = true;
                $notes[] = "Nombre no coincide (documento: \"{$extracted['nombre_completo']}\" vs registrado: \"{$nombreRegistrado}\").";
            } else {
                $notes[] = 'Nombre coincide.';
            }
        }

        // CURP
        $extractedCurp = strtoupper(trim($extracted['curp'] ?? ''));
        $clientCurp    = strtoupper(trim($curpRegistrado));
        if ($extractedCurp && $clientCurp) {
            if ($extractedCurp !== $clientCurp) {
                $hasMismatch = true;
                $notes[] = "CURP no coincide (documento: {$extractedCurp} vs registrado: {$clientCurp}).";
            } else {
                $notes[] = 'CURP coincide.';
            }
        }

        // Vigencia
        $isExpired = false;
        $vm = $extracted['vigencia_mes'] ?? null;
        $vy = $extracted['vigencia_anio'] ?? null;
        if ($vy) {   // INE: solo año → hasta el 31 de diciembre (igual que la Lista Nominal)
            $vm = $vm ?: 12;
            $expiry = \Carbon\Carbon::create((int) $vy, (int) $vm, 1)->endOfMonth();
            $isExpired = $expiry->isPast();
            $notes[] = $isExpired
                ? "Identificación vencida ({$vm}/{$vy})."
                : "Vigente hasta {$vm}/{$vy}.";
        }

        if ($isExpired) {
            $status = 'expired';
        } elseif ($hasMismatch) {
            $status = 'mismatch';
        } else {
            $status = 'match';
        }

        return [$status, implode(' ', $notes)];
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtoupper(trim($name));
        $name = strtr($name, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N']);
        return preg_replace('/\s+/', ' ', $name) ?? '';
    }
}
