<?php

namespace App\Services\Valuation;

use App\Models\MarketColonia;
use App\Models\MarketPriceSnapshot;
use App\Models\MarketZoneSnapshot;
use App\Models\PropertyValuation;
use App\Models\ValuationAdjustment;

class ValuationEngine
{
    /**
     * Ejecuta el cálculo completo sobre un PropertyValuation parcialmente lleno.
     * Persiste el resultado (base_price_m2, adjusted_price_m2, totals, adjustments).
     * Luego genera narrativa profesional vía Claude.
     */
    public function calculate(PropertyValuation $valuation): ValuationResult
    {
        // 1. Resolver precio base: promedio entre el comparable de la misma edad
        // (como antes) y el techo de obra nueva de la zona — así el precio base
        // ya refleja "hacia dónde jala" lo nuevo sin dejar de estar anclado a lo
        // que realmente compite contra este inmueble.
        // 2026-11-29 (docs/funcionalidades/observatorio-y-valuacion.md): la base sale de COMPARABLES reales
        // (anuncios guardados por el Observatorio + ventas cerradas propias) cuando hay 5 o más; si no, de la
        // zona de su MISMA antigüedad. Ya no se promedia con el techo de obra nueva (inflaba la base de un
        // inmueble usado y luego la antigüedad la castigaba: doble manejo).
        $peerSnapshot = $this->resolveSnapshot($valuation);
        $peerAvg = $peerSnapshot ? (float) $peerSnapshot->price_m2_avg : null;
        $comps = $this->comparables($valuation);

        // SHF: al menos 6 comparables (antes 5)
        if ($comps['n'] >= \App\Services\Market\PrecioMercado::MIN_COMPARABLES && ($comps['base'] ?? 0) > 0) {
            $basePrice = $comps['base'];
            $baseMeta = ['metodo' => 'comparables'] + $comps;
        } else {
            $basePrice = $peerAvg ?? 0.0;
            // El dato de zona de casas es de casas SOLAS: una casa en condominio se lleva con el factor medido
            $fc = $valuation->input_type === 'condo_house' ? \App\Services\Market\PrecioMercado::factorCondominio() : null;
            $basePrice *= $fc['factor'] ?? 1.0;
            $baseMeta = ['metodo' => 'zona', 'n' => $comps['n'], 'ajuste_tipo' => $fc,
                'zona_n' => $peerSnapshot->sample_size ?? null, 'zona_fuente' => $peerSnapshot->source ?? null,
                'zona_periodo' => isset($peerSnapshot->period) ? \Illuminate\Support\Carbon::parse($peerSnapshot->period)->toDateString() : null];
        }
        $snapshot = $peerSnapshot;

        // Override manual: para casos donde el dato de zona más reciente no
        // refleja bien el mercado actual (p.ej. volatilidad mes a mes en el
        // scraping automático), se puede fijar el precio base a mano por
        // valuación — no cambia el cálculo para las demás.
        if ($valuation->input_base_price_override) {
            $basePrice = (float) $valuation->input_base_price_override;
            $baseMeta['metodo'] = 'manual';
        }

        // Terreno: su base es lo que paga una constructora por m² de terreno (residual), sin ajustes de vivienda
        $esTerrenoResidual = false;
        if ($valuation->input_type === 'land' && ! $valuation->input_base_price_override && ($tr = $this->valorTerreno($valuation))) {
            $basePrice = (float) $tr['oferta_m2_terreno'];
            $baseMeta = ['metodo' => 'terreno', 'n' => $comps['n'] ?? 0];
            $esTerrenoResidual = true;
        }

        if ($basePrice === 0.0) {
            // Limpiar adjustments obsoletos para no mostrar labels con valores de un cálculo anterior
            $valuation->adjustments()->delete();
            return ValuationResult::insufficientData($valuation);
        }

        // 2. Construir y aplicar pipeline de ajustes.
        // Valuación v3 (2026-12-02): antigüedad, tamaño y cajones se ajustan por DIFERENCIA contra la referencia de
        // la base (los comparables usados, o la edad típica de la categoría de zona). Antes se descontaban completos
        // aunque la base ya fuera de su misma antigüedad: un depto de 30 años perdía ~15% de más.
        // Con homologación por comparable, antigüedad / superficie / cajones / baños ya están en cada comparable
        $this->homologado = $baseMeta['metodo'] === 'comparables';
        $this->ref = match ($baseMeta['metodo']) {
            'comparables' => null,
            'zona' => ['edad' => $snapshot ? (\App\Services\Market\PrecioMercado::EDAD_MEDIA[$snapshot->age_category] ?? null) : null, 'm2' => null, 'estac' => null],
            default => null,
        };
        $factors     = $esTerrenoResidual ? [] : $this->buildPipeline($valuation);
        $adjusted    = $basePrice;
        $adjustments = [];
        $order       = 1;

        foreach ($factors as $factor) {
            $before   = $adjusted;
            $adjusted = round($adjusted * (1 + $factor['value']), 2);

            $adjustments[] = [
                'sort_order'       => $order++,
                'factor_key'       => $factor['key'],
                'factor_label'     => $factor['label'],
                'adjustment_type'  => 'percent',
                'adjustment_value' => $factor['value'],
                'price_before'     => $before,
                'price_after'      => $adjusted,
                'explanation'      => $factor['explanation'],
            ];
        }

        // Tope: los ajustes juntos no mueven más de ±25% la base (si pasa, se avisa: revisar captura o base)
        if ($basePrice > 0 && abs($adjusted / $basePrice - 1) > self::TOPE_AJUSTES) {
            $limite = round($basePrice * (1 + ($adjusted > $basePrice ? self::TOPE_AJUSTES : -self::TOPE_AJUSTES)), 2);
            $adjustments[] = [
                'sort_order' => $order++, 'factor_key' => 'tope_ajustes', 'factor_label' => 'Tope de ajustes (±' . (self::TOPE_AJUSTES * 100) . '%)',
                'adjustment_type' => 'percent', 'adjustment_value' => round($limite / $adjusted - 1, 4),
                'price_before' => $adjusted, 'price_after' => $limite,
                'explanation' => 'Los ajustes sumaban ' . round(($adjusted / $basePrice - 1) * 100) . '% contra la base; se limitan a ±' . (self::TOPE_AJUSTES * 100) . '%. Revisa que la captura y la base sean correctas.',
            ];
            $baseMeta['tope'] = round(($adjusted / $basePrice - 1) * 100);
            $adjusted = $limite;
        }

        // 3. Calcular totales (usando m² de construcción, o total si no hay)
        // Superficie ponderada: interior + terraza/roof/jardín privados al 50% (práctica en CDMX)
        $m2  = $esTerrenoResidual ? (float) $tr['terreno_m2'] : self::superficiePonderada($valuation);
        $mid = (int) round($adjusted * $m2);
        // Rango según la confianza (antes ±8% fijo, aunque la confianza fuera baja)
        $confidence = match ($baseMeta['metodo']) {
            'comparables' => $baseMeta['confianza'],
            'terreno' => 'medium',   // residual con SEDUVI + precio de obra nueva de la zona
            default => $snapshot ? $snapshot->confidence : 'low',
        };
        $margen = ['high' => 0.06, 'medium' => 0.09, 'low' => 0.12][$confidence] ?? 0.12;
        $low = (int) round($mid * (1 - $margen));
        $hig = (int) round($mid * (1 + $margen));

        // El diagnóstico ("¿está caro o barato?") debe comparar contra lo que
        // realmente compite con este inmueble — comparables de su misma edad —
        // no contra el precio base combinado (que ya incluye el techo de obra
        // nueva y por eso jala casi cualquier inmueble usado hacia "oportunidad"
        // aunque esté a precio o caro frente a sus verdaderos comparables).
        // Valor por TERRENO (2026-11-29, Fase 3): en casas de 40+ años y terrenos, lo que una constructora puede
        // pagar por el predio (método residual de ConstructorValuationService con SEDUVI) es el piso del valor.
        // En condominio solo se informa (un dueño no puede vender el predio completo solo).
        $terreno = $this->valorTerreno($valuation);
        if ($terreno) {
            $baseMeta['terreno'] = $terreno;
            if ($terreno['aplica_piso'] && $terreno['oferta'] > $mid) {
                $mid = (int) $terreno['oferta'];
                $low = (int) round($mid * (1 - $margen));
                $hig = (int) round($mid * (1 + $margen));
                $baseMeta['manda'] = 'terreno';
            }
        }

        $diagnosis     = $this->diagnose($adjusted, $basePrice);
        $suggested     = $this->suggestListPrice($mid, $diagnosis);

        // Cordura: un precio/m² fuera de lo razonable en Benito Juárez no se deja finalizar (2026-11-29;
        // hubo una oficina de 260 m² en $100,000). Antigüedad de los datos para avisar si están viejos.
        $baseMeta['alerta'] = ($adjusted < self::CORDURA_M2[0] || $adjusted > self::CORDURA_M2[1])
            ? 'El precio por m² ($' . number_format($adjusted) . ') está fuera de lo razonable para Benito Juárez. Revisa los datos antes de finalizar.'
            : null;
        $fechaDatos = $baseMeta['metodo'] === 'comparables' ? ($baseMeta['periodo_reciente'] ?? null) : ($baseMeta['zona_periodo'] ?? null);
        $baseMeta['dias_datos'] = $fechaDatos ? (int) \Illuminate\Support\Carbon::parse($fechaDatos)->diffInDays(now()) : null;

        // 4. Persistir en la valuación
        $isZoneSnap = $snapshot instanceof MarketZoneSnapshot;
        $valuation->fill([
            'base_price_m2'       => $basePrice,
            'adjusted_price_m2'   => $adjusted,
            'total_value_low'     => $low,
            'total_value_mid'     => $mid,
            'total_value_high'    => $hig,
            'suggested_list_price'=> $suggested,
            'diagnosis'           => $diagnosis,
            'confidence'          => $confidence,
            'base_meta'           => $baseMeta,
            // Guardar en el FK correcto según la fuente
            'snapshot_id'         => $isZoneSnap ? null : $snapshot?->id,
            'zone_snapshot_id'    => $isZoneSnap ? $snapshot->id : null,
            'snapshot_source'     => $isZoneSnap ? 'zone' : 'colony',
        ])->save();

        // Reemplazar adjustments existentes
        $valuation->adjustments()->delete();
        foreach ($adjustments as $adj) {
            ValuationAdjustment::create(array_merge(['valuation_id' => $valuation->id], $adj));
        }

        $result = new ValuationResult(
            basePrice:     $basePrice,
            adjustedPrice: $adjusted,
            totalLow:      $low,
            totalMid:      $mid,
            totalHigh:     $hig,
            suggested:     $suggested,
            diagnosis:     $diagnosis,
            confidence:    $confidence,
            adjustments:   $adjustments,
            snapshot:      $snapshot,
        );

        // El análisis narrativo de IA ya NO se genera síncrono dentro del request de
        // "Recalcular" — en hosting compartido la llamada a Claude puede tardar más
        // que el timeout de PHP y el request se corta a medias. Se marca "pending" y
        // un comando programado (valuations:generate-narratives) la procesa aparte,
        // mismo patrón ya usado para sugerencias de cláusulas de contratos.
        $valuation->update(['ai_narrative' => null, 'narrative_status' => 'pending', 'narrative_error' => null]);

        return $result;
    }

    /** Desde qué antigüedad una casa se valúa también por terreno. */
    public const ANIOS_PISO_TERRENO = 40;

    /**
     * Valor del predio para una constructora (residual a ROI objetivo, precio de oferta = residual × 0.88),
     * con la zonificación SEDUVI guardada en la valuación. Null si no aplica o faltan datos.
     */
    protected function valorTerreno(PropertyValuation $v): ?array
    {
        $tipo = $v->input_type;
        $esCasaVieja = in_array($tipo, ['house', 'condo_house'], true) && (int) $v->input_age_years >= self::ANIOS_PISO_TERRENO;
        if (! $esCasaVieja && $tipo !== 'land') {
            return null;
        }
        $sd = $v->seduvi_data;
        $f = ($sd['encontrado'] ?? false) ? ($sd['ficha'] ?? []) : [];
        $t = (float) ($f['terreno'] ?? 0);
        $niveles = (int) ($f['niveles'] ?? 0);
        if ($t < 60 || $niveles < 1 || ! $v->input_colonia_id) {
            return null;
        }
        $libre = (float) ($f['area_libre'] ?? 20) / 100;
        $svc = app(\App\Services\ConstructorValuationService::class);
        $r = $svc->calculate(
            m2Terreno: $t, cos: 1 - $libre, cus: (1 - $libre) * $niveles, pisos: $niveles, precioTerreno: 0,
            coloniaId: (int) $v->input_colonia_id, viviendasMax: isset($f['viviendas']) ? (int) $f['viviendas'] : null,
        );
        if (empty($r['available']) || ($r['valor_residual'] ?? 0) <= 0) {
            return null;
        }
        // Condominio: la parte del dueño = su indiviso / terreno total. Solo informativo.
        $condominio = (bool) ($f['es_condominio'] ?? false) || $tipo === 'condo_house';
        $indiviso = (float) ($sd['unidad']['terreno'] ?? 0);
        $parte = $condominio ? ($indiviso > 0 && $indiviso < $t ? $indiviso / $t : null) : 1.0;

        return [
            'terreno_m2' => $t, 'niveles' => $niveles, 'viviendas' => $r['deptos_estimados'], 'm2_vendibles' => $r['m2_vendibles'],
            'precio_venta_nuevo_m2' => $r['precio_venta_m2'],
            'residual' => (int) round($r['valor_residual'] * ($parte ?? 1)),
            'oferta' => (int) round($r['precio_oferta'] * ($parte ?? 1)),
            'oferta_m2_terreno' => (int) $r['precio_oferta_m2'],
            'parte' => $parte, 'condominio' => $condominio,
            // Piso solo si el dueño puede vender el predio completo (no condominio) y se conoce su parte
            'aplica_piso' => ! $condominio,
        ];
    }

    /** Rango de cordura del precio/m² de venta en BJ (MXN). */
    public const CORDURA_M2 = [15000, 200000];

    /** Descuento de precio de oferta (anuncio) a precio de cierre. */
    public const DESCUENTO_OFERTA = 0.06;

    /** Los ajustes juntos no mueven la base más de esto (Valuación v3). */
    public const TOPE_AJUSTES = 0.25;

    /** Referencia de la base para ajustar por diferencia: ['edad','m2','estac'] (null = ajuste absoluto). */
    protected ?array $ref = null;

    /** true = la base viene de comparables homologados (edad, superficie, cajones y baños ya están en ellos). */
    protected bool $homologado = false;

    /**
     * Comparables reales del Observatorio para esta valuación: misma zona y tipo, superficie ±35%, últimos 180 días,
     * de preferencia misma antigüedad; ventas cerradas propias (source 'own') pesan doble y sin descuento.
     * Base = mediana ponderada del precio/m² (anuncios con -6% de oferta a cierre), sin atípicos.
     */
    /** m² para el valor total: construcción (o total) + 50% de las áreas abiertas privadas. */
    public const PONDERACION_EXTERIOR = 0.5;

    public static function superficiePonderada(PropertyValuation $v): float
    {
        return (float) ($v->input_m2_const ?: $v->input_m2_total) + self::PONDERACION_EXTERIOR * (float) ($v->input_m2_exterior ?? 0);
    }

    protected function comparables(PropertyValuation $v): array
    {
        $vacio = ['n' => 0, 'ref' => ['edad' => null, 'm2' => null, 'estac' => null]];
        $colonia = $v->input_colonia_id ? MarketColonia::find($v->input_colonia_id) : null;
        $m2 = (float) ($v->input_m2_const ?: $v->input_m2_total);
        if (! $colonia?->market_zone_id || $m2 <= 0) {
            return $vacio;
        }
        $edad = $v->input_age_years !== null ? (int) $v->input_age_years : null;
        $estac = $v->input_parking !== null ? (int) $v->input_parking : null;
        $banos = $v->input_bathrooms !== null ? (int) $v->input_bathrooms : null;
        $r = \App\Services\Market\PrecioMercado::comparables($colonia->market_zone_id, $colonia->id, (string) $v->input_type, $m2,
            $edad, $v->input_bedrooms !== null ? (int) $v->input_bedrooms : null, $estac);
        if ($r['items']->isEmpty()) {
            return $vacio;
        }
        // Homologación por comparable (método SHF) con factores medidos en su zona
        $cal = \App\Services\Market\PrecioMercado::calibracion($colonia->market_zone_id, (string) $v->input_type);
        $h = \App\Services\Market\PrecioMercado::homologar(['m2' => $m2, 'edad' => $edad, 'banos' => $banos, 'estac' => $estac, 'colonia_id' => $colonia->id], $r['items'], $cal);
        $comps = $r['items'];
        $cv = $h['cv'];
        // Casa en condominio comparada contra casas solas: la base se lleva a condominio con el factor medido
        $ajuste = $r['ajuste_tipo'] ?? null;

        return [
            'grupo' => $r['grupo'] ?? null, 'ajuste_tipo' => $ajuste,
            'n' => $h['usados'],
            'propios' => $comps->where('source', 'own')->count(),
            'ambito' => $r['ambito'],
            'ref' => $r['ref'],
            'base' => (float) $h['base'] * ($ajuste['factor'] ?? 1.0),
            'p25' => $h['homologados']['min'], 'p75' => $h['homologados']['max'],
            'directos' => $h['directos'], 'homologados' => $h['homologados'], 'cv' => $cv, 'fuera' => $h['fuera'],
            'homologacion' => $h['filas'], 'calibracion' => $h['calibracion'],
            // Confianza: comparables suficientes y homologados poco dispersos
            'confianza' => match (true) {
                $h['usados'] >= 10 && $cv !== null && $cv <= 0.12 => 'high',
                $h['usados'] >= 6 && $cv !== null && $cv <= 0.20 => 'medium',
                default => 'low',
            },
            'periodo_reciente' => optional($comps->max('last_seen_at'))->toDateString() ?? optional($comps->max('period'))->toDateString() ?? optional($comps->max('transaction_date'))->toDateString(),
            'ids' => $comps->pluck('id')->all(),
        ];
    }

    // ── Resolución del precio base ─────────────────────────────────────────

    /**
     * El dato oficial de mercado para la base cuando no hay 5 comparables: ver PrecioMercado::oficial().
     * $ageCategoryOverride fuerza la categoría consultada (p. ej. 'new' para el techo de obra nueva).
     */
    protected function resolveSnapshot(PropertyValuation $v, ?string $ageCategoryOverride = null): ?object
    {
        // Valuación v3 (2026-12-02): el dato PUBLICADO del Observatorio (el mismo de /precios) de su zona, tipo y
        // antigüedad; si falta, la antigüedad más cercana del MISMO tipo. Ya no cae a otro tipo de inmueble (una
        // casa no se valúa con precio de departamento) ni a la tabla vieja por colonia.
        if (! $v->input_colonia_id) {
            return null;
        }
        $zoneId = MarketColonia::whereKey($v->input_colonia_id)->value('market_zone_id');

        return $zoneId ? \App\Services\Market\PrecioMercado::oficial($zoneId, 'sale', (string) $v->input_type, $ageCategoryOverride ?? $v->age_category) : null;
    }

    protected function buildPipeline(PropertyValuation $v): array
    {
        // Valuación profesional (2026-12-02): con comparables homologados, antigüedad, superficie, baños y cajones
        // ya están en cada comparable; aquí solo lo que NO se ve en los comparables. Exterior/interior, vistas y
        // orientación son un solo factor (antes tres que se encimaban); la remodelación es parte de la conservación.
        $h = $this->homologado;

        return array_values(array_filter([
            $h ? null : $this->factorAge($v),
            $this->factorCondition($v),
            $this->factorRenovation($v),
            $this->factorBuildingCondition($v),
            $h ? null : $this->factorBathrooms($v),
            $this->factorFloorElevator($v),
            $this->factorLuzVista($v),
            $this->factorSeismic($v),
            $this->factorParking($v),
            $this->factorAmenities($v),
            $this->factorSecurity($v),
            $this->factorWater($v),
            $this->factorStreetType($v),
            $this->factorLegalStatus($v),
            $this->factorMaintenanceFee($v),
            $h ? null : $this->factorSize($v),
        ], fn ($f) => $f !== null && ($f['value'] != 0 || ! empty($f['nota']))));
    }

    /** Depreciación por antigüedad cronológica, con techo (el estado físico se evalúa aparte). */
    public static function depreciacion(float $years): float
    {
        return match (true) {
            $years <= 5  => 0.00,
            $years <= 15 => -0.05,
            $years <= 25 => -0.10,
            $years <= 40 => -0.15,
            default      => -0.18,
        };
    }

    protected function factorAge(PropertyValuation $v): array
    {
        $years = (int) $v->input_age_years;
        $propia = self::depreciacion($years);
        $refEdad = $this->ref['edad'] ?? null;

        if ($refEdad !== null) {
            // Por DIFERENCIA: la base ya es de inmuebles de ~{ref} años (Valuación v3, 2026-12-02)
            $ref = self::depreciacion($refEdad);
            $value = round((1 + $propia) / (1 + $ref) - 1, 4);
            $desc = "Inmueble de {$years} años; la base viene de inmuebles de ~" . round($refEdad) . ' años'
                . ($value == 0.0 ? ', así que no hay ajuste por antigüedad.' : ($value < 0 ? ': es más antiguo, se descuenta la diferencia.' : ': es más nuevo, se suma la diferencia.'));
        } else {
            $value = $propia;
            $desc = $years <= 5 ? 'Inmueble nuevo (0–5 años). Sin depreciación.' : "Inmueble de {$years} años. Depreciación por antigüedad (con techo — el estado de conservación se evalúa aparte).";
        }

        return [
            'key'         => 'age_depreciation',
            'label'       => "Antigüedad ({$years} años)",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    /**
     * Compensa la depreciación por antigüedad cuando el inmueble fue remodelado
     * recientemente — antes este dato (input_renovation_year) se capturaba y se
     * mostraba en la narrativa de IA, pero nunca entraba al cálculo numérico.
     */
    protected function factorRenovation(PropertyValuation $v): ?array
    {
        // Es parte de la conservación: si ya se calificó "excelente / remodelado", no se suma otra vez (antes hasta +21%)
        if (! $v->input_renovation_year || $v->input_condition === 'excellent') return null;
        $years = max(0, now()->year - (int) $v->input_renovation_year);
        [$value, $desc] = match (true) {
            $years <= 3 => [+0.04, "Remodelación reciente ({$v->input_renovation_year}): acabados actuales sobre un estado bueno."],
            $years <= 7 => [+0.02, "Remodelación de hace {$years} años: acabados todavía vigentes."],
            default     => [0.00, ''],
        };
        if ($value === 0.0) return null;

        return ['key' => 'renovation', 'label' => "Remodelación ({$v->input_renovation_year})", 'value' => $value, 'explanation' => $desc];
    }

    /**
     * Factor de condición del edificio (solo aplica a departamentos).
     * Separado de la condición del departamento: el edificio puede estar
     * bien conservado aunque el departamento esté por remodelar, o viceversa.
     */
    protected function factorBuildingCondition(PropertyValuation $v): ?array
    {
        // Solo aplica a departamentos y cuando se especificó la condición del edificio
        if ($v->input_type !== 'apartment' || ! $v->input_building_condition) {
            return null;
        }

        [$value, $label, $desc] = match($v->input_building_condition) {
            'excellent' => [+0.06, 'Excelente',
                'Edificio en condiciones premium, con mantenimiento óptimo y áreas comunes en muy buen estado. Prima por imagen del edificio.'],
            'good'      => [0.00,  'Bueno',
                'Edificio con buen nivel de conservación. Sin ajuste por estado del edificio.'],
            'fair'      => [-0.06, 'Regular',
                'Edificio con desgaste visible en áreas comunes o fachada. Descuento por percepción de mantenimiento.'],
            'poor'      => [-0.12, 'Necesita remodelación',
                'Edificio con deterioro significativo en estructura, fachada o instalaciones comunes. Descuento por riesgo e imagen.'],
            default     => [0.00, '', ''],
        };

        return [
            'key'         => 'building_condition',
            'label'       => "Condición del edificio: {$label}",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorBathrooms(PropertyValuation $v): array
    {
        $full = (int) ($v->input_bathrooms ?? 1);
        $half = (int) ($v->input_half_bathrooms ?? 0);

        [$baseValue, $baseDesc] = match(true) {
            $full === 0 => [-0.10, 'Sin baño completo. Penalización severa por habitabilidad.'],
            $full === 1 => [0.00,  '1 baño completo. Estándar de mercado para unidades de hasta 2 recámaras.'],
            $full === 2 => [+0.05, '2 baños completos. Prima por comodidad y funcionalidad para 2+ recámaras.'],
            default     => [+0.08, "{$full} baños completos. Prima por privacidad y acceso múltiple en la unidad."],
        };

        $halfValue = $half >= 1 ? 0.025 : 0.00;
        $halfDesc  = $half >= 1 ? " Más {$half} medio baño — ventaja funcional para visitas y convivencia diaria." : '';

        $value = round(min($baseValue + $halfValue, 0.10), 4);

        $label = $half > 0
            ? "{$full} baño(s) completo(s) + {$half} medio(s)"
            : "{$full} baño(s)";

        return [
            'key'         => 'bathrooms',
            'label'       => $label,
            'value'       => $value,
            'explanation' => trim($baseDesc . $halfDesc),
        ];
    }

    protected function factorCondition(PropertyValuation $v): array
    {
        // Conservación (criterio Heidecke) contra lo normal del mercado (los comparables se suponen en estado bueno)
        $isApartment = $v->input_type === 'apartment';
        [$value, $label, $desc] = match ($v->input_condition) {
            'excellent' => [+0.08, 'Excelente / remodelado', 'Conservación excelente o remodelado: acabados y instalaciones por arriba de lo normal en su antigüedad.'],
            'good'      => [0.00, 'Bueno', 'Conservación normal para su antigüedad. Sin ajuste.'],
            'fair'      => [-0.08, 'Regular', 'Requiere mantenimiento o mejoras menores (pintura, acabados, instalaciones puntuales).'],
            'poor'      => [-0.18, 'Necesita remodelación', 'Requiere inversión significativa (instalaciones, acabados, baños y cocina).'],
            default     => [0.00, 'Sin datos', ''],
        };

        return ['key' => 'condition', 'label' => ($isApartment ? 'Conservación del departamento: ' : 'Conservación: ') . $label, 'value' => $value, 'explanation' => $desc];
    }

    protected function factorFloorElevator(PropertyValuation $v): ?array
    {
        $floor = $v->input_floor;      // 1 = planta baja
        if ($floor === null || $v->input_type !== 'apartment') return null;
        $elev = (bool) $v->input_has_elevator;
        $jardin = (float) ($v->input_m2_exterior ?? 0) > 0;
        if ($elev) {
            [$value, $desc] = match (true) {
                $floor === 1 && $jardin => [+0.02, 'Planta baja con área exterior privada: prima por jardín/patio (los m² exteriores se suman aparte).'],
                $floor === 1            => [-0.05, 'Planta baja sin jardín: menos privacidad y más ruido de la calle y del acceso.'],
                $floor <= 4             => [0.00, "Piso {$floor} con elevador. Sin ajuste."],
                $floor <= 9             => [+0.02, "Piso {$floor} con elevador: prima por altura e iluminación."],
                default                 => [+0.04, "Piso {$floor} con elevador: prima por altura."],
            };
        } else {
            [$value, $desc] = match (true) {
                $floor <= 2  => [0.00, $floor === 1 ? 'Planta baja en edificio sin elevador: el acceso más cómodo. Sin ajuste.' : 'Piso 2 sin elevador. Sin ajuste.'],
                $floor === 3 => [-0.03, 'Piso 3 sin elevador: descuento por escaleras.'],
                $floor === 4 => [-0.06, 'Piso 4 sin elevador: descuento por escaleras.'],
                default      => [-0.12, "Piso {$floor} sin elevador: descuento importante por acceso."],
            };
        }

        return ['key' => 'floor_elevator', 'label' => ($floor === 1 ? 'Planta baja' : "Piso {$floor}") . ($elev ? ' con elevador' : ' sin elevador'), 'value' => $value, 'explanation' => $desc];
    }

    /** Luz y vista en UN factor (antes exterior/interior, vistas y orientación se sumaban por separado). Tope ±6%. */
    protected function factorLuzVista(PropertyValuation $v): ?array
    {
        $partes = [];
        $suma = 0.0;
        if ($v->input_type === 'apartment' && $v->input_unit_position) {
            $x = ['exterior' => 0.03, 'interior' => -0.04][$v->input_unit_position] ?? 0;
            $suma += $x;
            $partes[] = $v->input_unit_position === 'exterior' ? 'exterior' : 'interior';
        }
        if ($v->input_views) {
            $x = ['city' => 0.04, 'park' => 0.03, 'garden' => 0.015, 'street' => 0.0, 'interior' => 0.0][$v->input_views] ?? 0;
            $suma += $x;
            $partes[] = ['city' => 'vista panorámica', 'park' => 'vista a parque', 'garden' => 'vista a jardín', 'street' => 'vista a calle', 'interior' => 'vista a patio interior'][$v->input_views] ?? $v->input_views;
        }
        if ($v->input_type === 'apartment' && $v->input_orientation) {
            // CDMX (19° N): el sol pasa al sur casi todo el año → sur = más luz; el comprador lo pondera poco
            $x = ['sur' => 0.02, 'sureste' => 0.015, 'suroeste' => 0.01, 'este' => 0.005, 'oeste' => 0.0, 'noreste' => -0.005, 'noroeste' => -0.01, 'norte' => -0.02][$v->input_orientation] ?? 0;
            $suma += $x;
            $partes[] = 'orientación ' . $v->input_orientation;
        }
        if (! $partes) return null;
        $value = round(max(-0.06, min(0.06, $suma)), 4);

        return ['key' => 'luz_vista', 'label' => 'Luz y vista: ' . implode(', ', $partes), 'value' => $value,
            'explanation' => 'Iluminación natural, vista y orientación evaluadas juntas (tope ±6%) para no sumar dos veces lo mismo.'];
    }



    protected function factorSeismic(PropertyValuation $v): ?array
    {
        $anio = $v->input_age_years !== null ? now()->year - (int) $v->input_age_years : null;
        $status = $v->input_seismic_status;
        // "Desconocido" solo descuenta en edificios anteriores al reglamento posterior al sismo de 1985
        if (! $status || $status === 'none' || ($status === 'unknown' && $anio !== null && $anio >= 1987)) return null;
        [$value, $label, $desc] = match ($status) {
            'damaged_repaired'   => [-0.08, 'Daño sísmico reparado', 'El edificio sufrió daño en sismo y fue reparado sin reforzamiento certificado: el comprador lo descuenta pese a la reparación.'],
            'damaged_reinforced' => [-0.04, 'Daño sísmico con reforzamiento estructural', 'Reforzamiento estructural certificado: garantía técnica; queda un descuento menor por percepción.'],
            'unknown'            => [-0.03, 'Historial sísmico por verificar (edificio anterior a 1987)', 'Construido antes del reglamento de construcción posterior al sismo de 1985 y sin información sobre daños: descuento de precaución. Se recomienda dictamen estructural.'],
            default              => [0.00, '', ''],
        };

        return ['key' => 'seismic_status', 'label' => $label, 'value' => $value, 'explanation' => $desc];
    }

    protected function factorParking(PropertyValuation $v): ?array
    {
        $parking     = $v->input_parking;
        $parkingType = $v->input_parking_type ?? 'regular';

        // Valor base por número de cajones
        $curva = fn ($n) => match (true) { $n <= 0 => -0.10, $n < 1.5 => 0.00, $n < 2.5 => +0.06, default => +0.10 };
        [$baseValue, $baseDesc] = match(true) {
            $parking === 0 => [-0.10, 'Sin cajón de estacionamiento. Alta penalización en BJ.'],
            $parking === 1 => [0.00,  '1 cajón de estacionamiento. Estándar de mercado.'],
            $parking === 2 => [+0.06, '2 cajones de estacionamiento. Prima por acceso adicional.'],
            default        => [+0.10, "{$parking} cajones de estacionamiento. Prima por oferta amplia."],
        };
        // Por DIFERENCIA contra los cajones típicos de los comparables (Valuación v3)
        if (($refEstac = $this->ref['estac'] ?? null) !== null && $parking !== null) {
            $baseValue = round((1 + $curva((int) $parking)) / (1 + $curva($refEstac)) - 1, 4);
            $baseDesc = ($parking === 0 ? 'Sin cajón' : "{$parking} cajón(es)") . '; los comparables tienen ~' . round($refEstac, 1) . ($baseValue == 0.0 ? ': sin ajuste.' : '.');
        }

        // Penalización adicional por tipo de estacionamiento
        [$typePenalty, $typeDesc] = match($parkingType) {
            'tandem' => [-0.05, 'En fila (tándem): requiere mover un vehículo para acceder al otro. Penalización por inconveniencia percibida.'],
            'lift'   => [-0.08, 'Eleva autos (elevador mecánico): menor percepción de calidad, riesgo de falla mecánica y lentitud de acceso. Penalización de mercado.'],
            default  => [0.00,  ''],
        };

        // Con comparables homologados, la cantidad de cajones ya está en cada comparable: aquí solo el tipo
        if ($this->homologado) {
            if ($typePenalty == 0.0) return null;
            $baseValue = 0.0;
            $baseDesc = '';
        }
        $value = round(max($baseValue + $typePenalty, -0.15), 4);

        $typeLabel = match($parkingType) {
            'tandem' => ' en fila (tándem)',
            'lift'   => ' con eleva autos',
            default  => '',
        };

        $explanation = $parking === 0
            ? $baseDesc
            : trim($baseDesc . ($typeDesc ? " {$typeDesc}" : ''));

        $countLabel = $parking === 0
            ? 'Sin estacionamiento'
            : "{$parking} cajón(es){$typeLabel}";

        return [
            'key'         => 'parking',
            'label'       => $countLabel,
            'value'       => $value,
            'explanation' => $explanation,
        ];
    }

    /** Lo que es NORMAL en cada antigüedad: no suma prima (los comparables de esa edad ya lo tienen). */
    private const AMENIDADES_NORMALES = ['new' => ['gym', 'lobby'], 'mid' => [], 'old' => []];

    private const SEGURIDAD_NORMAL = ['new' => ['doorman', 'cameras', 'intercom'], 'mid' => ['cameras', 'intercom'], 'old' => ['intercom']];

    protected function factorAmenities(PropertyValuation $v): ?array
    {
        $cat = $v->age_category;
        $normal = self::AMENIDADES_NORMALES[$cat] ?? [];
        $items = [
            // Del departamento (privadas): el roof solo si no se capturaron sus m² (si sí, ya se valúan como superficie)
            'rooftop' => [$v->input_has_rooftop && ! (float) $v->input_m2_exterior, 0.02, 'roof privado'],
            'balcony' => [$v->input_has_balcony && ! (float) $v->input_m2_exterior, 0.015, 'balcón'],
            'service' => [$v->input_has_service_room, 0.02, 'cuarto de servicio'],
            'storage' => [$v->input_has_storage, 0.015, 'bodega'],
            // Del edificio
            'gym' => [$v->input_has_gym, 0.02, 'gimnasio'],
            'pool' => [$v->input_has_pool, 0.03, 'alberca'],
            'lobby' => [$v->input_has_lobby, 0.01, 'lobby'],
        ];
        $suma = 0.0;
        $con = $normales = [];
        foreach ($items as $k => [$tiene, $valor, $nombre]) {
            if (! $tiene) continue;
            if (in_array($k, $normal, true)) {
                $normales[] = $nombre;
                continue;
            }
            $suma += $valor;
            $con[] = $nombre;
        }
        if (! $con && ! $normales) return null;
        $value = round(min($suma, 0.06), 4);

        return ['key' => 'amenities', 'label' => 'Amenidades: ' . implode(', ', array_merge($con, $normales)), 'value' => $value,
            'explanation' => ($con ? 'Prima por lo que está arriba de lo normal en su antigüedad: ' . implode(', ', $con) . ' (tope 6%).' : '')
                . ($normales ? ' ' . ucfirst(implode(', ', $normales)) . ': lo normal en edificios de su antigüedad, ya incluido en los comparables.' : '')];
    }

    protected function factorSecurity(PropertyValuation $v): ?array
    {
        $normal = self::SEGURIDAD_NORMAL[$v->age_category] ?? [];
        $items = ['doorman' => [$v->input_has_doorman, 0.025, 'portero/vigilancia 24 h'], 'cameras' => [$v->input_has_security_cameras, 0.01, 'cámaras'],
            'intercom' => [$v->input_has_intercom, 0.005, 'interfón'], 'alarm' => [$v->input_has_alarm, 0.005, 'alarma']];
        $suma = 0.0;
        $con = $normales = [];
        foreach ($items as $k => [$tiene, $valor, $nombre]) {
            if (! $tiene) continue;
            in_array($k, $normal, true) ? $normales[] = $nombre : ($con[] = $nombre) && ($suma += $valor);
        }
        if (! $con && ! $normales) return null;

        return ['key' => 'security', 'label' => 'Seguridad: ' . implode(', ', array_merge($con, $normales)), 'value' => round(min($suma, 0.03), 4),
            'explanation' => ($con ? 'Prima por seguridad arriba de lo normal en su antigüedad: ' . implode(', ', $con) . ' (tope 3%).' : '')
                . ($normales ? ' ' . ucfirst(implode(', ', $normales)) . ': lo normal en su antigüedad, ya incluido en los comparables.' : '')];
    }

    /** Agua: en BJ el tandeo es frecuente; Sacmex recomienda reserva para 48 h. Solo descuenta lo insuficiente. */
    protected function factorWater(PropertyValuation $v): ?array
    {
        return match ($v->input_water_supply) {
            'insuficiente' => ['key' => 'water', 'label' => 'Agua: sin cisterna y tinaco insuficiente', 'value' => -0.03,
                'explanation' => 'Con cortes y tandeo frecuentes en Benito Juárez, el comprador descuenta no tener reserva de agua (Sacmex recomienda capacidad para 48 horas).'],
            'cisterna', 'tinaco' => ['key' => 'water', 'label' => $v->input_water_supply === 'cisterna' ? 'Agua: con cisterna' : 'Agua: tinaco suficiente', 'value' => 0.0,
                'nota' => true, 'explanation' => 'Reserva de agua adecuada: lo esperado en Benito Juárez. Sin ajuste, pero suma en la presentación del inmueble.'],
            default => null,
        };
    }


    protected function factorStreetType(PropertyValuation $v): ?array
    {
        if (! $v->input_street_type || $v->input_street_type === 'residential') return null;   // residencial = lo normal
        [$value, $label, $desc] = match ($v->input_street_type) {
            'quiet'      => [+0.02, 'Privada o calle cerrada tranquila', 'Bajo tráfico y acceso más controlado: prima por tranquilidad y seguridad.'],
            'commercial' => [-0.02, 'Zona comercial / concurrida', 'Ruido, tráfico y estacionamiento saturado.'],
            'principal'  => [-0.03, 'Avenida principal', 'Ruido y contaminación de avenida de alto tráfico (ej. Insurgentes, División del Norte).'],
            'dead_end'   => [-0.03, 'Callejón sin infraestructura', 'Acceso difícil y poca imagen urbana.'],
            default      => [0.00, '', ''],
        };

        return ['key' => 'street_type', 'label' => "Entorno: {$label}", 'value' => $value, 'explanation' => $desc];
    }

    protected function factorLegalStatus(PropertyValuation $v): ?array
    {
        if (! $v->input_legal_status || $v->input_legal_status === 'clear') return null;
        [$value, $label, $desc] = match ($v->input_legal_status) {
            'pending_deed' => [-0.20, 'Sin escritura', 'Sin escritura no hay compraventa ante notario ni crédito hipotecario: solo compra quien paga de contado y descuenta el costo y el riesgo de regularizar (escriturar cuesta ~5–8% del valor). Recomendación: regularizar antes de vender (la Jornada Notarial de la CDMX reduce impuestos y honorarios).'],
            'succession'   => [0.00, 'Sucesión en trámite', 'La herencia no reduce el valor del inmueble, pero no se puede escriturar a un comprador hasta concluir la adjudicación. Este valor es el de venta ya adjudicado; vender antes (cesión de derechos) implica un descuento fuerte y riesgo.'],
            'mortgage'     => [0.00, 'Con hipoteca', 'La hipoteca se liquida con el precio de la venta en la misma firma: no cambia el valor, solo el proceso (carta de saldo y cancelación).'],
            'unknown'      => [0.00, 'Por verificar', 'Antes de publicar conviene revisar escritura, predial, agua y certificado de libertad de gravamen.'],
            default        => [0.00, '', ''],
        };

        return ['key' => 'legal_status', 'label' => "Situación legal: {$label}", 'value' => $value, 'explanation' => $desc, 'nota' => true];
    }

    protected function factorMaintenanceFee(PropertyValuation $v): ?array
    {
        // Aplica a departamentos y casas en condominio (ambos pagan cuota) — casa en condominio desde 2026-11-27
        if (!in_array($v->input_type, ['apartment', 'condo_house'], true)) return null;
        $fee = (int) ($v->input_maintenance_fee ?? 0);
        if ($fee <= 0) return null;

        // Por m² (2026-12-02): $5,000 en 200 m² ($25/m²) es normal; en 60 m² ($83/m²) es alta. Sin m², por monto.
        $m2 = (float) ($v->input_m2_const ?: $v->input_m2_total);
        if ($m2 > 0) {
            $porM2 = $fee / $m2;
            [$value, $label] = match (true) {
                $porM2 <= 25 => [0.00, 'normal'],
                $porM2 <= 40 => [-0.01, 'algo alta'],
                $porM2 <= 60 => [-0.025, 'alta'],
                default      => [-0.04, 'muy alta'],
            };
            $desc = 'Cuota de $' . number_format($fee) . '/mes = $' . number_format($porM2, 0) . ' por m² al mes (' . $label . '). '
                . ($value < 0 ? 'Una cuota alta para su tamaño eleva el costo de vivir ahí y reduce compradores.' : 'Dentro de lo normal para su tamaño.');
        } else {
            [$value, $label] = match (true) {
                $fee <= 2500 => [0.00, 'normal'],
                $fee <= 4000 => [-0.02, 'alta'],
                default      => [-0.035, 'muy alta'],
            };
            $desc = "Cuota de \${$fee}/mes ({$label}).";
        }

        if ($value === 0.0) return null; // bajo mantenimiento no cambia precio

        return [
            'key'         => 'maintenance_fee',
            'label'       => 'Mantenimiento: $' . number_format($fee) . "/mes ({$label})",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    /** Prima/castigo por superficie (compactos con más demanda, grandes con menos liquidez). */
    public static function curvaTamano(float $m2): float
    {
        return match (true) {
            $m2 < 50   => +0.05,
            $m2 <= 90  => 0.00,
            $m2 <= 150 => -0.03,
            default    => -0.06,
        };
    }

    protected function factorSize(PropertyValuation $v): array
    {
        $m2 = (float) ($v->input_m2_const ?? $v->input_m2_total);
        $refM2 = $this->ref['m2'] ?? null;
        if ($refM2) {
            // Por DIFERENCIA contra el tamaño típico de los comparables (que ya son de tamaño parecido)
            $value = round((1 + self::curvaTamano($m2)) / (1 + self::curvaTamano($refM2)) - 1, 4);
            $desc = "Superficie de {$m2}m²; los comparables rondan " . round($refM2) . 'm²' . ($value == 0.0 ? ': sin ajuste.' : '.');
        } else {
            $value = self::curvaTamano($m2);
            $desc = match (true) {
                $m2 < 50   => "Superficie de {$m2}m². Inmuebles compactos tienen alta demanda en BJ.",
                $m2 <= 90  => "Superficie de {$m2}m². Rango estándar de mercado.",
                $m2 <= 150 => "Superficie de {$m2}m². Menor liquidez por tamaño.",
                default    => "Superficie de {$m2}m². Mercado más reducido para inmuebles grandes.",
            };
        }

        return [
            'key'         => 'size',
            'label'       => "Superficie ({$m2}m²)",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    // ── Diagnóstico y precio sugerido ─────────────────────────────────────

    protected function diagnose(float $adjusted, float $base): string
    {
        $ratio = $adjusted / $base;

        return match(true) {
            $ratio > 1.05  => 'above_market',
            $ratio < 0.85  => 'opportunity',
            default        => 'on_market',
        };
    }

    protected function suggestListPrice(int $mid, string $diagnosis): int
    {
        // Precio de publicación = valor estimado + el margen de negociación normal de la zona (Fase 2, 2026-12-02):
        // es el "Precio de mercado · recomendado" de la Estrategia de precio del PDF, así portada, estrategia y
        // texto de la IA dicen el mismo número (antes 0–4% según diagnóstico y otro número en la estrategia).
        return (int) (round($mid / (1 - \App\Services\Market\PrecioMercado::NEGOCIACION) / 10000) * 10000);
    }
}
