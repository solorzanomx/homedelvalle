<?php

namespace App\Support;

use App\Models\MarketColonia;
use App\Services\Market\PrecioMercado;

/**
 * Calculadora pública "¿Cuánto vale tu inmueble?" (2026-12-03, docs/funcionalidades/calculadora-valor.md).
 * Diseño de tres niveles para captar y no regalar (decisión de Alejandro):
 *  1) referencia(): GRATIS y sin datos — cómo se publican los inmuebles como el suyo en su colonia ($/m²).
 *  2) estimar(): con nombre + WhatsApp — un RANGO AMPLIO (±10%) de su inmueble, con el mismo motor de la Opinión
 *     de Valor (comparables homologados de su colonia y antigüedad).
 *  3) El valor exacto, comparables, tres precios de salida y lo que le queda en mano NUNCA van en pantalla: son la
 *     Opinión de Valor completa, que se entrega en llamada o visita.
 */
class EstimadorValor
{
    public const MARGEN = 0.10;

    public const TIPOS = ['apartment' => 'Departamento', 'house' => 'Casa'];

    /** Rango de publicación por m² de su zona/tipo/antigüedad, llevado a su colonia. null si no hay dato. */
    public static function referencia(int $coloniaId, string $tipo, int $edad): ?array
    {
        $col = MarketColonia::with('zone')->find($coloniaId);
        if (! $col?->market_zone_id) {
            return null;
        }
        $snap = PrecioMercado::oficial($col->market_zone_id, 'sale', $tipo, PrecioMercado::categoria($edad));
        if (! $snap || $snap->price_m2_avg <= 0) {
            return null;
        }
        $f = PrecioMercado::calibracion($col->market_zone_id, $tipo)['colonias'][$col->id] ?? 1.0;

        return ['colonia' => $col->name, 'bajo' => self::r((float) $snap->price_m2_low * $f, 500), 'alto' => self::r((float) $snap->price_m2_high * $f, 500),
            'edad' => ['new' => 'de 0 a 5 años', 'mid' => 'de 6 a 20 años', 'old' => 'de más de 20 años'][PrecioMercado::categoria($edad)] ?? '',
            'tipo' => mb_strtolower(self::TIPOS[$tipo] ?? 'inmueble') . 's'];
    }

    /** Rango amplio del inmueble (±10%) en términos de cierre. null si no hay datos para estimar. */
    public static function estimar(int $coloniaId, string $tipo, float $m2, int $edad, ?int $recamaras, ?int $banos, ?int $estac): ?array
    {
        $col = MarketColonia::find($coloniaId);
        if (! $col?->market_zone_id || $m2 <= 0) {
            return null;
        }
        $pm2 = null;
        $metodo = 'zona';
        $r = PrecioMercado::comparables($col->market_zone_id, $col->id, $tipo, $m2, $edad, $recamaras, $estac);
        if ($r['items']->count() >= PrecioMercado::MIN_COMPARABLES) {
            $h = PrecioMercado::homologar(['m2' => $m2, 'edad' => $edad, 'banos' => $banos, 'estac' => $estac, 'colonia_id' => $col->id],
                $r['items'], PrecioMercado::calibracion($col->market_zone_id, $tipo));
            if ($h['base'] && $h['usados'] >= PrecioMercado::MIN_COMPARABLES) {
                $pm2 = (float) $h['base'];
                $metodo = 'comparables';
            }
        }
        if (! $pm2) {
            $snap = PrecioMercado::oficial($col->market_zone_id, 'sale', $tipo, PrecioMercado::categoria($edad));
            if (! $snap || $snap->price_m2_avg <= 0) {
                return null;
            }
            $pm2 = (float) $snap->price_m2_avg * (1 - PrecioMercado::NEGOCIACION);
        }
        $valor = $pm2 * $m2;

        return ['min' => self::r($valor * (1 - self::MARGEN), 50000), 'max' => self::r($valor * (1 + self::MARGEN), 50000),
            'metodo' => $metodo, 'colonia' => $col->name];
    }

    private static function r(float $x, int $a): int
    {
        return (int) (round($x / $a) * $a);
    }
}
