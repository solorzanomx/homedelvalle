<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalAval;
use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Support\Facades\Log;

/**
 * Lee la captura del resultado de la Lista Nominal del INE y la coteja contra la persona (2026-12-29,
 * docs/funcionalidades/verificacion-ine.md). La página del INE no muestra el nombre, pero la clave de elector lo trae
 * codificado: iniciales (letra + 1.ª consonante interna de paterno, materno y nombre), fecha de nacimiento AAMMDD,
 * entidad y sexo; se compara con el CURP, la fecha de nacimiento y los apellidos de la ficha.
 * Es una ayuda: nada aquí rechaza ni aprueba solo; el asesor decide.
 */
class CotejoIne
{
    /** @return array|null lo que dice la captura del INE */
    public static function leerCaptura(Document $doc): ?array
    {
        try {
            if (! in_array($doc->mime_type, ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'], true)) {
                return null;
            }
            $bytes = SecureFiles::get($doc->file_path);
            if (! $bytes) {
                return null;
            }
            $prompt = <<<'PROMPT'
Esta imagen o PDF debería ser la pantalla de resultado de la consulta «¿Está vigente tu credencial?» de la Lista Nominal del INE (listanominal.ine.mx). Responde ÚNICAMENTE con un JSON válido:
{
  "es_resultado_ine": true|false,
  "vigente": true|false|null,
  "cic": "9 dígitos o null",
  "clave_elector": "18 caracteres o null",
  "numero_emision": "número o null",
  "ocr": "dígitos o null",
  "anio_registro": "AAAA o null",
  "anio_emision": "AAAA o null",
  "valida_hasta": "AAAA-MM-DD o null",
  "fecha_consulta": "AAAA-MM-DD o null"
}
Reglas: "vigente" es true si dice «SÍ VIGENTE» / «Está vigente como medio de identificación», false si dice que NO está vigente o no se encontró; null si no se ve. Copia los números tal cual; si no aparecen, null. Sin texto fuera del JSON.
PROMPT;
            $raw = (new AnthropicProvider())->completeVision(base64_encode($bytes), $doc->mime_type === 'image/jpg' ? 'image/jpeg' : $doc->mime_type,
                $prompt, null, ['_service' => 'crm.verificacion_ine']);
            if (preg_match('/\{.*\}/s', (string) $raw, $m)) {
                $raw = $m[0];
            }
            $data = json_decode((string) $raw, true);

            return is_array($data) && ! empty($data['es_resultado_ine']) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning('CotejoIne::leerCaptura falló', ['document_id' => $doc->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Desarma la clave de elector: iniciales, nacimiento, entidad, sexo. */
    public static function desarmarClave(?string $clave): ?array
    {
        $c = strtoupper(preg_replace('/\s+/', '', (string) $clave));
        if (! preg_match('/^([A-Z]{6})(\d{2})(\d{2})(\d{2})(\d{2})([HMX])(\d{3})$/', $c, $m)) {
            return null;
        }
        $yy = (int) $m[2];
        $anio = $yy > (int) now()->format('y') ? 1900 + $yy : 2000 + $yy;

        return ['iniciales' => $m[1], 'nacimiento' => sprintf('%04d-%02d-%02d', $anio, $m[3], $m[4]), 'entidad' => $m[5], 'sexo' => $m[6]];
    }

    /** Iniciales como las arma el INE: 1.ª letra + 1.ª consonante interna de paterno, materno y primer nombre. */
    public static function iniciales(?string $paterno, ?string $materno, ?string $nombre): ?string
    {
        $parte = function (?string $t): ?string {
            $t = mb_strtoupper(trim((string) $t), 'UTF-8');
            $t = preg_replace('/^(DE LOS|DE LAS|DE LA|DEL|DE|LA|LAS|LOS|MC|MAC|VAN|VON|Y)\s+/u', '', $t);
            // La Ñ interna no cuenta como consonante para el INE (MUÑOZ → MZ, caso real 2026-12-30): se quita antes de
            // pasar a ASCII, que la volvería N
            $t = mb_substr($t, 0, 1) . str_replace('Ñ', '', mb_substr($t, 1));
            $t = strtoupper(\Illuminate\Support\Str::ascii($t));
            $t = preg_replace('/[^A-Z]/', '', strtok($t ?: ' ', ' ') ?: '');
            if ($t === '') {
                return null;
            }
            preg_match('/[B-DF-HJ-NP-TV-Z]/', substr($t, 1), $c);

            return $t[0] . ($c[0] ?? 'X');
        };
        $p = [$parte($paterno), $parte($materno), $parte($nombre)];

        return in_array(null, $p, true) ? null : implode('', $p);
    }

    /**
     * Cotejo de lo leído contra la persona: cada renglón [texto, estado ok|mal|aviso|info].
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public static function cotejar(array $l, Client|RentalAval $p): array
    {
        $out = [];
        $out[] = match ($l['vigente'] ?? null) {
            true => ['Vigente' . (! empty($l['valida_hasta']) ? ' hasta ' . \Illuminate\Support\Carbon::parse($l['valida_hasta'])->format('d/m/Y') : ''), 'ok'],
            false => ['El INE dice que NO está vigente', 'mal'],
            default => ['No se alcanzó a leer si está vigente', 'aviso'],
        };
        // Siempre los 9 dígitos después de «IDMEX» (el 10.º es verificador), de los dos lados
        $cic = (string) \App\Support\VerificarIne::cic($l['cic'] ?? null);
        $cicP = $p->id_type === 'pasaporte' ? '' : (string) (\App\Support\VerificarIne::cic($p->id_number) ?? preg_replace('/\D/', '', (string) $p->id_number));
        if ($cic && $cicP) {
            $out[] = $cic === $cicP ? ['CIC coincide con su INE', 'ok'] : ["CIC distinto: el INE dice {$cic}, la ficha {$cicP}", 'mal'];
        }
        $clave = strtoupper((string) ($l['clave_elector'] ?? ''));
        $claveP = strtoupper((string) $p->clave_elector);
        if ($clave && $claveP) {
            $out[] = $clave === $claveP ? ['Clave de elector coincide', 'ok'] : ["Clave de elector distinta: el INE dice {$clave}, la ficha {$claveP}", 'mal'];
        }
        $d = self::desarmarClave($clave ?: $claveP);
        if ($d) {
            [$pat, $mat, $nom] = self::partesNombre($p);
            $ini = self::iniciales($pat, $mat, $nom);
            if ($ini) {
                $out[] = $ini === $d['iniciales'] ? ["Iniciales de la clave ({$d['iniciales']}) coinciden con su nombre", 'ok']
                    : ["Iniciales de la clave ({$d['iniciales']}) no cuadran con el nombre registrado ({$ini}): revisa nombres compuestos o el orden", 'aviso'];
            }
            $curp = strtoupper((string) $p->curp);
            $nacP = preg_match('/^[A-Z]{4}(\d{6})([HMX])/', $curp, $cm)
                ? \Illuminate\Support\Carbon::createFromFormat('ymd', $cm[1])->format('Y-m-d') : ($p->birth_date ?? null ? \Illuminate\Support\Carbon::parse($p->birth_date)->format('Y-m-d') : null);
            if ($nacP) {
                $f = \Illuminate\Support\Carbon::parse($d['nacimiento'])->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
                $out[] = substr($nacP, 2) === substr($d['nacimiento'], 2) ? ["Fecha de nacimiento ({$f}) coincide con su CURP", 'ok']
                    : ["Fecha de nacimiento de la clave ({$f}) distinta a la de su CURP/ficha", 'mal'];
            }
            $sexoP = $cm[2] ?? ($p->gender ?? null);
            if ($sexoP) {
                $out[] = $sexoP === $d['sexo'] ? ['Sexo coincide (' . ($d['sexo'] === 'H' ? 'hombre' : 'mujer') . ')', 'ok'] : ['Sexo de la clave distinto al de su CURP/ficha', 'mal'];
            }
        }
        if (! empty($l['numero_emision'])) {
            $out[] = ['Número de emisión ' . $l['numero_emision'] . ': debe coincidir con «EMISIÓN» del frente de su credencial', 'info'];
        }

        return $out;
    }

    /** [paterno, materno, primer nombre]: de los datos legales; si no hay, del nombre completo (últimas dos palabras = apellidos). */
    public static function partesNombre(Client|RentalAval $p): array
    {
        if ($p instanceof Client && $p->last_name_paterno) {
            return [$p->last_name_paterno, $p->last_name_materno, $p->first_name ?: $p->name];
        }
        $w = preg_split('/\s+/', trim((string) $p->name));
        if (count($w) < 3) {
            return [$w[1] ?? null, null, $w[0] ?? null];
        }

        return [$w[count($w) - 2], $w[count($w) - 1], $w[0]];
    }

    /** ¿Todo lo comparable salió bien? (para «corroborada» en el Resultado de la investigación) */
    public static function corroborada(?array $cotejo): bool
    {
        $estados = array_column((array) $cotejo, 1);

        return $estados && ! in_array('mal', $estados, true) && in_array('ok', $estados, true) && count(array_keys($estados, 'ok')) >= 3;
    }
}
