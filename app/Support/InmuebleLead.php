<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Services\PredioLookupService;
use App\Services\PredioSeduviService;

/**
 * 🏠 Dónde está el inmueble de un lead (2026-12-21, docs/funcionalidades/panorama-legal.md). Alejandro: «en algún punto de
 * la conversación debe existir el punto del inmueble… importante saber dónde está y de preferencia la dirección exacta para
 * poder valuar en SEDUVI; aplica para todos los leads que lleguen por sucesiones, etc.».
 *
 * Se guarda en `payload.inmueble_lead` (calle_numero, colonia, alcaldia, cuenta, tipo, seduvi) y llena `inmueble_ciudad`
 * / `inmueble_estado` si estaban vacíos. SEDUVI: con cuenta catastral (boleta predial) en toda la CDMX; con calle y número
 * solo en Benito Juárez (la base importada es de BJ).
 */
class InmuebleLead
{
    public const ALCALDIAS = ['Álvaro Obregón', 'Azcapotzalco', 'Benito Juárez', 'Coyoacán', 'Cuajimalpa', 'Cuauhtémoc', 'Gustavo A. Madero', 'Iztacalco',
        'Iztapalapa', 'La Magdalena Contreras', 'Miguel Hidalgo', 'Milpa Alta', 'Tláhuac', 'Tlalpan', 'Venustiano Carranza', 'Xochimilco', 'Fuera de la CDMX'];

    public const TIPOS = ['casa' => 'Casa', 'depto' => 'Departamento', 'terreno' => 'Terreno', 'local' => 'Local u oficina', 'otro' => 'Otro'];

    public static function get(FormSubmission $l): array
    {
        return (array) (($l->payload ?? [])['inmueble_lead'] ?? []);
    }

    /** Ya sabemos dónde está con precisión (calle con número o cuenta catastral). */
    public static function tieneUbicacion(FormSubmission $l): bool
    {
        $i = self::get($l);
        $p = $l->payload ?? [];
        // La que escribió en «Analiza tu predio» u otro formulario también cuenta (lead 386: pedía la dirección que ya dio)
        $escrita = (string) ($p['direccion_escrita'] ?? $p['predio_direccion'] ?? $p['direccion'] ?? '');

        return ! empty($i['cuenta']) || (bool) preg_match('/\d/', (string) ($i['calle_numero'] ?? '')) || (bool) preg_match('/[a-záéíóúñ].*\d/iu', $escrita);
    }

    /** Aplica a $payload (por referencia) lo que llegó; devuelve las llaves que cambiaron. */
    public static function aplicar(FormSubmission $l, array &$p, array $in): array
    {
        $i = (array) ($p['inmueble_lead'] ?? []);
        $cambio = [];
        foreach (['calle_numero' => 160, 'colonia' => 80, 'cuenta' => 30] as $k => $max) {
            if (array_key_exists($k, $in)) {
                $v = mb_substr(trim((string) $in[$k]), 0, $max);
                if ($k === 'cuenta' && $v !== '') {
                    $v = PredioSeduviService::normalizarCuenta($v) ?? $v;
                }
                if (($i[$k] ?? '') !== $v) {
                    $i[$k] = $v;
                    $cambio[] = $k;
                }
            }
        }
        if (array_key_exists('alcaldia', $in) && (in_array($in['alcaldia'], self::ALCALDIAS, true) || $in['alcaldia'] === '')) {
            $i['alcaldia'] = $in['alcaldia'];
            $cambio[] = 'alcaldia';
        }
        if (array_key_exists('tipo', $in) && (isset(self::TIPOS[$in['tipo']]) || $in['tipo'] === '')) {
            $i['tipo'] = $in['tipo'];
            $cambio[] = 'tipo';
        }
        if (array_intersect($cambio, ['calle_numero', 'colonia', 'cuenta', 'alcaldia'])) {
            unset($i['seduvi']);   // cambió la ubicación: la consulta anterior ya no vale
        }
        $p['inmueble_lead'] = $i;
        // La ubicación general del lead (la usan la nutrición y la IA) si no se sabía
        if (! empty($i['alcaldia']) && $i['alcaldia'] !== 'Fuera de la CDMX') {
            if (! $l->inmueble_ciudad || array_intersect($cambio, ['colonia', 'alcaldia'])) {   // lo más preciso que sabemos
                $l->inmueble_ciudad = trim(($i['colonia'] ?? '') ? $i['colonia'] . ', ' . $i['alcaldia'] : $i['alcaldia']);
            }
            if (! $l->inmueble_estado) {
                $l->inmueble_estado = 'CDMX';
            }
        }

        return $cambio;
    }

    /** Una línea legible: «Calle 12, Col. X, Azcapotzalco · cuenta 012_345_67». */
    public static function linea(FormSubmission $l, bool $conCuenta = true): ?string
    {
        $i = self::get($l);
        $t = implode(', ', array_filter([$i['calle_numero'] ?? null, ! empty($i['colonia']) ? 'col. ' . $i['colonia'] : null, $i['alcaldia'] ?? null]));
        if ($conCuenta && ! empty($i['cuenta'])) {
            $t .= ($t ? ' · ' : '') . 'cuenta catastral ' . $i['cuenta'];
        }

        return $t !== '' ? $t : null;
    }

    /**
     * Consulta SEDUVI y guarda un resumen. Cuenta catastral = toda la CDMX (ficha en línea); calle y número = solo BJ.
     * @return array{ok: bool, msg: string}
     */
    public static function consultarSeduvi(FormSubmission $l): array
    {
        $i = self::get($l);
        try {
            if (! empty($i['cuenta'])) {
                $r = app(PredioSeduviService::class)->porCuenta($i['cuenta']);
            } elseif (($i['alcaldia'] ?? '') === 'Benito Juárez' && ! empty($i['calle_numero'])) {
                $r = app(PredioLookupService::class)->paraValuacion(null, null, $i['colonia'] ?? null, null, $i['calle_numero']);
            } else {
                return ['ok' => false, 'msg' => ($i['alcaldia'] ?? '') && $i['alcaldia'] !== 'Benito Juárez'
                    ? 'Fuera de Benito Juárez, SEDUVI se consulta con la cuenta catastral: viene en su boleta del predial.'
                    : 'Escribe la calle con número (y la alcaldía) o la cuenta catastral de la boleta del predial.'];
            }
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'msg' => 'SEDUVI no respondió. Intenta en un momento.'];
        }
        if (! $r || empty($r['encontrado'])) {
            return ['ok' => false, 'msg' => 'SEDUVI no encontró ese predio. Revisa la dirección o pide la cuenta catastral de la boleta del predial.'];
        }
        $f = $r['ficha'] ?? [];
        $resumen = array_filter([
            'direccion' => $f['direccion'] ?? null, 'colonia' => $f['colonia'] ?? null, 'uso' => $f['uso'] ?? null, 'niveles' => $f['niveles'] ?? null,
            'area_libre' => $f['area_libre'] ?? null, 'terreno' => $f['terreno'] ?? null, 'construible' => $f['construible'] ?? null,
            'viviendas' => $f['viviendas'] ?? null, 'liga' => $f['liga_seduvi'] ?? (! empty($i['cuenta']) ? PredioSeduviService::ligaPorCuenta($i['cuenta']) : null),
        ], fn ($v) => $v !== null && $v !== '');
        $resumen['consultado_at'] = now()->toDateTimeString();
        $p = (array) $l->payload;
        $p['inmueble_lead']['seduvi'] = $resumen;
        $l->update(['payload' => $p]);

        return ['ok' => true, 'msg' => self::textoSeduvi($resumen)];
    }

    public static function textoSeduvi(?array $s): ?string
    {
        if (! $s) {
            return null;
        }

        return implode(' · ', array_filter([
            ! empty($s['uso']) ? 'Uso ' . $s['uso'] : null,
            ! empty($s['niveles']) ? $s['niveles'] . ' niveles' : null,
            ! empty($s['area_libre']) ? $s['area_libre'] . '% área libre' : null,
            ! empty($s['terreno']) ? 'terreno ' . number_format((float) $s['terreno']) . ' m²' : null,
            ! empty($s['construible']) ? 'construible ' . number_format((float) $s['construible']) . ' m²' : null,
            ! empty($s['viviendas']) ? $s['viviendas'] . ' viviendas' : null,
        ]));
    }
}
