<?php

namespace App\Services\Market;

use App\Models\MarketColonia;
use App\Models\MarketComparable;
use App\Models\MarketUpdateRun;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Observatorio v2 (2026-11-29) — docs/funcionalidades/observatorio-y-valuacion.md
 *
 * Antes: Perplexity traía ~15–20 anuncios por zona, la IA "calculaba" low/avg/high a ojo y los anuncios se tiraban.
 * Muchas categorías salían de UN anuncio (min = avg = max) y nada se acumulaba.
 * Ahora: cada anuncio se guarda (market_comparables) y las estadísticas se calculan aquí, en PHP, sobre los
 * últimos 90 días: precio/m², sin valores atípicos (IQR), mediana y cuartiles, y solo si hay suficientes anuncios.
 */
class MercadoEstadistica
{
    public const VENTANA_DIAS = 90;
    public const MIN_ANUNCIOS = 3;           // menos que esto: no se publica la categoría (se conserva la anterior)

    /** Rango de cordura del precio por m² (MXN). Venta: total/m²; renta: mensual/m². */
    public const CORDURA = ['sale' => [12000, 250000], 'rent' => [60, 1500]];

    public function __construct(private PerplexityMarketService $perplexity) {}

    /** Busca anuncios de una zona (todas sus categorías) y recalcula sus estadísticas. Registra el intento. */
    public function actualizarZona(MarketZone $zone, string $op, ?MarketUpdateRun $run = null): array
    {
        $tipos = $op === 'rent' ? ['apartment', 'house', 'office'] : ['apartment', 'house'];
        $run ??= MarketUpdateRun::create(['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_types' => $tipos, 'status' => 'pending', 'dispatched_at' => now()]);
        $run->update(['status' => 'running']);
        $resumen = [];
        try {
            foreach ($tipos as $tipo) {
                $raw = $this->perplexity->zoneListingsRaw($zone, $tipo, $op);
                $nuevos = $this->ingestar($zone, $op, $tipo, $raw);
                $cats = $this->calcular($zone, $op, $tipo);
                $resumen[$tipo] = ['nuevos' => $nuevos, 'categorias' => $cats, 'detalle' => $this->ultimoDescarte];
            }
            $run->update(['status' => 'done', 'completed_at' => now(), 'error_msg' => null]);
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed', 'completed_at' => now(), 'error_msg' => Str::limit($e->getMessage(), 500)]);
            Log::error('Observatorio: falló la actualización', ['zona' => $zone->name, 'op' => $op, 'error' => $e->getMessage()]);
            throw $e;
        }

        return $resumen;
    }

    /**
     * Ventas cerradas propias (Vender → Vendidas) como comparables 'own': precio REAL de cierre, el dato más
     * confiable que hay. Idempotente (clave source_url = "operacion:{id}"). Requiere colonia del Observatorio y m².
     */
    public function sincronizarCierresPropios(): int
    {
        $tipos = ['Apartment' => 'apartment', 'House' => 'house', 'CondoHouse' => 'house', 'Land' => 'land', 'Office' => 'office'];
        $n = 0;
        \App\Models\Operation::with('property')->where('type', 'venta')->where('status', 'completed')->where('amount', '>', 0)->get()
            ->each(function ($op) use ($tipos, &$n) {
                $p = $op->property;
                $m2 = (float) ($p?->construction_area ?: $p?->area);
                $tipo = $tipos[$p?->property_type] ?? null;
                if (! $p?->market_colonia_id || $m2 <= 0 || ! $tipo) {
                    return;
                }
                $c = MarketComparable::firstOrCreate(['source' => 'own', 'source_url' => 'operacion:' . $op->id], [
                    'market_colonia_id' => $p->market_colonia_id,
                    'market_zone_id' => MarketColonia::whereKey($p->market_colonia_id)->value('market_zone_id'),
                    'operation_type' => 'sale', 'property_type' => $tipo,
                    'subtipo' => $p->property_type === 'CondoHouse' ? 'condominio' : null,
                    'm2_total' => $p->lot_area ?: null, 'm2_construction' => $m2,
                    'bedrooms' => $p->bedrooms, 'bathrooms' => $p->bathrooms, 'parking' => $p->parking,
                    'age_years' => $p->year_built ? max(0, now()->year - (int) $p->year_built) : null,
                    'age_category' => $p->year_built ? self::categoriaEdad(max(0, now()->year - (int) $p->year_built), '') : null,
                    'list_price' => $p->price ?: null, 'sale_price' => $op->amount,
                    'price_m2' => round((float) $op->amount / $m2, 2),
                    'transaction_date' => ($op->completed_at ?? $op->closed_at ?? $op->updated_at)?->toDateString(),
                    'address_hint' => 'Venta cerrada Home del Valle', 'is_verified' => true,
                ]);
                $n += $c->wasRecentlyCreated ? 1 : 0;
            });

        return $n;
    }

    /** Descartes de la última ingesta, por motivo (2026-12-02: antes solo se registraba el tamaño de la respuesta). */
    public array $ultimoDescarte = [];

    /**
     * Revisa los anuncios del JSON SIN guardar: [válidos (ya normalizados), descartes por motivo].
     * La usa ingestar() y la prueba lado a lado de fuentes (market:comparar-fuentes).
     *
     * @param  string[]|null  $urlsReales  si se da, solo valen anuncios cuya liga venga de la búsqueda real (anti-invento)
     * @return array{0: array<int, array>, 1: array<string, int>}
     */
    public static function evaluar(MarketZone $zone, string $op, string $raw, ?array $urlsReales = null): array
    {
        $lista = self::parsearAnuncios($raw);
        $zone->loadMissing('colonias');
        [$min, $max] = self::CORDURA[$op] ?? self::CORDURA['sale'];
        $validos = [];
        $desc = ['total' => count($lista), 'sin_precio_o_m2' => 0, 'precio_absurdo' => 0, 'colonia_fuera_de_zona' => 0, 'liga_no_verificada' => 0, 'repetido_en_respuesta' => 0];
        $vistos = [];
        $reales = $urlsReales !== null ? array_map(fn ($u) => rtrim(strtok($u, '?#'), '/'), $urlsReales) : null;

        foreach ($lista as $a) {
            $precio = (float) ($a['precio'] ?? $a['precio_renta'] ?? $a['price'] ?? 0);
            $m2 = (float) ($a['m2'] ?? $a['m2_construccion'] ?? 0);
            if ($precio <= 0 || $m2 < 15 || $m2 > 3000) {
                $desc['sin_precio_o_m2']++;
                continue;
            }
            $pm2 = $precio / $m2;
            if ($pm2 < $min || $pm2 > $max) {
                $desc['precio_absurdo']++;   // unidades equivocadas o anuncio absurdo
                continue;
            }
            $coloniaTxt = trim((string) ($a['colonia'] ?? ''));
            $coloniaId = self::coloniaDe($zone, $coloniaTxt);
            // Colonia que no es de la zona = casi siempre otra zona o alcaldía. Antes se intentaba guardar con
            // colonia vacía y la columna NOT NULL tumbaba TODA la corrida (11 de 40 corridas, nov-dic 2026).
            if (! $coloniaId) {
                $desc['colonia_fuera_de_zona']++;
                continue;
            }
            $url = isset($a['url']) && preg_match('#^https?://#i', (string) $a['url']) ? Str::limit((string) $a['url'], 250, '') : null;
            if ($reales !== null && (! $url || ! in_array(rtrim(strtok($url, '?#'), '/'), $reales, true))) {
                $desc['liga_no_verificada']++;
                continue;
            }
            $clave = $url ?: ($precio . '|' . $m2);
            if (isset($vistos[$clave])) {
                $desc['repetido_en_respuesta']++;
                continue;
            }
            $vistos[$clave] = true;
            $edad = isset($a['antiguedad']) && is_numeric($a['antiguedad']) ? (int) $a['antiguedad'] : null;
            $validos[] = ['precio' => $precio, 'm2' => $m2, 'pm2' => $pm2, 'colonia_id' => $coloniaId, 'colonia_raw' => $coloniaTxt,
                'url' => $url, 'edad' => $edad, 'categoria' => self::categoriaEdad($edad, (string) ($a['condicion'] ?? '')),
                'recamaras' => is_numeric($a['recamaras'] ?? null) ? (int) $a['recamaras'] : null,
                'piso' => is_numeric($a['piso'] ?? null) ? (int) $a['piso'] : null, 'fuente' => (string) ($a['fuente'] ?? '')];
        }

        return [$validos, $desc];
    }

    /** Guarda los anuncios del JSON que trae la búsqueda. Devuelve cuántos nuevos (sin duplicados ni absurdos). */
    public function ingestar(MarketZone $zone, string $op, string $tipo, string $raw, ?array $urlsReales = null): int
    {
        [$validos, $desc] = self::evaluar($zone, $op, $raw, $urlsReales);
        $desc['duplicado_ya_guardado'] = 0;
        $desc['error_al_guardar'] = 0;
        $periodo = now()->startOfMonth()->toDateString();
        $n = 0;

        foreach ($validos as $a) {
            // Duplicado: misma liga, o mismo precio y m² en la misma zona en la ventana
            $dup = MarketComparable::where('market_zone_id', $zone->id)->where('operation_type', $op)->where('property_type', $tipo)
                ->where('period', '>=', now()->subDays(self::VENTANA_DIAS + 30)->toDateString())
                ->where(fn ($q) => $a['url'] ? $q->where('source_url', $a['url'])->orWhere(fn ($w) => $w->where('list_price', $a['precio'])->where('m2_construction', $a['m2']))
                    : $q->where('list_price', $a['precio'])->where('m2_construction', $a['m2']))
                ->exists();
            if ($dup) {
                $desc['duplicado_ya_guardado']++;
                continue;
            }
            try {   // un anuncio malo ya no tumba la corrida de toda la zona
                MarketComparable::create([
                    'market_zone_id' => $zone->id,
                    'market_colonia_id' => $a['colonia_id'],
                    'colonia_raw' => Str::limit($a['colonia_raw'], 120, ''),
                    'operation_type' => $op,
                    'property_type' => $tipo,
                    'm2_construction' => $a['m2'],
                    'bedrooms' => $a['recamaras'],
                    'floor' => $a['piso'],
                    'age_years' => $a['edad'],
                    'age_category' => $a['categoria'],
                    'list_price' => $a['precio'],
                    'price_m2' => round($a['pm2'], 2),
                    'period' => $periodo,
                    'source' => 'portal',   // enum: el nombre del portal va en address_hint
                    'address_hint' => Str::limit($a['fuente'], 120, ''),
                    'source_url' => $a['url'],
                    'is_verified' => false,
                ]);
                $n++;
            } catch (\Throwable $e) {
                $desc['error_al_guardar']++;
                Log::warning('Observatorio: anuncio no guardado', ['zona' => $zone->name, 'error' => Str::limit($e->getMessage(), 200)]);
            }
        }
        $desc['guardados'] = $n;
        $this->ultimoDescarte = $desc;
        Log::info('Observatorio: anuncios', ['zona' => $zone->name, 'op' => $op, 'tipo' => $tipo] + $desc);

        return $n;
    }

    /**
     * Recalcula los snapshots de la zona (mes actual) desde los anuncios de los últimos 90 días.
     * @return array<string,int> categoría => anuncios usados (solo las publicadas)
     */
    public function calcular(MarketZone $zone, string $op, string $tipo): array
    {
        $pool = MarketComparable::where('market_zone_id', $zone->id)->where('operation_type', $op)->where('property_type', $tipo)
            ->where('period', '>=', now()->subDays(self::VENTANA_DIAS)->startOfMonth()->toDateString())
            ->where('source', 'portal')
            ->get(['price_m2', 'age_category']);
        $periodo = now()->startOfMonth()->toDateString();
        $hecho = [];

        foreach (['new', 'mid', 'old'] as $cat) {
            $valores = $pool->where('age_category', $cat)->pluck('price_m2')->map(fn ($v) => (float) $v);
            $st = self::estadisticas($valores);
            if ($st['n'] < self::MIN_ANUNCIOS) {
                continue;
            }
            MarketZoneSnapshot::updateOrCreate(
                ['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_type' => $tipo, 'age_category' => $cat, 'period' => $periodo],
                ['price_m2_low' => $st['p25'], 'price_m2_avg' => $st['mediana'], 'price_m2_high' => $st['p75'],
                    'sample_size' => $st['n'], 'listings_found' => $st['n_total'], 'confidence' => self::confianza($st),
                    'source' => 'portales', 'source_raw' => null, 'is_validated' => false,
                    'notes' => "Mediana de {$st['n']} anuncios de los últimos " . self::VENTANA_DIAS . " días (sin {$st['atipicos']} atípicos), calculada por el sistema."]
            );
            $hecho[$cat] = $st['n'];
        }

        return $hecho;
    }

    /** Mediana y cuartiles sin atípicos (IQR 1.5). */
    public static function estadisticas(Collection $valores): array
    {
        $v = $valores->filter(fn ($x) => $x > 0)->sort()->values();
        $total = $v->count();
        if ($total >= 4) {
            [$q1, $q3] = [self::percentil($v, 25), self::percentil($v, 75)];
            $iqr = $q3 - $q1;
            $v = $v->filter(fn ($x) => $x >= $q1 - 1.5 * $iqr && $x <= $q3 + 1.5 * $iqr)->values();
        }
        $n = $v->count();
        $mediana = $n ? self::percentil($v, 50) : 0;
        $cv = ($n > 1 && $mediana > 0) ? sqrt($v->map(fn ($x) => ($x - $v->avg()) ** 2)->sum() / ($n - 1)) / $mediana : null;

        return ['n' => $n, 'n_total' => $total, 'atipicos' => $total - $n, 'mediana' => (int) round($mediana),
            'p25' => (int) round($n ? self::percentil($v, 25) : 0), 'p75' => (int) round($n ? self::percentil($v, 75) : 0), 'cv' => $cv];
    }

    public static function percentil(Collection $ordenados, float $p): float
    {
        $n = $ordenados->count();
        if ($n === 0) return 0.0;
        $pos = ($n - 1) * $p / 100;
        $lo = (int) floor($pos);
        $hi = (int) ceil($pos);

        return (float) $ordenados[$lo] + ((float) $ordenados[$hi] - (float) $ordenados[$lo]) * ($pos - $lo);
    }

    /** Alta: 10+ anuncios y poca dispersión; media: 5+; baja: el resto. */
    public static function confianza(array $st): string
    {
        return match (true) {
            $st['n'] >= 10 && ($st['cv'] ?? 1) <= 0.30 => 'high',
            $st['n'] >= 5 => 'medium',
            default => 'low',
        };
    }

    public static function categoriaEdad(?int $edad, string $condicion): ?string
    {
        if ($edad !== null) {
            return $edad <= 5 ? 'new' : ($edad <= 20 ? 'mid' : 'old');
        }
        $c = Str::lower(Str::ascii($condicion));
        return match (true) {
            str_contains($c, 'semi') => 'mid',
            str_contains($c, 'nuev') || str_contains($c, 'estren') || str_contains($c, 'preventa') => 'new',
            str_contains($c, 'usad') || str_contains($c, 'remodel') => 'old',
            default => null,
        };
    }

    /** JSON array de anuncios (tolera texto alrededor o bloque ```json). */
    public static function parsearAnuncios(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '' || str_starts_with($raw, '{"error"')) {
            return [];
        }
        if (preg_match('/\[[\s\S]*\]/u', $raw, $m)) {
            $d = json_decode($m[0], true);
            return is_array($d) ? array_values(array_filter($d, 'is_array')) : [];
        }
        return [];
    }

    private static function coloniaDe(MarketZone $zone, string $nombre): ?int
    {
        $n = Str::lower(Str::ascii(trim($nombre)));
        if ($n === '') return null;
        foreach ($zone->colonias as $c) {
            $cn = Str::lower(Str::ascii($c->name));
            if ($cn === $n || str_contains($n, $cn) || (strlen($n) >= 6 && str_contains($cn, $n))) {
                return $c->id;
            }
        }
        return null;
    }

    /**
     * Comparables para una valuación: misma zona y tipo, superficie ±35%, últimos 180 días; prefiere misma
     * antigüedad. Incluye ventas cerradas propias (source 'own', sin descuento y con más peso).
     */
    public static function comparablesPara(int $zoneId, string $tipo, float $m2, ?string $edad, array $coloniaIdsZona): Collection
    {
        $base = MarketComparable::where(fn ($q) => $q->where('market_zone_id', $zoneId)->orWhereIn('market_colonia_id', $coloniaIdsZona))
            ->where('operation_type', 'sale')->where('property_type', $tipo)
            ->whereBetween('m2_construction', [$m2 * 0.65, $m2 * 1.35])
            ->where(fn ($q) => $q->where('period', '>=', now()->subDays(180)->toDateString())
                ->orWhere(fn ($w) => $w->where('source', 'own')->where('transaction_date', '>=', now()->subYears(2)->toDateString())));
        $mismos = $edad ? (clone $base)->where(fn ($q) => $q->where('age_category', $edad)->orWhere('source', 'own'))->get() : collect();

        return $mismos->count() >= 5 ? $mismos : $base->get();
    }
}
