<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalAval;
use App\Models\RentalProcess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 🪪 Lo que dice su INE (2026-12-29, docs/funcionalidades/verificacion-ine.md).
 *
 * Junta lo que la IA leyó del frente y de la vuelta de la INE de una persona (cliente o aval) y lo comprueba:
 *  a) la INE contra sí misma: nombre del frente = renglón 3 de la franja; nacimiento y sexo iguales en frente, franja,
 *     CURP y clave de elector; vigencia del frente = vencimiento de la franja; iniciales de la clave; dígito del CURP;
 *  b) la INE contra la ficha: nombre, CURP, clave, CIC, identificador, nacimiento, vigencia y domicilio;
 *  c) la consulta en la Lista Nominal (VerificarIne).
 * Llena la ficha SOLO donde está vacía (paraLlenar) y ofrece [Usar] para reemplazar, siempre con una persona decidiendo.
 * Lo que no usamos (sección, localidad, año de registro, QR, huella) no se guarda: minimización de datos.
 */
class SuIne
{
    public const CATS_CLIENTE = ['ine_frente', 'ine_reverso', 'ine_ambas', 'identificacion'];

    public const CATS_AVAL = ['aval_ine_frente', 'aval_ine_reverso', 'aval_ine_ambas'];

    /** Campos que [Usar] puede poner desde la INE. */
    public const USABLES = ['nombre', 'curp', 'clave_elector', 'cic', 'identificador', 'nacimiento', 'sexo', 'vigencia', 'domicilio'];

    /** INE leídas (legibles, no rechazadas) de la persona, la más reciente primero. */
    public static function documentos(Client|RentalAval $p): Collection
    {
        $q = $p instanceof RentalAval
            ? Document::query()->whereIn('category', self::CATS_AVAL)->where(fn ($w) => $p->rental_process_id
                ? $w->where('rental_process_id', $p->rental_process_id) : $w->where('client_id', $p->client_id))
            : Document::query()->where('client_id', $p->id)->whereIn('category', self::CATS_CLIENTE);

        return $q->where('status', '!=', 'rejected')->whereNotNull('ai_extracted_data')->latest()->latest('id')->get()
            ->filter(fn (Document $d) => is_array($d->ai_extracted_data) && ! empty($d->ai_extracted_data['legible'])
                && in_array($d->ai_extracted_data['tipo_documento'] ?? 'INE', ['INE', null], true))->values();
    }

    /** Lo que dice su INE (frente + vuelta). null si no hay INE leída. */
    public static function leer(Client|RentalAval $p): ?array
    {
        $docs = self::documentos($p);
        $frente = $docs->first(fn ($d) => ($d->ai_extracted_data['caras'] ?? 'frente') !== 'reverso'
            && (! empty($d->ai_extracted_data['curp']) || ! empty($d->ai_extracted_data['nombre_completo']) || ! empty($d->ai_extracted_data['clave_elector'])));
        $vuelta = $docs->first(fn ($d) => ! empty($d->ai_extracted_data['franja_linea1']));
        if (! $frente && ! $vuelta) {
            return null;
        }

        return self::desdeLectura((array) $frente?->ai_extracted_data, (array) $vuelta?->ai_extracted_data)
            + ['documento_frente' => $frente?->id, 'documento_vuelta' => $vuelta?->id];
    }

    /** Arma la lectura a partir del JSON del frente y el de la vuelta (pueden ser el mismo: «ambas»). */
    public static function desdeLectura(array $f, array $v = []): array
    {
        $v = $v ?: $f;
        $franja = self::franja($v['franja_linea1'] ?? $f['franja_linea1'] ?? null, $v['franja_linea2'] ?? $f['franja_linea2'] ?? null,
            $v['franja_linea3'] ?? $f['franja_linea3'] ?? null, ($v['modelo'] ?? null) === 'D' ? 'D' : null);
        $dom = array_filter(array_map(fn ($x) => is_string($x) ? trim($x) : null, (array) ($f['domicilio'] ?? [])));
        $sexo = strtoupper(substr(trim((string) ($f['sexo'] ?? '')), 0, 1));

        return [
            'paterno' => self::txt($f['apellido_paterno'] ?? null),
            'materno' => self::txt($f['apellido_materno'] ?? null),
            'nombres' => self::txt($f['nombres'] ?? null),
            'nombre_completo' => self::txt($f['nombre_completo'] ?? null),
            'curp' => self::codigo($f['curp'] ?? null, '/^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/'),
            'clave_elector' => self::codigo($f['clave_elector'] ?? null, '/^[A-Z]{6}\d{8}[HMX]\d{3}$/'),
            'nacimiento' => self::fecha($f['fecha_nacimiento'] ?? null),
            'sexo' => in_array($sexo, ['H', 'M', 'X'], true) ? $sexo : null,
            'vigencia_anio' => ($a = (int) ($f['vigencia_anio'] ?? $v['vigencia_anio'] ?? 0)) >= 2000 ? $a : null,
            'emision' => self::txt($f['emision'] ?? null),
            'domicilio' => $dom ?: null,
            'domicilio_texto' => self::txt($f['domicilio_texto'] ?? null) ?: ($dom ? implode(', ', $dom) : null),
            'franja' => $franja,
            'llenado' => array_values(array_unique(array_merge((array) ($f['_llenado'] ?? []), (array) ($v['_llenado'] ?? [])))),
        ];
    }

    /**
     * Los 3 renglones de la franja del reverso. Renglón 2: nacimiento AAMMDD + dígito + sexo + vencimiento AAMMDD +
     * dígito + «MEX» + emisión; renglón 3: APELLIDOS<<NOMBRES.
     */
    public static function franja(?string $l1, ?string $l2, ?string $l3, ?string $modelo = null): array
    {
        $out = VerificarIne::deFranja($l1, $modelo) + ['nacimiento' => null, 'sexo' => null, 'vence' => null, 'emision' => null, 'apellidos' => null, 'nombres' => null];
        $l2 = strtoupper(preg_replace('/\s+/', '', (string) $l2));
        if (preg_match('/^(\d{6})\d([HMFX<])(\d{6})\d(?:MEX)?<*(\d{1,2})?/', $l2, $m)) {
            $out['nacimiento'] = self::aammdd($m[1], true);
            $out['sexo'] = ['H' => 'H', 'M' => 'M', 'F' => 'M', 'X' => 'X'][$m[2]] ?? null;
            $out['vence'] = self::aammdd($m[3], false);
            $out['emision'] = isset($m[4]) && $m[4] !== '' ? (string) (int) $m[4] : null;
        }
        $l3 = strtoupper(preg_replace('/\s+/', '', (string) $l3));
        if (str_contains($l3, '<<')) {
            [$ap, $no] = explode('<<', $l3, 2);
            $out['apellidos'] = trim(str_replace('<', ' ', $ap)) ?: null;
            $out['nombres'] = trim(preg_replace('/\s+/', ' ', str_replace('<', ' ', $no))) ?: null;
        }

        return $out;
    }

    /** Dígito verificador del CURP (RENAPO): suma ponderada de los 17 primeros. */
    public static function curpDigitoOk(string $curp): ?bool
    {
        $curp = strtoupper($curp);
        if (! preg_match('/^[A-Z0-9Ñ]{17}\d$/u', $curp)) {
            return null;
        }
        $tabla = '0123456789ABCDEFGHIJKLMN' . 'Ñ' . 'OPQRSTUVWXYZ';
        $suma = 0;
        for ($i = 0; $i < 17; $i++) {
            $pos = mb_strpos($tabla, mb_substr($curp, $i, 1));
            if ($pos === false) {
                return null;
            }
            $suma += $pos * (18 - $i);
        }

        return (10 - $suma % 10) % 10 === (int) substr($curp, -1);
    }

    /**
     * Las comprobaciones, una fila por dato: [grupo ine|ficha|lista, dato, ine, ficha, estado ok|mal|aviso|info, nota, usar].
     *
     * @return array<int, array{grupo: string, dato: string, ine: ?string, ficha: ?string, estado: string, nota: string, usar: ?string}>
     */
    public static function comprobaciones(Client|RentalAval $p, ?RentalProcess $r = null, ?array $i = null): array
    {
        $i ??= self::leer($p);
        if (! $i) {
            return [];
        }
        $rows = [];
        $fila = function (string $grupo, string $dato, ?string $ine, ?string $ficha, string $estado, string $nota = '', ?string $usar = null) use (&$rows) {
            $rows[] = compact('grupo', 'dato', 'ine', 'ficha', 'estado', 'nota', 'usar');
        };
        $fr = $i['franja'];
        $curp = $i['curp'];
        $clave = $i['clave_elector'];

        // ── a) La INE contra sí misma ──
        $apIne = trim(($i['paterno'] ?? '') . ' ' . ($i['materno'] ?? ''));
        if ($fr['apellidos'] && ($apIne !== '' || $i['nombres'])) {
            $ok = self::parecido($apIne, $fr['apellidos']) && (! $i['nombres'] || ! $fr['nombres'] || self::parecido($i['nombres'], $fr['nombres']));
            $fila('ine', 'Nombre: frente y franja', trim($apIne . ' ' . $i['nombres']), $fr['apellidos'] . ' ' . $fr['nombres'], $ok ? 'ok' : 'mal',
                $ok ? 'El nombre del frente es el mismo que el de la franja del reverso' : 'El nombre del frente no es el de la franja: revisa la credencial');
        }
        $nac = array_filter([
            'frente' => $i['nacimiento'] ? Carbon::parse($i['nacimiento'])->format('ymd') : null,
            'franja' => $fr['nacimiento'] ? Carbon::parse($fr['nacimiento'])->format('ymd') : null,
            'CURP' => $curp ? substr($curp, 4, 6) : null,
            'clave' => $clave ? substr($clave, 6, 6) : null,
        ]);
        if (count($nac) >= 2) {
            $ok = count(array_unique($nac)) === 1;
            $fila('ine', 'Fecha de nacimiento', implode(' · ', array_keys($nac)), null, $ok ? 'ok' : 'mal',
                $ok ? 'Igual en ' . self::lista(array_keys($nac)) : 'No es la misma en ' . self::lista(array_keys($nac)) . ' (' . implode(' / ', $nac) . ')');
        }
        $sexo = array_filter(['frente' => $i['sexo'], 'franja' => $fr['sexo'], 'CURP' => $curp ? $curp[10] : null, 'clave' => $clave ? $clave[14] : null]);
        if (count($sexo) >= 2) {
            $ok = count(array_unique($sexo)) === 1;
            $fila('ine', 'Sexo', implode(' · ', array_keys($sexo)), null, $ok ? 'ok' : 'mal',
                $ok ? 'Igual en ' . self::lista(array_keys($sexo)) : 'No es el mismo en ' . self::lista(array_keys($sexo)));
        }
        if ($i['vigencia_anio'] && $fr['vence']) {
            $ok = (int) Carbon::parse($fr['vence'])->year === (int) $i['vigencia_anio'];
            $fila('ine', 'Vigencia: frente y franja', (string) $i['vigencia_anio'], Carbon::parse($fr['vence'])->format('d/m/Y'), $ok ? 'ok' : 'mal',
                $ok ? 'La vigencia del frente es la de la franja' : 'La vigencia del frente no es la de la franja');
        }
        if ($clave && $i['paterno'] && $i['nombres']) {
            $ini = CotejoIne::iniciales($i['paterno'], (string) $i['materno'], $i['nombres']);
            $ok = $ini === substr($clave, 0, 6);
            $fila('ine', 'Clave de elector y nombre', substr($clave, 0, 6), $ini, $ok ? 'ok' : 'aviso',
                $ok ? 'Las iniciales de la clave son las de su nombre' : 'Las iniciales de la clave no son las esperadas: revisa que estén bien leídas (hay excepciones)');
        }
        if ($curp && ($dig = self::curpDigitoOk($curp)) !== null) {
            $fila('ine', 'CURP: dígito verificador', $curp, null, $dig ? 'ok' : 'aviso',
                $dig ? 'El CURP es válido' : 'El último dígito del CURP no cuadra: revisa que esté bien leído');
        }

        // ── b) La INE contra la ficha ──
        $llenado = $i['llenado'];
        $comparar = function (string $dato, ?string $ine, ?string $ficha, string $usar, array $camposFicha, ?callable $igual = null) use ($fila, $llenado) {
            if (! $ine) {
                return;
            }
            if ($ficha === null || trim($ficha) === '') {
                $fila('ficha', $dato, $ine, null, 'aviso', 'La ficha no lo tiene', $usar);
            } elseif (($igual ?? fn ($a, $b) => self::norm($a) === self::norm($b))($ine, $ficha)) {
                $fila('ficha', $dato, $ine, $ficha, 'ok', array_intersect($camposFicha, $llenado) ? 'Se llenó con su INE' : 'Coincide con la ficha');
            } else {
                $fila('ficha', $dato, $ine, $ficha, 'mal', 'No coincide con la ficha', $usar);
            }
        };
        $nombreIne = trim(($i['nombres'] ?? '') . ' ' . $apIne) ?: $i['nombre_completo'];
        if ($p instanceof Client) {
            $fichaNombre = trim($p->first_name . ' ' . $p->last_name_paterno . ' ' . $p->last_name_materno);
            // Mismas palabras sin importar el orden (2026-12-30): cuando la lectura no separa nombre y apellidos, el nombre
            // completo viene en el orden de la INE («OLIVAREZ URIBE ANDRES») y la ficha va «Andrés Olivarez Uribe»
            $comparar('Nombre legal', $nombreIne, $fichaNombre ?: null, 'nombre', ['first_name', 'last_name_paterno', 'last_name_materno'],
                fn ($a, $b) => self::mismasPalabras($a, $b));
        } else {
            $comparar('Nombre', $nombreIne, $p->name, 'nombre', ['name'], fn ($a, $b) => self::parecido($a, $b));
        }
        $comparar('CURP', $curp, $p->curp, 'curp', ['curp']);
        $comparar('Clave de elector', $clave, $p->clave_elector, 'clave_elector', ['clave_elector']);
        $comparar('CIC', $fr['cic'], $p->id_type === 'pasaporte' ? null : (VerificarIne::cic($p->id_number) ?? $p->id_number), 'cic', ['id_number']);
        $comparar('Identificador del ciudadano', $fr['identificador'], $p->ine_identificador, 'identificador', ['ine_identificador']);
        if ($p instanceof Client) {
            $nacIne = $i['nacimiento'] ?? $fr['nacimiento'];
            $comparar('Fecha de nacimiento', $nacIne ? Carbon::parse($nacIne)->format('d/m/Y') : null,
                $p->birth_date ? Carbon::parse($p->birth_date)->format('d/m/Y') : null, 'nacimiento', ['birth_date']);
        }
        // Vigencia: vencida, o vence antes de que termine el contrato
        $vence = $i['vigencia_anio'] ? Carbon::create($i['vigencia_anio'], 12, 31) : ($fr['vence'] ? Carbon::parse($fr['vence']) : null);
        if ($vence) {
            $finContrato = $r?->lease_end_date ? Carbon::parse($r->lease_end_date) : null;
            [$e, $n] = match (true) {
                $vence->isPast() => ['mal', 'Está VENCIDA: pide una vigente antes de firmar'],
                $finContrato && $vence->lt($finContrato) => ['aviso', 'Vence antes de que termine el contrato (' . $finContrato->format('d/m/Y') . ')'],
                default => ['ok', 'Vigente'],
            };
            $fila('ficha', 'Vigencia', 'hasta ' . $vence->format('d/m/Y'), $p->id_expiry ? Carbon::parse($p->id_expiry)->format('d/m/Y') : null, $e, $n,
                ! $p->id_expiry ? 'vigencia' : null);
        }
        // Domicilio: distinto es normal (se mudó); el contrato usa el de su comprobante
        if ($i['domicilio_texto']) {
            $fichaDom = $p instanceof Client
                ? trim(implode(', ', array_filter([$p->address_street ?: $p->address, $p->address_colony, $p->address_zip])))
                : (string) $p->domicilio;
            $cpIne = $i['domicilio']['codigo_postal'] ?? null;
            $igual = $fichaDom !== '' && $cpIne && str_contains($fichaDom, $cpIne)
                && self::parecido((string) ($i['domicilio']['calle_numero'] ?? ''), $fichaDom, 0.5);
            $fila('ficha', 'Domicilio', $i['domicilio_texto'], $fichaDom ?: null, $fichaDom === '' ? 'aviso' : ($igual ? 'ok' : 'info'),
                $fichaDom === '' ? 'La ficha no lo tiene: el contrato lleva el de su comprobante de domicilio'
                    : ($igual ? 'Es el mismo de la ficha' : 'Distinto al de la ficha (normal si se mudó): el contrato lleva el de su comprobante'),
                'domicilio');
        }

        // ── c) Lista Nominal ──
        $ver = VerificarIne::ultima($p);
        $fila('lista', 'Lista Nominal del INE', $ver ? (\App\Models\VerificacionIne::RESULTADOS[$ver->resultado] ?? $ver->resultado) : null, null,
            ! $ver ? 'aviso' : ($ver->resultado === 'vigente' ? 'ok' : 'mal'),
            ! $ver ? 'Falta consultarla en la Lista Nominal (tarjeta de abajo)' : 'Consultada el ' . $ver->verificado_at?->format('d/m/Y'));

        return $rows;
    }

    /** Resumen: «INE coherente · N de M ✓» o «K cosas por revisar». */
    public static function resumen(array $rows): array
    {
        $c = collect($rows)->where('estado', '!=', 'info');
        $mal = $c->where('estado', 'mal')->count();
        $aviso = $c->where('estado', 'aviso')->count();

        return ['ok' => $c->where('estado', 'ok')->count(), 'total' => $c->count(), 'mal' => $mal, 'aviso' => $aviso,
            'coherente' => $rows && ! collect($rows)->whereIn('grupo', ['ine'])->where('estado', 'mal')->count()];
    }

    /**
     * Lo que la INE llena en la ficha si está vacío (al subirla). Nunca reemplaza; el domicilio nunca (solo sugerencia).
     */
    public static function paraLlenar(Client|RentalAval $p, array $extracted): array
    {
        $i = self::desdeLectura($extracted);
        $fr = $i['franja'];
        $vacio = fn ($campo) => $p->{$campo} === null || trim((string) $p->{$campo}) === '';
        $c = [
            'clave_elector' => $vacio('clave_elector') ? $i['clave_elector'] : null,
            'id_number' => $vacio('id_number') && $p->id_type !== 'pasaporte' ? ($fr['cic'] ?? VerificarIne::cic($extracted['cic'] ?? null)) : null,
            'ine_identificador' => $vacio('ine_identificador') ? $fr['identificador'] : null,
            'curp' => $vacio('curp') ? $i['curp'] : null,
            'id_expiry' => $vacio('id_expiry') && $i['vigencia_anio'] ? $i['vigencia_anio'] . '-12-31' : null,
        ];
        if ($p instanceof Client && ! $p->is_company) {
            if ($vacio('first_name') && $vacio('last_name_paterno') && $vacio('last_name_materno') && $i['nombres'] && $i['paterno']) {
                $c += ['first_name' => self::titulo($i['nombres']), 'last_name_paterno' => self::titulo($i['paterno']),
                    'last_name_materno' => $i['materno'] ? self::titulo($i['materno']) : null];
            }
            $nac = $i['nacimiento'] ?? $fr['nacimiento'];
            $c['birth_date'] = $vacio('birth_date') && $nac ? $nac : null;
            $c['gender'] = $vacio('gender') && in_array($i['sexo'], ['H', 'M'], true) ? $i['sexo'] : null;
        }

        return $c;
    }

    /** [Usar]: lo que la INE pone en la ficha para ese dato (reemplaza; lo decide una persona). */
    public static function usar(Client|RentalAval $p, string $campo, ?array $i = null): array
    {
        $i ??= self::leer($p);
        abort_unless($i && in_array($campo, self::USABLES, true), 422);
        $fr = $i['franja'];
        $nac = $i['nacimiento'] ?? $fr['nacimiento'];
        $dom = (array) $i['domicilio'];
        $cambios = match ($campo) {
            'nombre' => $p instanceof Client
                ? ['first_name' => self::titulo($i['nombres']), 'last_name_paterno' => self::titulo($i['paterno']), 'last_name_materno' => self::titulo($i['materno'])]
                : ['name' => self::titulo(trim($i['nombres'] . ' ' . $i['paterno'] . ' ' . $i['materno']) ?: $i['nombre_completo'])],
            'curp' => ['curp' => $i['curp']],
            'clave_elector' => ['clave_elector' => $i['clave_elector']],
            'cic' => ['id_number' => $fr['cic']],
            'identificador' => ['ine_identificador' => $fr['identificador']],
            'nacimiento' => $p instanceof Client ? ['birth_date' => $nac] : [],
            'sexo' => $p instanceof Client ? ['gender' => $i['sexo']] : [],
            'vigencia' => ['id_expiry' => $i['vigencia_anio'] ? $i['vigencia_anio'] . '-12-31' : ($fr['vence'] ?? null)],
            'domicilio' => $p instanceof Client
                ? ['address_street' => self::titulo($dom['calle_numero'] ?? null), 'address_colony' => self::titulo($dom['colonia'] ?? null),
                    'address_municipality' => self::titulo($dom['alcaldia_municipio'] ?? null), 'address_state' => self::titulo($dom['estado'] ?? null),
                    'address_zip' => $dom['codigo_postal'] ?? null]
                : ['domicilio' => self::titulo($i['domicilio_texto'])],
        };

        return array_filter($cambios, fn ($v) => $v !== null && $v !== '');
    }

    // ── utilidades ──

    public static function norm(?string $t): string
    {
        $t = mb_strtoupper(trim((string) $t));
        $t = strtr($t, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Z0-9 ]/', ' ', $t)));
    }

    /** Exactamente las mismas palabras, sin acentos ni importar el orden (nombre legal completo). */
    public static function mismasPalabras(?string $a, ?string $b): bool
    {
        $w = function (?string $t): array {
            $x = array_values(array_filter(explode(' ', self::norm($t))));
            sort($x);

            return $x;
        };

        return $w($a) !== [] && $w($a) === $w($b);
    }

    /** Mismas palabras (sin acentos ni orden); la franja corta nombres largos: basta con que uno empiece con el otro. */
    public static function parecido(?string $a, ?string $b, float $umbral = 0.8): bool
    {
        $a = self::norm($a);
        $b = self::norm($b);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b || str_starts_with($a, $b) || str_starts_with($b, $a)) {
            return true;
        }
        $ta = array_unique(explode(' ', $a));
        $tb = array_unique(explode(' ', $b));

        return count(array_intersect($ta, $tb)) / max(1, min(count($ta), count($tb))) >= $umbral;
    }

    private static function lista(array $x): string
    {
        return count($x) > 1 ? implode(', ', array_slice($x, 0, -1)) . ' y ' . end($x) : implode('', $x);
    }

    private static function txt($v): ?string
    {
        $v = is_string($v) ? trim(preg_replace('/\s+/', ' ', $v)) : null;

        return $v === '' ? null : $v;
    }

    private static function codigo($v, string $patron): ?string
    {
        $v = strtoupper(preg_replace('/\s+/', '', (string) $v));

        return preg_match($patron, $v) ? $v : null;
    }

    private static function fecha($v): ?string
    {
        try {
            return $v ? Carbon::parse($v)->toDateString() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** AAMMDD → fecha. Nacimiento: siglo pasado si el año es mayor al actual; vencimiento: siempre 20xx. */
    private static function aammdd(string $v, bool $nacimiento): ?string
    {
        $yy = (int) substr($v, 0, 2);
        $anio = $nacimiento ? ($yy > (int) now()->format('y') ? 1900 + $yy : 2000 + $yy) : 2000 + $yy;

        return checkdate((int) substr($v, 2, 2), (int) substr($v, 4, 2), $anio) ? sprintf('%04d-%s-%s', $anio, substr($v, 2, 2), substr($v, 4, 2)) : null;
    }

    private static function titulo(?string $t): ?string
    {
        $t = self::txt($t);

        return $t === null ? null : mb_convert_case(mb_strtolower($t), MB_CASE_TITLE);
    }
}
