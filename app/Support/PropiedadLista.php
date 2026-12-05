<?php

namespace App\Support;

use App\Models\Property;
use App\Services\Market\PrecioMercado;
use Illuminate\Support\Collection;

/**
 * Lo útil de cada tarjeta de la lista de Propiedades (2026-12-03, docs/funcionalidades/propiedades-captura.md):
 * días publicada, su precio contra el rango del Observatorio y lo que le falta para anunciarse/valuarse bien.
 * En lote (una página de la lista), sin consultas por tarjeta salvo el dato de mercado (cacheado por zona).
 */
class PropiedadLista
{
    private const TIPO_MERCADO = ['Apartment' => 'apartment', 'House' => 'house', 'CondoHouse' => 'house', 'Office' => 'office', 'Land' => 'land'];

    /** @return array<int, array{dias: ?int, mercado: ?array, falta: string[]}> */
    public static function para(Collection $properties): array
    {
        $out = [];
        foreach ($properties as $p) {
            $out[$p->id] = ['dias' => self::dias($p), 'mercado' => self::mercado($p), 'falta' => self::falta($p)];
        }

        return $out;
    }

    public static function dias(Property $p): ?int
    {
        return $p->status === 'available' && $p->available_since ? (int) $p->available_since->diffInDays(now()) : null;
    }

    /** Su precio por m² contra la mitad central (p25–p75) publicada de su zona, tipo y antigüedad. */
    public static function mercado(Property $p): ?array
    {
        $tipo = self::TIPO_MERCADO[$p->property_type] ?? null;
        $zona = $p->marketColonia?->market_zone_id;
        $m2 = (float) ($tipo === 'land' ? ($p->lot_area ?: $p->area) : ($p->construction_area ?: $p->area));
        $renta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $precio = (float) ($renta ? ($p->monthly_rent_price ?: $p->price) : $p->price);
        if (! $tipo || ! $zona || $m2 <= 0 || $precio <= 0 || ($p->currency ?? 'MXN') !== 'MXN') {
            return null;
        }
        $edad = $p->year_built ? PrecioMercado::categoria(max(0, (int) now()->year - (int) $p->year_built)) : null;
        $snap = PrecioMercado::oficial($zona, $renta ? 'rent' : 'sale', $tipo, $tipo === 'land' ? 'all' : $edad);
        if (! $snap || ! $snap->price_m2_low || ! $snap->price_m2_high) {
            return null;
        }
        $pm2 = $precio / $m2;
        [$texto, $color] = match (true) {
            $pm2 > $snap->price_m2_high * 1.10 => ['Arriba del mercado', '#dc2626'],
            $pm2 > $snap->price_m2_high => ['En el rango alto', '#d97706'],
            $pm2 < $snap->price_m2_low * 0.90 => ['Abajo del mercado', '#2563eb'],
            default => ['En rango de mercado', '#16a34a'],
        };

        return ['texto' => $texto, 'color' => $color, 'pm2' => (int) round($pm2),
            'rango' => '$' . number_format($snap->price_m2_low) . '–$' . number_format($snap->price_m2_high) . '/m²'];
    }

    /** Lo que le falta para anunciarse y valuarse sin volver a capturar. */
    public static function falta(Property $p): array
    {
        $f = [];
        $fotos = $p->relationLoaded('photos') ? $p->photos->count() : $p->photos()->count();
        if ($fotos < PropiedadResumen::FOTOS_MINIMAS) {
            $f[] = $fotos ? "{$fotos} fotos" : 'fotos';
        }
        if (! $p->market_colonia_id) {
            $f[] = 'colonia';
        }
        if (! (float) ($p->construction_area ?: $p->area) && $p->property_type !== 'Land') {
            $f[] = 'm²';
        }
        if (! $p->client_id) {
            $f[] = 'propietario';
        }
        if (! $p->year_built && $p->property_type !== 'Land') {
            $f[] = 'año';
        }
        if (! $p->condition && $p->property_type !== 'Land') {
            $f[] = 'conservación';
        }
        if (mb_strlen(trim(strip_tags((string) $p->description))) < 80) {
            $f[] = 'descripción';
        }
        // Publicada sin gancho: la respuesta a quien pide informes sale sin razón para venir (2026-12-04)
        if (in_array($p->status, ['available', 'reserved'], true) && ! $p->ganchosVigentes()) {
            $f[] = 'gancho';
        }

        return $f;
    }
}
