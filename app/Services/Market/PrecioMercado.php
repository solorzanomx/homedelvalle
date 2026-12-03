<?php

namespace App\Services\Market;

use App\Models\MarketColonia;
use App\Models\MarketComparable;
use App\Models\MarketZoneSnapshot;
use Illuminate\Support\Collection;

/**
 * LA fuente de precios de mercado para todo el CRM (Valuación v3, 2026-12-02, docs/funcionalidades/observatorio-y-valuacion.md).
 * Opinión de Valor, Valor Rápido, Valuación Constructor, ficha técnica, Estrategia y Presentación leen de aquí, así
 * nunca contradicen lo que el cliente ve en /precios:
 *  - oficial(): el dato PUBLICADO (oficialesDeZona) de su zona, tipo y antigüedad; si falta, la antigüedad más
 *    cercana del MISMO tipo (nunca otro tipo de inmueble).
 *  - comparables(): anuncios comprobados del Observatorio v3 (vigentes, sin repetidos entre portales) + ventas
 *    cerradas propias; primero de su colonia; los más parecidos (m², antigüedad, recámaras, cajones).
 */
class PrecioMercado
{
    /** Años representativos de cada categoría (para ajustar por diferencia cuando la base es la zona). */
    public const EDAD_MEDIA = ['new' => 3, 'mid' => 13, 'old' => 35];

    public const VIGENCIA_DIAS = 90;

    public const K = 15;

    public const MIN_COLONIA = 8;

    /** Categoría de antigüedad del Observatorio: 0–5 nuevo, 6–20 seminuevo, más de 20 antiguo. */
    public static function categoria(?int $anios): ?string
    {
        return $anios === null ? null : MercadoEstadistica::categoriaEdad($anios, '');
    }

    public static function oficial(int $zoneId, string $op, string $tipo, ?string $edad): ?MarketZoneSnapshot
    {
        $tipo = $tipo === 'condo_house' ? 'house' : $tipo;
        $celdas = MarketZoneSnapshot::oficialesDeZona($zoneId)[$op][$tipo] ?? [];
        if ($edad && isset($celdas[$edad])) {
            return $celdas[$edad];
        }
        $orden = ['new' => ['mid', 'old'], 'mid' => ['old', 'new'], 'old' => ['mid', 'new'], 'all' => []][$edad ?? 'mid'] ?? ['mid', 'old', 'new'];
        foreach (array_merge($orden, ['all']) as $e) {
            if (isset($celdas[$e])) {
                return $celdas[$e];
            }
        }

        return null;
    }

    /**
     * @return array{items: Collection, ambito: string, ref: array{edad: ?float, m2: ?float, estac: ?float}}
     *  ambito: 'colonia' | 'zona' (misma antigüedad) | '…, todas las antigüedades'
     */
    public static function comparables(int $zoneId, ?int $coloniaId, string $tipo, float $m2, ?int $edad, ?int $recamaras, ?int $estac, int $k = self::K): array
    {
        $tipo = $tipo === 'condo_house' ? 'house' : $tipo;
        $vacio = ['items' => collect(), 'ambito' => 'zona', 'ref' => ['edad' => null, 'm2' => null, 'estac' => null]];
        if ($m2 <= 0) {
            return $vacio;
        }
        $colZona = MarketColonia::where('market_zone_id', $zoneId)->pluck('id')->all();
        $base = MarketComparable::where('operation_type', 'sale')->where('property_type', $tipo)
            ->where(fn ($q) => $q->where('market_zone_id', $zoneId)->orWhereIn('market_colonia_id', $colZona))
            ->where(fn ($q) => $q
                // Anuncios comprobados del Observatorio v3 vistos hace poco (los de Perplexity sin verificar ya no)
                ->where(fn ($w) => $w->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(self::VIGENCIA_DIAS)))
                // Ventas cerradas propias de los últimos 2 años
                ->orWhere(fn ($w) => $w->where('source', 'own')->where('transaction_date', '>=', now()->subYears(2)->toDateString())));

        $rango = fn (float $f) => (clone $base)->whereBetween('m2_construction', [$m2 * (1 - $f), $m2 * (1 + $f)])->get();
        $pool = $rango(0.25);
        if ($pool->count() < self::MIN_COLONIA) {
            $pool = $rango(0.35);
        }
        $pool = self::sinRepetidos($pool);

        // La antigüedad es lo que más mueve el precio: primero SU misma antigüedad (de su colonia si hay suficientes,
        // si no de la zona); solo si no alcanza, todas las antigüedades (y entonces la edad pesa más en la distancia).
        $cat = self::categoria($edad);
        $catDe = fn ($c) => $c->age_category ?: self::categoria($c->age_years !== null ? (int) $c->age_years : null);
        $mismaEdad = $cat ? $pool->filter(fn ($c) => $catDe($c) === $cat) : collect();
        if ($cat && $mismaEdad->count() < self::MIN_COLONIA) {
            // Antes de mezclar antigüedades, abrir el tamaño (±50%): la diferencia de m² la corrige el ajuste por superficie
            $mismaEdad = self::sinRepetidos($rango(0.5))->filter(fn ($c) => $catDe($c) === $cat)->values();
        }
        $deColonia = fn (Collection $c) => $coloniaId ? $c->where('market_colonia_id', $coloniaId) : collect();
        [$candidatos, $ambito] = match (true) {
            $deColonia($mismaEdad)->count() >= self::MIN_COLONIA => [$deColonia($mismaEdad), 'colonia'],
            $mismaEdad->count() >= self::MIN_COLONIA => [$mismaEdad, 'zona'],
            $deColonia($pool)->count() >= self::MIN_COLONIA => [$deColonia($pool), 'colonia, todas las antigüedades'],
            default => [$pool, 'zona, todas las antigüedades'],
        };

        // Distancia: tamaño, antigüedad, recámaras, cajones; otra colonia pesa un poco; venta propia se prefiere
        $items = $candidatos->map(function ($c) use ($m2, $edad, $recamaras, $estac, $coloniaId) {
            $d = abs(log(max(1, (float) $c->m2_construction) / $m2)) * 3;
            $d += ($edad !== null && $c->age_years !== null) ? abs($edad - $c->age_years) / 10 : ($edad !== null ? 0.8 : 0);
            $d += ($recamaras !== null && $c->bedrooms !== null) ? abs($recamaras - $c->bedrooms) * 0.2 : 0.1;
            $d += ($estac !== null && $c->parking !== null) ? abs($estac - $c->parking) * 0.2 : 0.1;
            $d += ($coloniaId && $c->market_colonia_id != $coloniaId) ? 0.25 : 0;
            $d -= $c->source === 'own' ? 0.3 : 0;
            $c->setAttribute('distancia', round($d, 3));

            return $c;
        })->sortBy('distancia')->take($k)->values();

        $mediana = fn (Collection $v) => $v->isEmpty() ? null : (float) MercadoEstadistica::percentil($v->sort()->values(), 50);

        return [
            'items' => $items,
            'ambito' => $ambito,
            'ref' => [
                'edad' => $mediana($items->pluck('age_years')->filter(fn ($x) => $x !== null)->map(fn ($x) => (float) $x)),
                'm2' => $mediana($items->pluck('m2_construction')->filter()->map(fn ($x) => (float) $x)),
                'estac' => $mediana($items->pluck('parking')->filter(fn ($x) => $x !== null)->map(fn ($x) => (float) $x)),
            ],
        ];
    }

    /** La misma propiedad en varios portales cuenta una vez (m² ±1.5, recámaras, precio ±1.5%). */
    public static function sinRepetidos(Collection $lista): Collection
    {
        $limpios = collect();
        foreach ($lista->sortByDesc(fn ($c) => $c->source === 'own') as $c) {
            $dup = $c->source !== 'own' && $limpios->first(fn ($b) => $b->source !== 'own' && $b->portal !== $c->portal
                && abs((float) $b->m2_construction - (float) $c->m2_construction) <= 1.5
                && ($b->bedrooms === $c->bedrooms || ! $b->bedrooms || ! $c->bedrooms)
                && abs((float) $b->list_price - (float) $c->list_price) <= 0.015 * max(1, (float) $b->list_price));
            if (! $dup) {
                $limpios->push($c);
            }
        }

        return $limpios;
    }
}
