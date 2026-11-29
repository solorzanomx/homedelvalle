<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Property;
use App\Models\User;
use App\Services\ConstructorValuationService;
use App\Services\PredioLookupService;
use Illuminate\Support\Str;

/**
 * Todo lo que muestra la Ficha Técnica para constructoras (PDF + correo), en un solo lugar,
 * para que "sin número exterior" se respete en TODAS partes (título, dirección, asunto, archivo).
 *
 * Reglas (2026-11-27, ver docs/funcionalidades/ficha-tecnica-constructoras.md):
 *  - NUNCA incluye análisis interno: ni ROI, ni veredicto, ni "precio de oferta sugerido".
 *  - Con ocultar_numero (default) no sale el número exterior en ningún texto.
 *  - Viviendas = densidad SEDUVI con redondeo de la Norma 11; el producto sugerido respeta ese tope.
 */
class FichaPredioData
{
    /** Eficiencia vendible usada para m² vendibles (igual que ConstructorValuationService). */
    public const EFICIENCIA = 0.80;

    public static function build(Property $property, ?User $agente = null): array
    {
        $property->loadMissing(['photos', 'developmentProfile', 'marketColonia']);
        $pf = $property->developmentProfile;
        $sd = ($pf?->seduvi_data['encontrado'] ?? false) ? $pf->seduvi_data['ficha'] : null;

        $ocultar = $pf?->ocultar_numero ?? true;

        // ── Dirección ──
        // Calle tal como se escribió (con acentos): lo que va antes del número exterior
        $calle = $pf?->seduvi_calle ?: self::calleSinNumero($property->address);
        $calle = $calle ? Str::title(Str::lower($calle)) : null;
        $colonia = $sd['colonia'] ?? $property->colony ?? $property->marketColonia?->name;
        $colonia = $colonia ? Str::title(Str::lower($colonia)) : null;

        $direccionPublica = $ocultar
            ? trim(($calle ?: 'Ubicación reservada') . ($pf?->entre_calles ? ', entre ' . $pf->entre_calles : ''))
            : ($property->address ?: $calle);

        // ── Terreno y normativa ──
        $terreno = (float) ($pf?->superficie_escritura ?: $property->lot_area ?: ($sd['terreno'] ?? 0)) ?: null;
        $niveles = $sd['niveles'] ?? ($pf?->niveles_permitidos ?: null);
        $areaLibre = $sd['area_libre'] ?? null;
        $cos = $areaLibre !== null ? round(1 - $areaLibre / 100, 2) : ($pf?->cos ? (float) $pf->cos : null);
        $uso = $sd['uso'] ?? null;
        $clave = ($niveles !== null && $areaLibre !== null)
            ? self::claveUso((string) $uso) . " {$niveles}/{$areaLibre}"
            : ($pf?->uso_suelo ?: null);

        $desplante   = ($terreno && $cos) ? round($terreno * $cos) : null;
        // Sin redondear el desplante antes (ej. 330 × 0.80 × 4 = 1,056; redondeando el desplante primero no cuadra con la ficha oficial)
        $construible = ($terreno && $cos && $niveles) ? round($terreno * $cos * $niveles) : null;
        $m2PorViv    = $sd['m2_por_vivienda'] ?? null;
        $viviendas   = ($terreno && $m2PorViv) ? (int) round($terreno / $m2PorViv, 0, PHP_ROUND_HALF_UP) : null;

        $frente = $pf?->frente ? (float) $pf->frente : null;
        $fondo  = $pf?->fondo ? (float) $pf->fondo : (($frente && $terreno) ? round($terreno / $frente, 1) : null);
        $fondoAprox = !$pf?->fondo && $fondo;

        // ── Producto y números ──
        $vendibles = $construible ? round($construible * self::EFICIENCIA) : null;
        $m2PorUnidad = ($vendibles && $viviendas) ? round($vendibles / $viviendas) : null;

        $precio = $property->price ? (float) $property->price : null;
        $precioM2Terreno = ($precio && $terreno) ? round($precio / $terreno) : null;
        $incidencia = ($precio && $vendibles) ? round($precio / $vendibles) : null;

        // Obra nueva de la zona (2026-11-29): SOLO snapshots age_category = 'new', con rango y periodo, igual que la
        // página pública /precios. Antes getMarketPriceM2('new') caía a cualquier antigüedad si no había obra nueva
        // y la ficha lo seguía llamando "obra nueva" (salía más bajo que el sitio y la ficha se contradecía con él).
        $obraNueva = self::obraNuevaZona($property);
        $precioVentaM2 = $pf?->precio_venta_m2 ? (float) $pf->precio_venta_m2 : null;
        $precioVentaFuente = $precioVentaM2 ? 'referencia de Home del Valle' : null;
        if (!$precioVentaM2 && $obraNueva) {
            $precioVentaM2 = round($obraNueva['avg'], -2);
            $precioVentaFuente = 'promedio de obra nueva en la zona, Observatorio de Precios HDV' . ($obraNueva['periodo'] ? ', ' . $obraNueva['periodo'] : '');
        }
        $ventas = ($vendibles && $precioVentaM2) ? round($vendibles * $precioVentaM2, -4) : null;
        $incidenciaPct = ($incidencia && $precioVentaM2) ? round($incidencia / $precioVentaM2 * 100, 1) : null;

        // ── Documentación disponible ──
        $docs = Document::where('property_id', $property->id)->pluck('category')->all();
        $tieneEscritura = in_array('escritura', $docs, true);
        $tienePredial = in_array('predial', $docs, true);
        $tieneCertGravamen = in_array('libertad_gravamen', $docs, true);

        $titulo = 'Predio' . ($terreno ? ' de ' . number_format($terreno, 0) . ' m²' : '')
            . ($clave ? ' · ' . $clave : '')
            . ($colonia ? ' · ' . $colonia : '');

        $agente = $agente ?: auth()->user();

        // Coordenadas del predio (SEDUVI) — solo para el mapa de zona; nunca se imprimen
        $lat = $lng = null;
        if (!empty($sd['mapa']) && preg_match('/q=(-?\d+\.\d+),(-?\d+\.\d+)/', $sd['mapa'], $mm)) {
            [$lat, $lng] = [(float) $mm[1], (float) $mm[2]];
        }

        return [
            'ocultar_numero'    => $ocultar,
            'lat'               => $lat,
            'lng'               => $lng,
            'titulo_publico'    => $titulo,
            'direccion_publica' => $direccionPublica,
            'colonia'           => $colonia,
            'cp'                => $sd['cp'] ?? null,
            'terreno'           => $terreno,
            'terreno_seduvi'    => $sd['terreno_seduvi'] ?? null,
            'terreno_catastro'  => $sd['terreno_catastro'] ?? null,
            'terreno_escritura' => $pf?->superficie_escritura ? (float) $pf->superficie_escritura : null,
            'frente'            => $frente,
            'fondo'             => $fondo,
            'fondo_aprox'       => $fondoAprox,
            'forma'             => $pf?->forma_terreno ? $pf->forma_label : null,
            'clave'             => $clave,
            'uso'               => $uso,
            'niveles'           => $niveles,
            'area_libre'        => $areaLibre,
            'cos'               => $cos,
            'cus'               => ($cos && $niveles) ? round($cos * $niveles, 2) : ($pf?->cus ? (float) $pf->cus : null),
            'desplante'         => $desplante,
            'construible'       => $construible,
            'densidad'          => $sd['densidad'] ?? null,
            'm2_por_vivienda'   => $m2PorViv,
            'minimo_viv'        => $sd['minimo_viv'] ?? null,
            'viviendas'         => $viviendas,
            'construccion_existente' => $sd['construccion_total'] ?? ($property->construction_area ? (float) $property->construction_area : null),
            'anio_existente'    => $sd['anio'] ?? null,
            'vendibles'         => $vendibles,
            'm2_por_unidad'     => $m2PorUnidad,
            'precio'            => $precio,
            'precio_m2_terreno' => $precioM2Terreno,
            'incidencia'        => $incidencia,
            'incidencia_pct'    => $incidenciaPct,
            'precio_venta_m2'   => $precioVentaM2,
            'precio_venta_fuente' => $precioVentaFuente,
            'ventas'            => $ventas,
            'esquemas'          => collect($pf?->esquemas ?? [])->map(fn ($k) => \App\Models\PropertyDevelopmentProfile::ESQUEMAS[$k] ?? null)->filter()->values()->all(),
            'entorno'           => $pf?->entorno,
            'servicios'         => $pf?->servicios,
            'restricciones'     => $pf?->restricciones,
            'colindancias'      => $pf?->colindancias,
            'libre_gravamen'    => $pf?->libre_gravamen,
            'cert_gravamen'     => $tieneCertGravamen,   // "Libre de gravamen" sin certificado = solo dicho del propietario
            'obra_nueva_rango'  => $obraNueva && $obraNueva['low'] && $obraNueva['high'] ? [round($obraNueva['low'], -3), round($obraNueva['high'], -3)] : null,
            'situacion_legal'   => $pf?->situacion_legal,
            'tiene_escritura'   => $tieneEscritura,
            'tiene_predial'     => $tienePredial,
            'seduvi_fecha'      => $pf?->seduvi_data['consultado_at'] ?? null,
            'tiene_seduvi'      => (bool) $sd,
            'agente_nombre'     => $agente?->full_name ? Str::title(Str::lower($agente->full_name)) : 'Home del Valle',
            // El constructor escribe por WhatsApp: si quien genera la ficha no tiene teléfono, el de la empresa
            'agente_tel'        => $agente?->phone ?: self::whatsappEmpresa(),
            'agente_email'      => $agente?->email,
        ];
    }

    /** Último snapshot de VENTA de departamentos de OBRA NUEVA de la zona (nunca otra antigüedad). */
    public static function obraNuevaZona(Property $property): ?array
    {
        if (!$property->market_colonia_id) return null;
        try {
            $zoneId = \App\Models\MarketColonia::whereKey($property->market_colonia_id)->value('market_zone_id');
            $snap = $zoneId ? \App\Models\MarketZoneSnapshot::where('market_zone_id', $zoneId)->where('operation_type', 'sale')
                ->where('property_type', 'apartment')->where('age_category', 'new')->where('price_m2_avg', '>', 0)
                ->orderByDesc('period')->first() : null;
        } catch (\Throwable) {
            return null;
        }
        if (!$snap) return null;
        $periodo = null;
        try { $periodo = \Carbon\Carbon::parse($snap->period)->translatedFormat('M Y'); } catch (\Throwable) {}

        return ['avg' => (float) $snap->price_m2_avg, 'low' => (float) $snap->price_m2_low, 'high' => (float) $snap->price_m2_high, 'periodo' => $periodo];
    }

    private static function whatsappEmpresa(): ?string
    {
        try {
            $s = \App\Models\SiteSetting::select('whatsapp_number', 'contact_phone')->first();
            return $s?->whatsapp_number ?: $s?->contact_phone;
        } catch (\Throwable) {
            return null;
        }
    }

    /** "Calle Mérida 120 Int. 2, Roma" → "Calle Mérida" (respeta acentos). */
    public static function calleSinNumero(?string $direccion): ?string
    {
        $p = PredioLookupService::parsearDireccion($direccion);
        if (!$p) return null;
        $segmento = trim(preg_split('/[,;]/', (string) $direccion)[0]);
        if (preg_match('/^(.*?)\s*(?:#|\bNo\.?|\bN[uú]m\.?|\bN[uú]mero)?\s*' . preg_quote($p[1], '/') . '\b/iu', $segmento, $m) && trim($m[1]) !== '') {
            return trim($m[1], " \t-");
        }
        return $p[0];
    }

    /** "Habitacional con Comercio" → HC, etc. (clave corta de la zonificación) */
    public static function claveUso(string $uso): string
    {
        $u = PredioLookupService::normalizar($uso);
        return match (true) {
            str_contains($u, 'MIXTO')            => 'HM',
            str_contains($u, 'COMERCIO')         => 'HC',
            str_contains($u, 'OFICINAS')         => 'HO',
            str_contains($u, 'CENTRO DE BARRIO') => 'CB',
            str_contains($u, 'EQUIPAMIENTO')     => 'E',
            default                              => 'H',
        };
    }
}
