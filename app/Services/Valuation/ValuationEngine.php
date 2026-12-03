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

        if ($comps['n'] >= 5) {
            $basePrice = $comps['base'];
            $baseMeta = ['metodo' => 'comparables'] + $comps;
        } else {
            $basePrice = $peerAvg ?? 0.0;
            $baseMeta = ['metodo' => 'zona', 'n' => $comps['n'],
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
        $this->ref = match ($baseMeta['metodo']) {
            'comparables' => $comps['ref'],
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
        $m2  = $esTerrenoResidual ? (float) $tr['terreno_m2'] : (float) ($valuation->input_m2_const ?? $valuation->input_m2_total);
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

    /**
     * Comparables reales del Observatorio para esta valuación: misma zona y tipo, superficie ±35%, últimos 180 días,
     * de preferencia misma antigüedad; ventas cerradas propias (source 'own') pesan doble y sin descuento.
     * Base = mediana ponderada del precio/m² (anuncios con -6% de oferta a cierre), sin atípicos.
     */
    protected function comparables(PropertyValuation $v): array
    {
        $vacio = ['n' => 0, 'ref' => ['edad' => null, 'm2' => null, 'estac' => null]];
        $colonia = $v->input_colonia_id ? MarketColonia::find($v->input_colonia_id) : null;
        $m2 = (float) ($v->input_m2_const ?: $v->input_m2_total);
        if (! $colonia?->market_zone_id || $m2 <= 0) {
            return $vacio;
        }
        // Valuación v3: los más parecidos de SU colonia (o de la zona), solo anuncios comprobados y vigentes + ventas propias
        $r = \App\Services\Market\PrecioMercado::comparables($colonia->market_zone_id, $colonia->id, (string) $v->input_type, $m2,
            $v->input_age_years !== null ? (int) $v->input_age_years : null, $v->input_bedrooms !== null ? (int) $v->input_bedrooms : null,
            $v->input_parking !== null ? (int) $v->input_parking : null);
        $comps = $r['items'];
        if ($comps->isEmpty()) {
            return $vacio;
        }
        // Precio/m² ya en términos de cierre; propios pesan doble
        $puntos = $comps->flatMap(function ($c) {
            $propio = $c->source === 'own';
            $pm2 = $propio && $c->sale_price && $c->m2_construction ? (float) $c->sale_price / (float) $c->m2_construction : (float) $c->price_m2 * (1 - self::DESCUENTO_OFERTA);
            return array_fill(0, $propio ? 2 : 1, $pm2);
        });
        $st = \App\Services\Market\MercadoEstadistica::estadisticas(collect($puntos));
        if ($st['n'] === 0) {
            return $vacio;
        }

        return [
            'n' => $comps->count(),
            'propios' => $comps->where('source', 'own')->count(),
            'ambito' => $r['ambito'],
            'ref' => $r['ref'],
            'base' => (float) $st['mediana'],
            'p25' => $st['p25'], 'p75' => $st['p75'],
            'confianza' => \App\Services\Market\MercadoEstadistica::confianza(['n' => $comps->count(), 'cv' => $st['cv']]),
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
        return array_filter([
            $this->factorAge($v),
            $this->factorRenovation($v),
            $this->factorBuildingCondition($v),
            $this->factorBathrooms($v),
            $this->factorCondition($v),
            $this->factorFloorElevator($v),
            $this->factorUnitPosition($v),
            $this->factorOrientation($v),
            $this->factorSeismic($v),
            $this->factorParking($v),
            $this->factorAmenities($v),
            $this->factorSecurity($v),
            $this->factorViews($v),
            $this->factorStreetType($v),
            $this->factorLegalStatus($v),
            $this->factorMaintenanceFee($v),
            $this->factorSize($v),
        ], fn($f) => $f !== null);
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
        if (! $v->input_renovation_year) return null;

        $years = now()->year - (int) $v->input_renovation_year;
        if ($years < 0) $years = 0;

        [$value, $desc] = match(true) {
            $years <= 3  => [+0.06, "Remodelación reciente ({$v->input_renovation_year}). Acabados actuales, compensa parte de la depreciación por antigüedad."],
            $years <= 7  => [+0.03, "Remodelación de hace {$years} años. Acabados todavía vigentes."],
            $years <= 15 => [+0.01, "Remodelación de hace {$years} años. Compensación leve — ya no son acabados recientes."],
            default      => [0.00,  ''],
        };

        if ($value === 0.0) return null;

        return [
            'key'         => 'renovation',
            'label'       => "Remodelación reciente ({$v->input_renovation_year})",
            'value'       => $value,
            'explanation' => $desc,
        ];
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
        $isApartment = $v->input_type === 'apartment';

        [$value, $label, $desc] = match($v->input_condition) {
            'excellent' => [+0.15, 'Excelente / Remodelado',
                $isApartment
                    ? 'Departamento en condición premium o remodelado recientemente. Prima por acabados.'
                    : 'Inmueble en condición premium o remodelado recientemente. Prima de conservación.'],
            'good'      => [0.00,  'Bueno',
                $isApartment
                    ? 'Conservación del departamento buena. Sin ajuste.'
                    : 'Conservación buena. Sin ajuste.'],
            'fair'      => [-0.08, 'Regular',
                $isApartment
                    ? 'Departamento requiere mantenimiento o mejoras menores. Descuento aplicado.'
                    : 'Requiere mantenimiento o mejoras menores. Descuento aplicado.'],
            'poor'      => [-0.18, 'Necesita remodelación',
                $isApartment
                    ? 'Departamento requiere inversión significativa. Descuento por condición.'
                    : 'Requiere inversión significativa. Descuento por condición.'],
            default     => [0.00,  'Sin datos', ''],
        };

        $factorLabel = $isApartment
            ? "Condición del departamento: {$label}"
            : "Estado de conservación: {$label}";

        return [
            'key'         => 'condition',
            'label'       => $factorLabel,
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorFloorElevator(PropertyValuation $v): ?array
    {
        $floor   = $v->input_floor;
        $elev    = $v->input_has_elevator;

        if ($floor === null) return null;

        if ($elev) {
            $value = $floor >= 5 ? +0.04 : 0.00;
            $desc  = $floor >= 5
                ? "Piso {$floor} con elevador. Prima por altura y vista."
                : "Piso {$floor} con elevador. Sin ajuste.";
        } else {
            // Bug corregido: planta baja NO necesita elevador — es el piso más fácil
            // de acceder sin uno, así que no debe penalizarse más que pisos altos
            // (antes -8%, peor que pisos 2-4 con -4%, lo cual era ilógico).
            [$value, $desc] = match(true) {
                $floor === 1     => [0.00,  "Planta baja. No requiere elevador — sin descuento por accesibilidad."],
                $floor <= 4      => [-0.04, "Piso {$floor} sin elevador. Descuento moderado."],
                default          => [-0.12, "Piso {$floor} sin elevador. Descuento significativo por acceso."],
            };
        }

        return [
            'key'         => 'floor_elevator',
            'label'       => "Piso {$floor}" . ($elev ? ' con elevador' : ' sin elevador'),
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorUnitPosition(PropertyValuation $v): ?array
    {
        if ($v->input_type !== 'apartment' || !$v->input_unit_position) return null;

        [$value, $label, $desc] = match($v->input_unit_position) {
            'exterior' => [+0.05, 'Departamento exterior', 'Vista a calle o jardín, ventilación e iluminación natural. Prima de mercado.'],
            'interior' => [-0.05, 'Departamento interior', 'Sin vista directa al exterior. Descuento por menor iluminación y privacidad.'],
            default    => [0.00,  '',                       ''],
        };

        return [
            'key'         => 'unit_position',
            'label'       => $label,
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorOrientation(PropertyValuation $v): ?array
    {
        if ($v->input_type !== 'apartment' || !$v->input_orientation) return null;

        // En CDMX: sur/sureste = más luz natural todo el año → prima
        // Norte = menos luz → descuento. Este/Oeste = neutro.
        [$value, $desc] = match($v->input_orientation) {
            'sur'      => [+0.04, 'Orientación sur: máxima luz natural durante todo el año en CDMX. Prima de mercado.'],
            'sureste'  => [+0.03, 'Orientación sureste: excelente luz matutina y tarde. Prima moderada.'],
            'suroeste' => [+0.02, 'Orientación suroeste: buena iluminación vespertina. Prima leve.'],
            'este'     => [+0.01, 'Orientación este: luz matutina. Ajuste mínimo positivo.'],
            'oeste'    => [0.00,  'Orientación oeste: luz vespertina. Sin ajuste significativo.'],
            'noreste'  => [-0.01, 'Orientación noreste: luz limitada. Ajuste mínimo negativo.'],
            'noroeste' => [-0.02, 'Orientación noroeste: poca luz solar directa. Descuento leve.'],
            'norte'    => [-0.04, 'Orientación norte: mínima luz natural en CDMX. Descuento de mercado.'],
            default    => [0.00,  ''],
        };

        $label = ucfirst($v->input_orientation);

        return [
            'key'         => 'orientation',
            'label'       => "Orientación: {$label}",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorSeismic(PropertyValuation $v): ?array
    {
        if (!$v->input_seismic_status || $v->input_seismic_status === 'none') return null;

        [$value, $label, $desc] = match($v->input_seismic_status) {
            'damaged_repaired' => [
                -0.08,
                'Edificio con daño sísmico reparado',
                'El edificio sufrió daños en sismo y fue reparado. Existe percepción negativa de mercado (factor psicológico) pese a la reparación. Descuento por menor demanda.',
            ],
            'damaged_reinforced' => [
                -0.04,
                'Edificio con daño sísmico y reforzamiento estructural',
                'El edificio fue dañado en sismo pero sometido a reforzamiento estructural certificado. El reforzamiento da garantía técnica; descuento reducido por percepción de mercado residual.',
            ],
            'unknown' => [
                -0.03,
                'Historial sísmico desconocido',
                'No se cuenta con información verificable sobre daño sísmico. Descuento de precaución por incertidumbre.',
            ],
            default => [0.00, '', ''],
        };

        return [
            'key'         => 'seismic_status',
            'label'       => $label,
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorParking(PropertyValuation $v): array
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

    protected function factorAmenities(PropertyValuation $v): ?array
    {
        // Amenidades de la unidad
        $unitExtras = [];
        if ($v->input_has_rooftop)      $unitExtras[] = 'rooftop privado';
        if ($v->input_has_balcony)      $unitExtras[] = 'balcón';
        if ($v->input_has_service_room) $unitExtras[] = 'cuarto de servicio';
        if ($v->input_has_storage)      $unitExtras[] = 'bodega';

        // Amenidades del edificio
        $buildingExtras = [];
        if ($v->input_has_gym)   $buildingExtras[] = 'gimnasio';
        if ($v->input_has_pool)  $buildingExtras[] = 'alberca';
        if ($v->input_has_lobby) $buildingExtras[] = 'lobby';

        $allExtras = array_merge($unitExtras, $buildingExtras);
        if (empty($allExtras)) return null;

        $raw = 0.0;
        // Unidad
        if ($v->input_has_rooftop)      $raw += 0.040;
        if ($v->input_has_balcony)      $raw += 0.025;
        if ($v->input_has_service_room) $raw += 0.030;
        if ($v->input_has_storage)      $raw += 0.020;
        // Edificio
        if ($v->input_has_gym)   $raw += 0.030;
        if ($v->input_has_pool)  $raw += 0.040;
        if ($v->input_has_lobby) $raw += 0.020;

        $value = min($raw, 0.12); // cap ampliado para incluir amenidades de edificio

        return [
            'key'         => 'amenities',
            'label'       => 'Amenidades: ' . implode(', ', $allExtras),
            'value'       => round($value, 4),
            'explanation' => 'Prima por amenidades de unidad y edificio: ' . implode(', ', $allExtras) . '.',
        ];
    }

    protected function factorSecurity(PropertyValuation $v): ?array
    {
        $items = [];
        if ($v->input_has_doorman)            $items[] = 'portero/guardia 24h';
        if ($v->input_has_security_cameras)   $items[] = 'cámaras de seguridad';
        if ($v->input_has_intercom)           $items[] = 'intercomunicador';
        if ($v->input_has_alarm)              $items[] = 'alarma';

        if (empty($items)) return null;

        $raw = 0.0;
        if ($v->input_has_doorman)            $raw += 0.035;
        if ($v->input_has_security_cameras)   $raw += 0.015;
        if ($v->input_has_intercom)           $raw += 0.010;
        if ($v->input_has_alarm)              $raw += 0.005;

        $value = min($raw, 0.055); // cap

        return [
            'key'         => 'security',
            'label'       => 'Seguridad: ' . implode(', ', $items),
            'value'       => round($value, 4),
            'explanation' => 'Prima por sistemas de seguridad: ' . implode(', ', $items) . '. Mayor percepción de seguridad y acceso controlado aumenta el atractivo para compradores.',
        ];
    }

    protected function factorViews(PropertyValuation $v): ?array
    {
        if (!$v->input_views) return null;

        [$value, $desc] = match($v->input_views) {
            'city'     => [+0.050, 'Vista a la ciudad o panorámica. Prima por exclusividad y percepción de amplitud.'],
            'park'     => [+0.035, 'Vista a parque o área verde. Prima por bienestar y rareza en zona urbana.'],
            'garden'   => [+0.020, 'Vista a jardín o patio abierto. Prima moderada por privacidad y ambiente.'],
            'street'   => [+0.010, 'Vista a calle. Ajuste positivo menor: iluminación y presencia urbana.'],
            'interior' => [0.000,  'Vista a patio interior. Sin ajuste por vistas.'],
            default    => [0.000,  ''],
        };

        if ($value === 0.0 && $v->input_views === 'interior') {
            // Still record it for transparency but as neutral
            return [
                'key'         => 'views',
                'label'       => 'Vistas: patio interior',
                'value'       => 0.0,
                'explanation' => $desc,
            ];
        }

        if ($value === 0.0) return null;

        $label = match($v->input_views) {
            'city'   => 'Vistas: ciudad / panorámica',
            'park'   => 'Vistas: parque / área verde',
            'garden' => 'Vistas: jardín',
            'street' => 'Vistas: calle',
            default  => 'Vistas: ' . $v->input_views,
        };

        return [
            'key'         => 'views',
            'label'       => $label,
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorStreetType(PropertyValuation $v): ?array
    {
        if (!$v->input_street_type) return null;

        [$value, $label, $desc] = match($v->input_street_type) {
            'quiet'       => [+0.020, 'Calle tranquila / interior',
                'Calle de bajo tráfico sin salida o interior de privada. Prima por tranquilidad, seguridad y calidad de vida.'],
            'residential' => [+0.010, 'Calle residencial',
                'Calle residencial de tráfico moderado. Ajuste positivo menor por entorno habitacional.'],
            'commercial'  => [-0.015, 'Zona comercial / concurrida',
                'Calle comercial con alto tráfico, ruido y saturación de estacionamiento. Descuento por calidad de vida reducida.'],
            'principal'   => [-0.020, 'Avenida principal',
                'Avenida principal de alto tráfico (ej. Insurgentes, División del Norte). Descuento por ruido, contaminación y acceso complicado para peatones.'],
            'dead_end'    => [-0.030, 'Callejón / cerrada sin infraestructura',
                'Callejón o cerrada de difícil acceso, sin imagen urbana adecuada. Descuento por menor demanda y percepción de seguridad.'],
            default       => [0.00, '', ''],
        };

        return [
            'key'         => 'street_type',
            'label'       => "Entorno: {$label}",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorLegalStatus(PropertyValuation $v): ?array
    {
        if (!$v->input_legal_status || $v->input_legal_status === 'clear') return null;

        [$value, $label, $desc] = match($v->input_legal_status) {
            'mortgage'     => [
                -0.015,
                'Con hipoteca / gravamen activo',
                'Inmueble con hipoteca vigente. Requiere liquidación previa al traspaso; limita el perfil de compradores y alarga el proceso. Descuento leve por complejidad legal.',
            ],
            'pending_deed' => [
                -0.030,
                'Escrituración pendiente',
                'Inmueble sin escritura o en proceso de regularización. Riesgo legal real para el comprador. Descuento significativo por incertidumbre jurídica.',
            ],
            'unknown'      => [
                -0.010,
                'Estado legal desconocido',
                'No se cuenta con información verificable sobre el estado legal del inmueble. Descuento de precaución.',
            ],
            default => [0.00, '', ''],
        };

        return [
            'key'         => 'legal_status',
            'label'       => "Estado legal: {$label}",
            'value'       => $value,
            'explanation' => $desc,
        ];
    }

    protected function factorMaintenanceFee(PropertyValuation $v): ?array
    {
        // Aplica a departamentos y casas en condominio (ambos pagan cuota) — casa en condominio desde 2026-11-27
        if (!in_array($v->input_type, ['apartment', 'condo_house'], true)) return null;
        $fee = (int) ($v->input_maintenance_fee ?? 0);
        if ($fee <= 0) return null;

        [$value, $label, $desc] = match(true) {
            $fee <= 1500 => [0.00, 'Mantenimiento bajo',
                "Cuota de \${$fee}/mes. Mantenimiento accesible, sin impacto negativo en la valuación."],
            $fee <= 2500 => [-0.010, 'Mantenimiento moderado',
                "Cuota de \${$fee}/mes. Impacto leve en poder de compra del adquirente."],
            $fee <= 4000 => [-0.020, 'Mantenimiento elevado',
                "Cuota de \${$fee}/mes. Reduce el perfil de compradores y eleva el costo total de posesión."],
            default      => [-0.035, 'Mantenimiento muy alto',
                "Cuota de \${$fee}/mes. Cuota significativa que restringe el mercado potencial y puede frenar la decisión de compra."],
        };

        if ($value === 0.0) return null; // bajo mantenimiento no cambia precio

        return [
            'key'         => 'maintenance_fee',
            'label'       => "Mantenimiento: \${$fee}/mes ({$label})",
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
        // Margen de negociación. Antes "opportunity" sumaba 6%: subía el precio justo cuando el inmueble
        // vale MENOS que sus comparables (2026-11-29).
        $multiplier = match($diagnosis) {
            'above_market' => 1.00,
            default        => 1.04,
        };

        // Redondear al millar más cercano
        return (int) (round($mid * $multiplier / 1000) * 1000);
    }
}
