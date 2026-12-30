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

    /**
     * Ventas cerradas propias (2026-12-30, docs/funcionalidades/indice-shf.md): entran hasta 3 años atrás; las de más de
     * 6 meses se llevan a hoy con el Índice SHF (Benito Juárez; si no hay dato, CDMX). Los anuncios no se ajustan.
     */
    public const PROPIOS_ANIOS = 3;

    public const PROPIOS_ACTUALIZAR_MESES = 6;

    /** ['factor' => 1.0747, 'pct' => 7.5] para una venta propia de más de 6 meses; null si no aplica o no hay índice. */
    public static function actualizacionShf($c): ?array
    {
        if (($c->source ?? null) !== 'own' || ! $c->transaction_date) {
            return null;
        }
        $fecha = \Illuminate\Support\Carbon::parse($c->transaction_date);
        if ($fecha->gt(now()->subMonths(self::PROPIOS_ACTUALIZAR_MESES))) {
            return null;
        }
        $f = \App\Support\IndiceShfDatos::hayDatos()
            ? (\App\Support\IndiceShfDatos::factor($fecha) ?? \App\Support\IndiceShfDatos::factor($fecha, null, 'e:Ciudad de México'))
            : null;

        return $f ? ['factor' => $f, 'pct' => round(($f - 1) * 100, 1)] : null;
    }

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
        // Casa en condominio (2026-12-03): primero contra casas en condominio; si no hay 6, contra casas solas y la
        // base se lleva a condominio con el factor MEDIDO (factorCondominio); sin factor medido, sin ajuste y se dice.
        if ($tipo === 'condo_house') {
            $r = self::buscarComparables($zoneId, $coloniaId, 'condo_house', $m2, $edad, $recamaras, $estac, $k);
            if ($r['items']->count() >= self::MIN_COMPARABLES) {
                return $r + ['grupo' => 'casas en condominio', 'ajuste_tipo' => null];
            }

            return self::buscarComparables($zoneId, $coloniaId, 'house', $m2, $edad, $recamaras, $estac, $k)
                + ['grupo' => 'casas solas', 'ajuste_tipo' => self::factorCondominio()];
        }

        return self::buscarComparables($zoneId, $coloniaId, $tipo, $m2, $edad, $recamaras, $estac, $k)
            + ['grupo' => $tipo === 'house' ? 'casas solas' : null, 'ajuste_tipo' => null];
    }

    /**
     * Cuánto más vale por m² una casa en condominio que una casa sola parecida (Benito Juárez completo, 120–350 m²,
     * comparando dentro de cada antigüedad para no confundir "más nueva" con "condominio"). null sin datos suficientes.
     *
     * @return array{factor: float, n: int}|null
     */
    public static function factorCondominio(): ?array
    {
        return \Illuminate\Support\Facades\Cache::remember('precio_mercado.factor_condominio', 6 * 3600, function () {
            $pool = self::sinRepetidos(MarketComparable::where('operation_type', 'sale')->where('property_type', 'house')
                ->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(self::VIGENCIA_DIAS))
                ->whereBetween('m2_construction', [120, 350])->where('price_m2', '>', 0)->get());
            $mediana = fn (Collection $v) => (float) MercadoEstadistica::percentil($v->map(fn ($x) => (float) $x)->sort()->values(), 50);
            $acum = [];
            $nCondo = 0;
            foreach ($pool->groupBy(fn ($c) => $c->age_category ?: self::categoria($c->age_years !== null ? (int) $c->age_years : null) ?: 'x') as $cat => $g) {
                $condo = $g->where('subtipo', 'condominio');
                $sola = $g->filter(fn ($c) => in_array($c->subtipo, ['casa', null], true));
                if ($cat === 'x' || $condo->count() < 3 || $sola->count() < 8) {
                    continue;
                }
                $acum[] = [$mediana($condo->pluck('price_m2')) / $mediana($sola->pluck('price_m2')), $condo->count()];
                $nCondo += $condo->count();
            }
            if ($nCondo < 8) {
                return null;
            }
            $f = array_sum(array_map(fn ($x) => $x[0] * $x[1], $acum)) / $nCondo;

            return ['factor' => round(max(0.90, min(1.40, $f)), 3), 'n' => $nCondo];
        });
    }

    private static function buscarComparables(int $zoneId, ?int $coloniaId, string $tipo, float $m2, ?int $edad, ?int $recamaras, ?int $estac, int $k): array
    {
        $vacio = ['items' => collect(), 'ambito' => 'zona', 'ref' => ['edad' => null, 'm2' => null, 'estac' => null]];
        if ($m2 <= 0) {
            return $vacio;
        }
        $colZona = MarketColonia::where('market_zone_id', $zoneId)->pluck('id')->all();
        // house = casa sola (sin condominio ni uso comercial); condo_house = casas en condominio
        $base = Subtipo::filtrar(MarketComparable::where('operation_type', 'sale'), $tipo)
            ->where(fn ($q) => $q->where('market_zone_id', $zoneId)->orWhereIn('market_colonia_id', $colZona))
            ->where(fn ($q) => $q
                // Anuncios comprobados del Observatorio v3 vistos hace poco (los de Perplexity sin verificar ya no)
                ->where(fn ($w) => $w->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(self::VIGENCIA_DIAS)))
                // Ventas cerradas propias de los últimos 3 años (las de más de 6 meses se actualizan con el Índice SHF)
                ->orWhere(fn ($w) => $w->where('source', 'own')->where('transaction_date', '>=', now()->subYears(self::PROPIOS_ANIOS)->toDateString())));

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
            // Otro portal: mismos m², recámaras y precio. Mismo portal (2026-12-17, OV-00033: el mismo depa publicado dos veces por
            // distintos agentes pesaba doble): además misma colonia y misma antigüedad, para no unir dos deptos distintos
            $dup = $c->source !== 'own' && $limpios->first(fn ($b) => $b->source !== 'own'
                && abs((float) $b->m2_construction - (float) $c->m2_construction) <= 1.5
                && ($b->bedrooms === $c->bedrooms || ! $b->bedrooms || ! $c->bedrooms)
                && abs((float) $b->list_price - (float) $c->list_price) <= 0.015 * max(1, (float) $b->list_price)
                && ($b->portal !== $c->portal || ($b->market_colonia_id === $c->market_colonia_id && (int) $b->age_years === (int) $c->age_years)));
            if (! $dup) {
                $limpios->push($c);
            }
        }

        return $limpios;
    }

    // ── Homologación profesional (Fase 1, 2026-12-02) ────────────────────────────────────────────────────────────
    // Enfoque comparativo de mercado como lo piden las reglas de la SHF: cada comparable se HOMOLOGA contra el
    // inmueble con factores (negociación, ubicación, superficie, edad, cajones, baños) y se reportan máximo, mínimo
    // y promedio directos y homologados; mínimo 6 comparables. Los factores se MIDEN con los anuncios del
    // Observatorio de su zona (curva de antigüedad, exponente de superficie, peso de cada colonia); si no hay datos
    // suficientes, se usa Ross-Heidecke (vida útil 70 años) y valores conservadores.

    public const MIN_COMPARABLES = 6;          // SHF: al menos seis comparables

    public const FRE_MIN = 0.80;               // factor resultante fuera de rango = comparable demasiado distinto

    public const FRE_MAX = 1.20;

    public const VIDA_UTIL = 70;               // años, práctica en México para vivienda de concreto

    public const NEGOCIACION = 0.06;           // oferta → cierre (se medirá por zona con el historial del Observatorio)

    public const VALOR_CAJON = 0.06;           // por cajón de diferencia (se calibrará con datos)

    public const VALOR_BANO = 0.03;            // por baño completo de diferencia

    /** Tramos de la curva de antigüedad medida: [desde, hasta, edad representativa]. */
    private const TRAMOS_EDAD = [[0, 5, 3], [6, 10, 8], [11, 20, 15], [21, 30, 25], [31, 45, 38], [46, 120, 55]];

    /**
     * Lo que el mercado de la zona dice de sí mismo (cache 6 h): curva de antigüedad, exponente de superficie y
     * factor de cada colonia contra la zona. Todo con anuncios comprobados vigentes, sin repetidos.
     */
    public static function calibracion(int $zoneId, string $tipo): array
    {
        $tipo = $tipo === 'condo_house' ? 'house' : $tipo;

        return \Illuminate\Support\Facades\Cache::remember("precio_mercado.calibracion.{$zoneId}.{$tipo}", 6 * 3600, function () use ($zoneId, $tipo) {
            $pool = self::sinRepetidos(Subtipo::filtrar(MarketComparable::where('market_zone_id', $zoneId)->where('operation_type', 'sale'), $tipo)
                ->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(self::VIGENCIA_DIAS))
                ->where('price_m2', '>', 0)->where('m2_construction', '>', 0)
                ->get(['id', 'portal', 'market_colonia_id', 'm2_construction', 'bedrooms', 'list_price', 'price_m2', 'age_years', 'age_category', 'source']));
            $mediana = fn (Collection $v) => $v->count() ? (float) MercadoEstadistica::percentil($v->map(fn ($x) => (float) $x)->sort()->values(), 50) : null;

            // Curva de antigüedad: mediana del $/m² por tramo (≥ 8 anuncios por tramo), sin subir con la edad
            $curva = [];
            foreach (self::TRAMOS_EDAD as [$de, $a, $rep]) {
                $tramo = $pool->filter(fn ($c) => $c->age_years !== null && $c->age_years >= $de && $c->age_years <= $a);
                if ($tramo->count() >= 8) {
                    $curva[] = [$rep, $mediana($tramo->pluck('price_m2')), $tramo->count()];
                }
            }
            for ($i = 1; $i < count($curva); $i++) {
                $curva[$i][1] = min($curva[$i][1], $curva[$i - 1][1]);
            }

            // Exponente de superficie: pendiente de ln($/m²) contra ln(m²) dentro de cada antigüedad (mín. 30 anuncios)
            $pend = [];
            foreach (['new', 'mid', 'old'] as $cat) {
                $g = $pool->filter(fn ($c) => ($c->age_category ?: self::categoria($c->age_years !== null ? (int) $c->age_years : null)) === $cat);
                if ($g->count() < 30) {
                    continue;
                }
                $x = $g->map(fn ($c) => log((float) $c->m2_construction))->values();
                $y = $g->map(fn ($c) => log((float) $c->price_m2))->values();
                $mx = $x->avg();
                $my = $y->avg();
                $num = $den = 0.0;
                foreach ($x as $i => $xi) {
                    $num += ($xi - $mx) * ($y[$i] - $my);
                    $den += ($xi - $mx) ** 2;
                }
                if ($den > 0) {
                    $pend[] = [$num / $den, $g->count()];
                }
            }
            $b = $pend ? array_sum(array_map(fn ($p) => $p[0] * $p[1], $pend)) / array_sum(array_column($pend, 1)) : -0.08;
            $b = max(-0.15, min(0.0, $b));   // acotado: un exponente más fuerte suele ser composición del mercado, no tamaño

            // Ubicación: cada colonia contra la zona DENTRO de cada antigüedad (si no, una colonia con mucha obra nueva
            // parece "más cara" solo por su mezcla), promedio ponderado; ≥ 8 anuncios por colonia y antigüedad; ±20%
            $catDe = fn ($c) => $c->age_category ?: self::categoria($c->age_years !== null ? (int) $c->age_years : null);
            $acum = [];
            foreach (['new', 'mid', 'old'] as $cat) {
                $g = $pool->filter(fn ($c) => $catDe($c) === $cat);
                $medCat = $mediana($g->pluck('price_m2'));
                if (! $medCat || $g->count() < 20) {
                    continue;
                }
                foreach ($g->groupBy('market_colonia_id') as $cid => $gc) {
                    if ($gc->count() >= 8) {
                        $acum[$cid][] = [$mediana($gc->pluck('price_m2')) / $medCat, $gc->count()];
                    }
                }
            }
            $colonias = [];
            foreach ($acum as $cid => $r) {
                $colonias[$cid] = round(max(0.80, min(1.20, array_sum(array_map(fn ($x) => $x[0] * $x[1], $r)) / array_sum(array_column($r, 1)))), 4);
            }

            return ['curva' => $curva, 'b' => round($b, 4), 'b_medido' => (bool) $pend, 'colonias' => $colonias, 'n' => $pool->count()];
        });
    }

    /** Valor relativo por antigüedad: la curva medida de la zona; si no hay, Ross-Heidecke (vida útil 70 años). */
    public static function valorPorEdad(float $edad, array $curva): float
    {
        if (count($curva) >= 3) {
            if ($edad <= $curva[0][0]) {
                return $curva[0][1];
            }
            for ($i = 1; $i < count($curva); $i++) {
                if ($edad <= $curva[$i][0]) {
                    [$x0, $y0] = $curva[$i - 1];
                    [$x1, $y1] = $curva[$i];

                    return $y0 + ($y1 - $y0) * ($edad - $x0) / max(1, $x1 - $x0);
                }
            }

            return end($curva)[1];
        }
        // Ross: D = ½(e/V + e²/V²) sobre la parte de construcción; el terreno (indiviso) no se deprecia.
        // Catastro BJ: 0.22–0.29 m² de terreno por m² construido → el suelo pesa ~10% (obra nueva) a ~22% (viejo).
        $e = min($edad, self::VIDA_UTIL);
        $d = 0.5 * ($e / self::VIDA_UTIL + ($e / self::VIDA_UTIL) ** 2);
        $suelo = $edad <= 5 ? 0.10 : ($edad <= 20 ? 0.15 : 0.22);

        return $suelo + (1 - $suelo) * (1 - $d);
    }

    /**
     * Homologa cada comparable contra el inmueble.
     *
     * @param  array{m2: float, edad: ?int, banos: ?int, estac: ?int, colonia_id: ?int}  $s
     * @return array{base: ?float, filas: array, directos: array, homologados: array, cv: ?float, usados: int, fuera: int, calibracion: array}
     */
    public static function homologar(array $s, Collection $items, array $cal): array
    {
        $filas = [];
        foreach ($items as $c) {
            $propio = $c->source === 'own';
            $m2c = (float) $c->m2_construction;
            $pm2 = $propio && $c->sale_price && $m2c ? (float) $c->sale_price / $m2c : (float) $c->price_m2;
            // Venta propia de hace más de 6 meses: su precio llevado a hoy con el Índice SHF (se dice en el anexo)
            $shf = $propio ? self::actualizacionShf($c) : null;
            if ($shf) {
                $pm2 *= $shf['factor'];
            }
            $f = [];
            $f['negociacion'] = $propio ? 1.0 : 1 - self::NEGOCIACION;
            $cs = $cal['colonias'][$s['colonia_id'] ?? 0] ?? null;
            $cc = $cal['colonias'][$c->market_colonia_id] ?? null;
            $f['ubicacion'] = ($cs && $cc) ? $cs / $cc : 1.0;
            $f['superficie'] = $m2c > 0 ? ($s['m2'] / $m2c) ** $cal['b'] : 1.0;
            $edadC = $c->age_years !== null ? (float) $c->age_years : (isset(self::EDAD_MEDIA[$c->age_category]) ? (float) self::EDAD_MEDIA[$c->age_category] : null);
            $f['edad'] = ($s['edad'] !== null && $edadC !== null)
                ? self::valorPorEdad((float) $s['edad'], $cal['curva']) / max(1e-6, self::valorPorEdad($edadC, $cal['curva']))
                : 1.0;
            $f['cajones'] = ($s['estac'] !== null && $c->parking !== null) ? (1 + self::VALOR_CAJON) ** max(-2, min(2, $s['estac'] - $c->parking)) : 1.0;
            $f['banos'] = ($s['banos'] !== null && $c->bathrooms !== null) ? (1 + self::VALOR_BANO) ** max(-2, min(2, $s['banos'] - $c->bathrooms)) : 1.0;
            $fre = array_product($f);
            $filas[] = [
                'id' => $c->id, 'colonia' => $c->colonia_raw ?: null, 'colonia_id' => $c->market_colonia_id, 'm2' => $m2c, 'edad' => $c->age_years,
                'recamaras' => $c->bedrooms, 'banos' => $c->bathrooms, 'estac' => $c->parking, 'precio' => (float) ($propio ? $c->sale_price : $c->list_price),
                'pm2' => round($pm2), 'factores' => array_map(fn ($v) => round($v, 4), $f), 'fre' => round($fre, 4), 'pm2_homologado' => round($pm2 * $fre),
                'peso' => round(1 / (1 + (float) ($c->distancia ?? 0)), 4), 'propio' => $propio, 'url' => $c->source_url, 'portal' => $c->portal,
                'dentro' => $fre >= self::FRE_MIN && $fre <= self::FRE_MAX,
                'actualizado_shf' => $shf['pct'] ?? null,
            ];
        }
        // Comparables con factor resultante fuera de 0.80–1.20 son demasiado distintos: se descartan si quedan ≥ 6
        $dentro = array_values(array_filter($filas, fn ($r) => $r['dentro']));
        $usar = count($dentro) >= self::MIN_COMPARABLES ? $dentro : $filas;
        $sumW = array_sum(array_column($usar, 'peso'));
        $base = $sumW > 0 ? array_sum(array_map(fn ($r) => $r['pm2_homologado'] * $r['peso'], $usar)) / $sumW : null;
        $stats = function (array $v) {
            if (! $v) {
                return ['min' => null, 'max' => null, 'promedio' => null];
            }

            return ['min' => min($v), 'max' => max($v), 'promedio' => round(array_sum($v) / count($v))];
        };
        $h = array_column($usar, 'pm2_homologado');
        $cv = count($h) > 1 && array_sum($h) > 0
            ? sqrt(array_sum(array_map(fn ($x) => ($x - array_sum($h) / count($h)) ** 2, $h)) / (count($h) - 1)) / (array_sum($h) / count($h))
            : null;

        return [
            'base' => $base ? round($base, 2) : null, 'filas' => $filas,
            'directos' => $stats(array_column($usar, 'pm2')), 'homologados' => $stats($h),
            'cv' => $cv !== null ? round($cv, 4) : null, 'usados' => count($usar), 'fuera' => count($filas) - count($dentro),
            'calibracion' => ['b' => $cal['b'], 'b_medido' => $cal['b_medido'], 'curva_medida' => count($cal['curva']) >= 3, 'n' => $cal['n']],
        ];
    }
}
