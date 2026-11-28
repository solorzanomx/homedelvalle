<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyDevelopmentProfile;
use App\Models\ZonificacionPredio;
use App\Support\FichaPredioData;
use Illuminate\Support\Facades\Http;

/**
 * SEDUVI + catastro de UNA propiedad, en un solo lugar (2026-11-27).
 *
 * Lo usan la ficha de la propiedad (tarjeta "SEDUVI y catastro") y el Perfil técnico. Busca:
 *   1. por calle + número (base pública SEDUVI/catastro importada), o
 *   2. por CUENTA CATASTRAL (la de la boleta predial) — para predios que no salen por dirección
 *      (número con letra, subdivisiones, "1450 A" que en SEDUVI está con otro número...). Si la cuenta
 *      no está en la base importada, se lee la ficha EN LÍNEA de SEDUVI y se extraen sus datos.
 * Guarda el resultado en property_development_profiles.seduvi_data (mismo formato que
 * PredioLookupService::paraValuacion), la ficha oficial en PDF, y llena terreno / construcción /
 * año de la propiedad SOLO si estaban vacíos.
 *
 * Ver docs/funcionalidades/seduvi-en-propiedad.md.
 */
class PredioSeduviService
{
    /** "040-272-25-000-3", "040_272_25", "04027225" → "040_272_25" (región_manzana_lote). */
    public static function normalizarCuenta(?string $cuenta): ?string
    {
        $d = preg_replace('/\D/', '', (string) $cuenta);
        if (strlen($d) < 8) return null;
        return substr($d, 0, 3) . '_' . substr($d, 3, 3) . '_' . substr($d, 6, 2);
    }

    public static function ligaPorCuenta(string $cuenta): string
    {
        return 'http://ciudadmx.cdmx.gob.mx:8080/seduvi/fichasReporte/fichaInformacion.jsp?'
            . http_build_query(['nombreConexion' => 'cBenitoJuarez', 'cuentaCatastral' => $cuenta, 'idDenuncia' => '', 'ocultar' => 1]);
    }

    /**
     * Predios de SEDUVI más cercanos a un punto (para cuando el número no existe en SEDUVI, ej. "1450 A"
     * registrado como "1448-BIS"). Distancia al centroide del lote, en metros. — 2026-11-27
     *
     * @return array<int, array{cuenta: string, direccion: string, colonia: ?string, terreno: ?float, uso: ?string, distancia: int}>
     */
    public function cercanos(float $lat, float $lng, int $max = 6): array
    {
        $d = 0.0012; // ~130 m
        return ZonificacionPredio::query()
            ->whereBetween('latitud', [$lat - $d, $lat + $d])
            ->whereBetween('longitud', [$lng - $d, $lng + $d])
            ->whereNotNull('cuenta_catastral')
            ->get(['cuenta_catastral', 'calle', 'no_externo', 'colonia', 'superficie', 'uso_descri', 'niveles', 'area_libre', 'latitud', 'longitud'])
            ->map(fn ($z) => [
                'cuenta'    => $z->cuenta_catastral,
                // Hay lotes con no_externo "0"/vacío en la base de SEDUVI (ej. un BIS): no salen buscando por número
                'direccion' => trim($z->calle . ' ' . ((string) $z->no_externo !== '' && (string) $z->no_externo !== '0' ? $z->no_externo : '(sin número en SEDUVI)')),
                'colonia'   => $z->colonia,
                'terreno'   => $z->superficie !== null ? (float) $z->superficie : null,
                'uso'       => trim($z->uso_descri . ($z->niveles ? " {$z->niveles}/{$z->area_libre}" : '')),
                'distancia' => (int) round(ZonaMapaService::distancia($lat, $lng, (float) $z->latitud, (float) $z->longitud)),
            ])
            ->unique('cuenta')
            ->sortBy('distancia')
            ->take($max)
            ->values()
            ->all();
    }

    /** Consulta por cuenta catastral: base importada primero; si no está, la ficha en línea. */
    public function porCuenta(string $cuentaCruda, ?string $interior = null): ?array
    {
        $cuenta = self::normalizarCuenta($cuentaCruda);
        if (!$cuenta) return null;

        $z = ZonificacionPredio::where('cuenta_catastral', $cuenta)->first();
        if ($z) {
            $sd = app(PredioLookupService::class)->paraValuacion($z->calle, (string) $z->no_externo, $z->colonia, $interior ?: null);
            if ($sd && $sd['encontrado']) {
                $sd['consulta']['cuenta'] = $cuenta;
                return $sd;
            }
        }

        $resp = Http::timeout(40)->get(self::ligaPorCuenta($cuenta));
        if (!$resp->successful()) {
            throw new \RuntimeException('SEDUVI no respondió (HTTP ' . $resp->status() . '). Intenta más tarde.');
        }
        $ficha = self::parsearFichaHtml($resp->body());
        if (!$ficha) {
            return ['encontrado' => false, 'consulta' => ['cuenta' => $cuenta], 'consultado_at' => now()->toDateTimeString()];
        }
        $ficha['liga_seduvi'] = self::ligaPorCuenta($cuenta);

        return [
            'encontrado'    => true,
            'fuente'        => 'seduvi_en_linea',
            'consulta'      => ['cuenta' => $cuenta],
            'consultado_at' => now()->toDateTimeString(),
            'ficha'         => $ficha,
            'unidad'        => null,
            'otras_fichas'  => 0,
        ];
    }

    /**
     * Extrae los datos de la "ficha de información" de SEDUVI (HTML ISO-8859-1).
     * Devuelve las mismas llaves que PredioLookupService::armarFicha (las de catastro en null).
     */
    public static function parsearFichaHtml(string $html): ?array
    {
        if (!mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
        }
        // Sin <script> ni comentarios: el JS de la página trae "hora < 12" y strip_tags corta ahí todo el texto
        $html = preg_replace(['/<script\b.*?<\/script>/is', '/<!--.*?-->/s'], ' ', $html);
        $txt = html_entity_decode(preg_replace('/\s+/u', ' ', strip_tags(preg_replace('/<br\s*\/?>/i', ' ', $html))), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (!preg_match('/Calle y N[úu]mero:\s*(.+?)\s*Colonia:\s*(.+?)\s*C[óo]digo Postal:\s*(\d{4,5})\s*Superficie del Predio:\s*([\d.,]+)\s*m2/u', $txt, $m)) {
            return null;
        }
        [$direccion, $colonia, $cp, $terreno] = [trim($m[1]), trim($m[2]), str_pad($m[3], 5, '0', STR_PAD_LEFT), (float) str_replace(',', '', $m[4])];

        // Fila de zonificación: 8 celdas class='zon'
        $celdas = [];
        if (preg_match_all("/<td class='zon'[^>]*>(.*?)<\/td>/is", $html, $mm)) {
            $celdas = array_map(fn ($c) => trim(html_entity_decode(strip_tags(preg_replace('/<a .*?<\/a>/is', '', $c)), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $mm[1]);
        }
        $num = fn ($v) => is_numeric(str_replace(',', '', (string) $v)) ? (float) str_replace(',', '', $v) : null;
        $uso = $celdas[0] ?? null;
        $niveles = isset($celdas[1]) && $num($celdas[1]) !== null ? (int) $num($celdas[1]) : null;
        $areaLibre = isset($celdas[3]) && $num($celdas[3]) !== null ? (int) $num($celdas[3]) : null;
        $minimoViv = isset($celdas[4]) && $num($celdas[4]) !== null ? (int) $num($celdas[4]) : null;
        $densidad = $celdas[5] ?? null;
        $construible = isset($celdas[6]) ? $num($celdas[6]) : null;
        $viviendas = isset($celdas[7]) && $num($celdas[7]) !== null ? (int) $num($celdas[7]) : null;
        $m2PorViv = ($densidad && preg_match('/cada\s*([\d.]+)\s*m2/i', $densidad, $d)) ? (int) round((float) $d[1]) : null;

        return [
            'direccion'        => $direccion,
            'colonia'          => $colonia,
            'cp'               => $cp,
            'zonificaciones'   => [['uso' => $uso, 'niveles' => $niveles, 'area_libre' => $areaLibre, 'densidad' => $densidad, 'minimo_viv' => $minimoViv, 'superficie' => $terreno]],
            'uso'              => $uso,
            'niveles'          => $niveles,
            'area_libre'       => $areaLibre,
            'densidad'         => $densidad,
            'minimo_viv'       => $minimoViv,
            'terreno'          => $terreno,
            'terreno_seduvi'   => $terreno,
            'terreno_catastro' => null,
            'desplante'        => ($areaLibre !== null) ? round($terreno * (1 - $areaLibre / 100)) : null,
            'construible'      => $construible,
            'viviendas'        => $viviendas,
            'm2_por_vivienda'  => $m2PorViv,
            'liga_seduvi'      => null,
            'mapa'             => null,
            'cuentas'          => 1,
            'es_condominio'    => false,
            'construccion_total' => null,
            'anio'             => null,
            'valor_unitario_suelo' => null,
            'mediana_depto'    => null,
            'unidades_truncadas' => false,
        ];
    }

    /**
     * Consulta y guarda todo en la propiedad. Devuelve ['ok' => bool, 'msg' => string, 'error' => ?string].
     */
    /**
     * Datos físicos que SEDUVI/catastro pone en la propiedad. Nunca pisa lo que capturó el broker, PERO sí
     * corrige lo que antes puso SEDUVI con los totales del predio: en condominio, consultar sin interior
     * llenaba construcción/terreno con TODO el predio (caso Vértiz 1248: 802 m² en vez de 166 del Depto 1),
     * y elegir el depto después no lo corregía porque el campo ya "tenía dato".
     */
    public static function datosFisicos(Property $property, array $f, ?array $u): array
    {
        $esDepto = $u && ($f['es_condominio'] ?? false);
        $delPredio = fn ($actual, array $totales) => !$actual
            || ($esDepto && collect($totales)->filter()->contains(fn ($t) => abs((float) $actual - (float) $t) < 0.6));
        // En condominio, el terreno de ESTA unidad es su indiviso, no el lote completo
        $terrenoProp = $esDepto ? ($u['terreno'] ?? null) : $f['terreno'];
        $construccion = $esDepto ? ($u['construccion'] ?? null) : ($f['construccion_total'] ?? null);
        $esCasaCondo = $esDepto && preg_match('/\bCASA\b/i', (string) ($u['interior'] ?? $u['direccion'] ?? ''));

        return array_filter([
            'lot_area'          => $terrenoProp && $delPredio($property->lot_area, [$f['terreno'] ?? null, $f['terreno_seduvi'] ?? null, $f['terreno_catastro'] ?? null])
                                    && (float) $property->lot_area != round($terrenoProp, 2) ? round($terrenoProp, 2) : null,
            // "CASA UNO" dentro de un condominio → Casa en condominio (solo si estaba como Casa o sin tipo)
            'property_type'     => $esCasaCondo && in_array($property->property_type, [null, '', 'House'], true) ? 'CondoHouse' : null,
            'construction_area' => $construccion && $delPredio($property->construction_area, [$f['construccion_total'] ?? null])
                                    && (float) $property->construction_area != (float) $construccion ? $construccion : null,
            'year_built'        => !$property->year_built ? (($u['anio'] ?? null) ?: ($f['anio'] ?? null) ?: null) : null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Elige la unidad del condominio con la ficha ya guardada (sin volver a consultar SEDUVI ni bajar el PDF).
     * Devuelve ['ok', 'msg', 'error'].
     */
    public function elegirUnidad(Property $property, string $interior): array
    {
        $profile = $property->developmentProfile;
        $sd = $profile?->seduvi_data;
        if (!($sd['encontrado'] ?? false) || empty($sd['unidades'])) {
            return ['ok' => false, 'msg' => '', 'error' => 'Primero consulta SEDUVI de nuevo para traer la lista de unidades del predio.'];
        }
        $u = PredioLookupService::buscarUnidad($sd['unidades'], $interior);
        if (!$u) {
            return ['ok' => false, 'msg' => '', 'error' => "No encontramos \"{$interior}\" entre las unidades del predio."];
        }
        $sd['unidad'] = $u;
        $sd['consulta']['interior'] = $u['interior'];
        $profile->update(['seduvi_data' => $sd]);

        $prop = self::datosFisicos($property, $sd['ficha'], $u);
        if ($prop) {
            $property->update($prop);
        }
        $cambio = $prop
            ? ' Se actualizó en la propiedad: ' . implode(', ', array_map(fn ($k) => ['lot_area' => 'terreno (indiviso)', 'construction_area' => 'm² de construcción', 'year_built' => 'año', 'property_type' => 'tipo'][$k], array_keys($prop))) . '.'
            : ' Los m² de la propiedad ya estaban capturados a mano y no se tocaron.';
        return ['ok' => true, 'error' => null, 'msg' => "Unidad {$u['interior']}: " . number_format((float) $u['construccion'], 0) . ' m² de construcción, '
            . number_format((float) $u['terreno'], 0) . ' m² de indiviso.' . $cambio];
    }

    public function aplicar(Property $property, ?string $calle, ?string $numero, ?string $cuenta = null, ?string $interior = null): array
    {
        $profile = PropertyDevelopmentProfile::firstOrCreate(['property_id' => $property->id]);
        $cuentaN = self::normalizarCuenta($cuenta);

        if ($cuenta && !$cuentaN) {
            return ['ok' => false, 'msg' => '', 'error' => 'La cuenta catastral debe tener al menos 8 dígitos (ej. 040-272-25 de la boleta predial).'];
        }

        try {
            $sd = $cuentaN
                ? $this->porCuenta($cuentaN, $interior)
                : app(PredioLookupService::class)->paraValuacion($calle, $numero, $property->colony, $interior ?: (PredioLookupService::parsearDireccion($property->address)[2] ?? null) ?: null, $property->address);
        } catch (\Throwable $e) {
            report($e);
            return ['ok' => false, 'msg' => '', 'error' => $e->getMessage()];
        }

        if (!$sd || !$sd['encontrado']) {
            return ['ok' => false, 'msg' => '', 'error' => $cuentaN
                ? "SEDUVI no tiene ficha para la cuenta {$cuentaN}. Revisa la boleta predial."
                : 'No encontramos el predio por dirección. Pon la cuenta catastral de la boleta predial (ej. 040-272-25).'];
        }

        $f = $sd['ficha'];
        $cambios = ['seduvi_data' => $sd];
        if ($calle) $cambios['seduvi_calle'] = $calle;
        if ($numero) $cambios['seduvi_numero'] = $numero;
        if ($f['niveles'] !== null && $f['area_libre'] !== null) {
            $cos = round(1 - $f['area_libre'] / 100, 2);
            $clave = FichaPredioData::claveUso((string) $f['uso']) . " {$f['niveles']}/{$f['area_libre']}";
            $cambios += [
                'uso_suelo'          => $clave . ' · ' . $f['uso'],
                'niveles_permitidos' => $f['niveles'],
                'cos'                => $cos,
                'cus'                => round($cos * $f['niveles'], 2),
                'zonificacion_key'   => collect(ConstructorValuationService::ZONIFICACIONES)->search(fn ($z) => ($z['clave'] ?? null) === $clave) ?: null,
            ];
        }
        $profile->update($cambios);

        $u = $sd['unidad'] ?? null;
        $prop = self::datosFisicos($property, $f, $u);
        if ($prop) {
            $property->update($prop);
        }

        $msg = "SEDUVI: {$f['direccion']} · " . ($cambios['uso_suelo'] ?? 'sin zonificación') . ' · terreno ' . number_format((float) $f['terreno'], 0) . ' m²'
            . (($f['construccion_total'] ?? null) ? ' · construcción catastro ' . number_format((float) $f['construccion_total'], 0) . ' m²' : '') . '.';

        if (!empty($prop['property_type'])) {
            $msg .= ' Es una casa en régimen de condominio: el tipo quedó como "Casa en condominio" (captura su cuota de mantenimiento).';
        }
        if (($f['es_condominio'] ?? false) && !$u) {
            $msg .= " El predio tiene {$f['cuentas']} cuentas (condominio): elige abajo cuál es este inmueble para usar sus m² y no los de todo el predio.";
        } elseif ($u && ($f['es_condominio'] ?? false)) {
            $msg .= " Unidad: {$u['interior']} — " . number_format((float) $u['construccion'], 0) . ' m² de construcción, ' . number_format((float) $u['terreno'], 0) . ' m² de indiviso.';
        }

        $liga = $f['liga_seduvi'] ?? null;
        if (!SeduviFichaPdfService::ligaValida($liga)) {
            return ['ok' => true, 'msg' => $msg, 'error' => 'SEDUVI no tiene liga de ficha para este predio: no se guardó el PDF.'];
        }
        try {
            $doc = app(SeduviFichaPdfService::class)->guardar($property, $liga);
            $profile->update(['seduvi_document_id' => $doc->id]);
            $msg .= ' Ficha oficial guardada en PDF.';
        } catch (\Throwable $e) {
            report($e);
            return ['ok' => true, 'msg' => $msg, 'error' => 'No se pudo guardar el PDF de SEDUVI (' . $e->getMessage() . '). Los datos sí se guardaron.'];
        }

        return ['ok' => true, 'msg' => $msg, 'error' => null];
    }
}
