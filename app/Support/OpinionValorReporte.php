<?php

namespace App\Support;

use App\Models\MarketColonia;
use App\Models\MarketComparable;
use App\Models\PropertyValuation;
use App\Services\Market\MercadoEstadistica;
use App\Services\Market\PrecioMercado;
use App\Services\Valuation\ValuationEngine;

/**
 * Lo que el PDF de la Opinión de Valor le muestra al propietario además del valor (Fase 2, 2026-12-02,
 * docs/funcionalidades/observatorio-y-valuacion.md): con qué lo comparamos, dónde queda en su colonia, tres precios
 * de salida, ¿vender o rentar?, lo que le quedaría en mano y el anexo de homologación. Todo calculado; nada lo
 * redacta la IA.
 */
class OpinionValorReporte
{
    public const COMISION = 0.05;          // comisión de venta HDV: 5%; el IVA solo se suma cuando se requiere factura (Alejandro, 2026-12-02)

    /** Exención de ISR por casa habitación (LISR art. 93, fr. XIX, inciso a). */
    public const EXENCION_UDIS = 700000;

    public static function datos(PropertyValuation $v): array
    {
        $bm = $v->base_meta ?? [];
        $mid = (float) $v->total_value_mid;
        $low = (float) $v->total_value_low;
        $high = (float) $v->total_value_high;
        $m2 = ValuationEngine::superficiePonderada($v);
        $neg = PrecioMercado::NEGOCIACION;

        $precios = $mid > 0 ? [
            // Precio de PUBLICACIÓN con el margen de negociación típico de la zona y plazo esperado
            ['clave' => 'rapido', 'titulo' => 'Venta rápida', 'publicar' => self::redondear($mid), 'cierre' => self::redondear($mid * (1 - $neg / 2)),
                'plazo' => '30–60 días', 'texto' => 'Publicar en el valor estimado: atrae ofertas desde el primer mes; poco margen para negociar.'],
            ['clave' => 'mercado', 'titulo' => 'Precio de mercado', 'publicar' => (int) ($v->suggested_list_price ?: self::redondear($mid / (1 - $neg))), 'cierre' => self::redondear($mid),
                'plazo' => '60–120 días', 'texto' => 'Deja el margen de negociación normal de la zona y cierra cerca del valor estimado.', 'recomendado' => true],
            ['clave' => 'aspiracional', 'titulo' => 'Precio aspiracional', 'publicar' => self::redondear($high / (1 - $neg)), 'cierre' => self::redondear($high),
                'plazo' => '120+ días', 'texto' => 'Para probar el techo del rango. Si en 6–8 semanas no hay visitas serias, conviene bajar: un inmueble que se queda mucho tiempo publicado se "quema".'],
        ] : [];
        // Precio autorizado por el asesor (2026-12-17): se recomienda la opción más cercana y se publica en ese precio
        if ($precios && $v->price_override && $v->price_override_authorized) {
            $ov = (int) $v->price_override;
            $i = collect($precios)->sortBy(fn ($p) => abs($p['publicar'] - $ov))->keys()->first();
            foreach ($precios as $k => $p) {
                unset($precios[$k]['recomendado']);
            }
            $precios[$i]['publicar'] = $ov;
            $precios[$i]['recomendado'] = true;
        }

        return [
            'comparables' => self::comparables($bm),
            'resumenComps' => ($bm['metodo'] ?? null) === 'comparables' ? ['directos' => $bm['directos'] ?? null, 'homologados' => $bm['homologados'] ?? null,
                'n' => $bm['n'] ?? 0, 'cv' => $bm['cv'] ?? null, 'ambito' => $bm['ambito'] ?? null, 'calibracion' => $bm['calibracion'] ?? []] : null,
            'posicion' => self::posicion($v),
            // Plusvalía oficial (Índice SHF): solo si el inmueble está en Benito Juárez (colonia del catálogo); nunca el nacional
            'plusvalia' => $v->input_colonia_id ? \App\Support\IndiceShfDatos::paraClientes() : null,
            'precios' => $precios,
            'renta' => self::renta($v, $mid, $m2),
            'neto' => $mid > 0 ? self::neto($mid) : null,
            'm2Ponderado' => $m2,
        ];
    }

    /** Comparables usados (los que entraron al cálculo) para la tabla del cliente. */
    private static function comparables(array $bm): array
    {
        return collect($bm['homologacion'] ?? [])->where('dentro', true)->sortByDesc('peso')->take(10)->values()->all();
    }

    /** Dónde queda el inmueble (su $/m² de cierre) entre los de su colonia —o zona— de su misma antigüedad. */
    private static function posicion(PropertyValuation $v): ?array
    {
        $col = $v->input_colonia_id ? MarketColonia::find($v->input_colonia_id) : null;
        $pm2 = (float) $v->adjusted_price_m2;
        if (! $col?->market_zone_id || $pm2 <= 0) {
            return null;
        }
        $cat = $v->age_category;
        // Su mismo subtipo: casa sola contra casas solas, casa en condominio contra casas en condominio
        $pool = PrecioMercado::sinRepetidos(\App\Services\Market\Subtipo::filtrar(MarketComparable::where('market_zone_id', $col->market_zone_id)->where('operation_type', 'sale'), (string) $v->input_type)
            ->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(PrecioMercado::VIGENCIA_DIAS))
            ->where('price_m2', '>', 0)->get())
            ->filter(fn ($c) => ($c->age_category ?: PrecioMercado::categoria($c->age_years !== null ? (int) $c->age_years : null)) === $cat);
        $deCol = $pool->where('market_colonia_id', $col->id);
        [$grupo, $donde] = $deCol->count() >= 15 ? [$deCol, $col->name] : [$pool, 'zona ' . ($col->zone?->name ?? '')];
        if ($grupo->count() < 10) {
            return null;
        }
        // En términos de cierre, igual que el valor del inmueble
        $v2 = $grupo->pluck('price_m2')->map(fn ($x) => (float) $x * (1 - PrecioMercado::NEGOCIACION))->sort()->values();
        $p = fn ($q) => (int) round(MercadoEstadistica::percentil($v2, $q));
        $percentil = (int) round($v2->filter(fn ($x) => $x <= $pm2)->count() / $v2->count() * 100);

        return ['donde' => $donde, 'n' => $v2->count(), 'p10' => $p(10), 'p25' => $p(25), 'p50' => $p(50), 'p75' => $p(75), 'p90' => $p(90),
            'pm2' => (int) round($pm2), 'percentil' => $percentil,
            'frase' => match (true) {
                $percentil >= 75 => "Su precio por m² está en el 25% más alto de {$donde}",
                $percentil >= 50 => "Su precio por m² está arriba de la mitad de {$donde}",
                $percentil >= 25 => "Su precio por m² está en la mitad baja de {$donde}",
                default => "Su precio por m² está en el 25% más accesible de {$donde}",
            }];
    }

    /** ¿Vender o rentar? Renta de su zona/tipo/antigüedad por la superficie ponderada, y rendimiento bruto. */
    private static function renta(PropertyValuation $v, float $valor, float $m2): ?array
    {
        $zona = $v->input_colonia_id ? MarketColonia::whereKey($v->input_colonia_id)->value('market_zone_id') : null;
        $snap = $zona ? PrecioMercado::oficial($zona, 'rent', (string) $v->input_type, $v->age_category) : null;
        if (! $snap || $snap->price_m2_avg <= 0 || $valor <= 0) {
            return null;
        }
        $mensual = (float) $snap->price_m2_avg * $m2;

        return ['mensual' => self::redondear($mensual, 500), 'bajo' => self::redondear((float) $snap->price_m2_low * $m2, 500),
            'alto' => self::redondear((float) $snap->price_m2_high * $m2, 500),
            'rendimiento' => round($mensual * 12 / $valor * 100, 1), 'real' => $snap->es_anuncios_reales, 'n' => $snap->sample_size];
    }

    /** Lo que quedaría en mano (estimado): precio − comisión 5% (más IVA solo si se requiere factura). ISR y gastos aparte. */
    private static function neto(float $precio): array
    {
        $comision = $precio * self::COMISION;

        return ['precio' => self::redondear($precio), 'comision' => (int) round($comision), 'antes_isr' => self::redondear($precio - $comision)];
    }

    private static function redondear(float $x, int $a = 10000): int
    {
        return (int) (round($x / $a) * $a);
    }
}
