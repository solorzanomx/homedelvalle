<?php

namespace App\Services\Market;

use App\Models\MarketComparable;
use App\Models\MarketUpdateRun;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\Portales\RecolectorPortales;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Observatorio v3 (2026-12-02): recolecta → guarda cada anuncio → calcula el mes → publica o retiene para revisión.
 * docs/funcionalidades/observatorio-y-valuacion.md
 *
 * Reglas del cierre (para ser referente: nada se publica sin respaldo ni con saltos sin revisar):
 *  - Pool: anuncios vistos en los últimos VENTANA_DIAS, sin repetidos entre portales, sin atípicos.
 *  - Casilla con < MIN_PUBLICAR anuncios: se guarda pero no se publica (se ve el dato anterior).
 *  - Cambio > MAX_CAMBIO contra el dato publicado anterior, o primer dato real después de una estimación de la
 *    IA: queda RETENIDO hasta que el broker lo apruebe en /admin/market/cierre.
 */
class ObservatorioV3
{
    public const VENTANA_DIAS = 45;
    public const MAX_CAMBIO = 0.08;

    /** Lo que se recolecta cada mes por zona. */
    public const TRABAJOS = [
        ['sale', 'apartment'], ['sale', 'house'], ['sale', 'land'], ['sale', 'office'],
        ['rent', 'apartment'], ['rent', 'house'], ['rent', 'office'],
        // 2026-12-03: locales (se guardan como office/local). Solo se juntan; aún no tienen casilla pública.
        ['sale', 'local'], ['rent', 'local'],
    ];

    /** Tipos que solo juntan datos (sin casillas del mes todavía). */
    public const SOLO_DATOS = ['local'];

    public function __construct(private ?RecolectorPortales $recolector = null) {}

    /** El siguiente trabajo del mes que no se ha hecho: [zona, op, tipo] o null si todo está al día. */
    public static function siguiente(): ?array
    {
        $mes = now()->startOfMonth();
        foreach (MarketZone::published()->orderBy('sort_order')->get() as $zone) {
            foreach (self::TRABAJOS as [$op, $tipo]) {
                $hecho = MarketUpdateRun::where('market_zone_id', $zone->id)->where('operation_type', $op)
                    ->whereJsonContains('property_types', 'v3')->whereJsonContains('property_types', $tipo)
                    ->where(fn ($q) => $q->where('status', 'done')->orWhere(fn ($w) => $w->whereIn('status', ['failed', 'running'])->where('updated_at', '>=', now()->startOfDay())))
                    ->where('created_at', '>=', $mes)->exists();
                if (! $hecho) {
                    return [$zone, $op, $tipo];
                }
            }
        }

        return null;
    }

    /** Corre un trabajo completo. Devuelve el resumen para el log/consola. */
    public function correr(MarketZone $zone, string $op, string $tipo, ?\Closure $avisar = null): array
    {
        $run = MarketUpdateRun::create(['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_types' => ['v3', $tipo],
            'status' => 'running', 'dispatched_at' => now()]);
        try {
            $this->recolector ??= new RecolectorPortales();
            $anuncios = $this->recolector->recolectar($zone, $op, $tipo, 2, 999, $avisar, $this->fichasConocidas($zone, $op, $tipo));
            $guardados = $this->guardar($zone, $op, $tipo, $anuncios);
            $casillas = in_array($tipo, self::SOLO_DATOS, true) ? [] : $this->calcular($zone, $op, $tipo);
            $l = $this->recolector->lector();
            $res = ['anuncios' => count($anuncios), 'nuevos' => $guardados['nuevos'], 'bajaron_precio' => $guardados['bajaron'],
                'casillas' => $casillas, 'descartes' => $this->recolector->descartes, 'paginas' => $l->paginas, 'costo' => round($l->costoUsd(), 3)];
            $run->update(['status' => 'done', 'completed_at' => now(), 'error_msg' => Str::limit(json_encode($res, JSON_UNESCAPED_UNICODE), 500)]);
            Log::info('Observatorio v3', ['zona' => $zone->name, 'op' => $op, 'tipo' => $tipo] + $res);
            $this->recolector = null;   // contadores limpios para el siguiente trabajo

            return $res;
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed', 'completed_at' => now(), 'error_msg' => Str::limit($e->getMessage(), 500)]);
            Log::error('Observatorio v3: falló', ['zona' => $zone->name, 'op' => $op, 'tipo' => $tipo, 'error' => $e->getMessage()]);
            $this->recolector = null;
            throw $e;
        }
    }

    /** Fichas ya leídas de esta zona/tipo: "portal:id" => datos (para no volver a abrirlas). */
    public function fichasConocidas(MarketZone $zone, string $op, string $tipo): array
    {
        // El listado de casas trae casas solas, en condominio y con uso comercial: se conocen todas
        return MarketComparable::where('market_zone_id', $zone->id)->where('operation_type', $op)->where('property_type', Subtipo::propertyType($tipo))
            ->when($tipo === 'local', fn ($q) => $q->where('subtipo', 'local'))
            ->whereNotNull('portal')->whereNotNull('ficha_at')
            ->get(['portal', 'portal_id', 'age_years', 'm2_construction', 'm2_total', 'maintenance_fee', 'parking', 'subtipo'])
            ->mapWithKeys(fn ($c) => [$c->portal . ':' . $c->portal_id => array_filter([
                'edad' => $c->age_years, 'm2_construccion' => $tipo === 'land' ? null : (float) $c->m2_construction,
                'm2_terreno' => $c->m2_total ? (float) $c->m2_total : null, 'cuota' => $c->maintenance_fee ? (float) $c->maintenance_fee : null,
                'estacionamientos' => $c->parking, 'subtipo' => $c->subtipo,
            ], fn ($v) => $v !== null)])->all();
    }

    /** Guarda/actualiza cada anuncio por su número de portal. */
    public function guardar(MarketZone $zone, string $op, string $tipo, array $anuncios): array
    {
        $nuevos = $bajaron = 0;
        $hoy = now();
        foreach ($anuncios as $a) {
            $c = MarketComparable::firstOrNew(['portal' => $a['portal'], 'portal_id' => (string) $a['id']]);
            $nuevo = ! $c->exists;
            $historial = $c->price_history ?? [];
            if ($nuevo || (float) $c->list_price !== (float) $a['precio']) {
                if (! $nuevo && (float) $a['precio'] < (float) $c->list_price) {
                    $bajaron++;
                }
                $historial[] = ['fecha' => $hoy->toDateString(), 'precio' => $a['precio']];
            }
            $c->fill([
                'market_zone_id' => $zone->id, 'market_colonia_id' => $a['colonia_id'], 'colonia_raw' => Str::limit($a['colonia'], 120, ''),
                'operation_type' => $op, 'property_type' => Subtipo::propertyType($tipo),
                'subtipo' => $a['subtipo'] ?? $c->subtipo, 'titulo' => isset($a['titulo']) ? Str::limit($a['titulo'], 250, '') : $c->titulo,
                'm2_construction' => $tipo === 'land' ? null : $a['m2'], 'm2_total' => $tipo === 'land' ? $a['m2'] : ($a['m2_terreno'] ?? $c->m2_total),
                // Cifras imposibles para un inmueble (plaza con 300 cajones) → vacías: la columna es tinyint y un anuncio así
                // tumbaba la zona completa cada día (2026-12-09 a 12-28, Ciudad de los Deportes · Renta)
                'bedrooms' => self::cuenta($a['recamaras']), 'bathrooms' => self::cuenta($a['banos']), 'parking' => self::cuenta($a['estacionamientos']),
                'age_years' => $a['edad'] ?? $c->age_years, 'age_category' => $a['categoria'] ?? $c->age_category,
                'list_price' => $a['precio'], 'price_m2' => round($a['pm2'], 2), 'maintenance_fee' => $a['cuota'] ?? $c->maintenance_fee,
                'period' => $hoy->copy()->startOfMonth()->toDateString(), 'source' => 'portal',
                'address_hint' => $a['portal'], 'source_url' => $a['url'] ?? $c->source_url, 'is_verified' => true,
                'first_seen_at' => $c->first_seen_at ?? $hoy, 'last_seen_at' => $hoy, 'price_history' => array_slice($historial, -24),
                'ficha_at' => ! empty($a['ficha_nueva']) ? $hoy : $c->ficha_at,
            ]);
            try {
                $c->save();
            } catch (\Illuminate\Database\QueryException $e) {
                // Un anuncio con un dato que no cabe se salta; ya no tumba el resto de la zona
                \Illuminate\Support\Facades\Log::warning("Observatorio: anuncio {$a['portal']}:{$a['id']} omitido: " . Str::limit($e->getMessage(), 200));
                continue;
            }
            $nuevos += $nuevo ? 1 : 0;
        }

        return ['nuevos' => $nuevos, 'bajaron' => $bajaron];
    }

    /** Recámaras, baños o cajones creíbles para un inmueble (0–50); lo demás es un error del anuncio. */
    public static function cuenta($v): ?int
    {
        return is_numeric($v) && (int) $v >= 0 && (int) $v <= 50 ? (int) $v : null;
    }

    /** Pool vigente sin repetidos entre portales (misma propiedad en varios). */
    public static function pool(int $zoneId, string $op, string $tipo): Collection
    {
        // house = casa sola, office = oficina (condominio, uso comercial y locales van aparte: valen distinto)
        $lista = Subtipo::filtrar(MarketComparable::where('market_zone_id', $zoneId)->where('operation_type', $op), $tipo)
            ->whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(self::VENTANA_DIAS))
            ->orderByRaw('age_years is null')->get();
        $limpios = collect();
        foreach ($lista as $c) {
            $m2 = (float) ($tipo === 'land' ? $c->m2_total : $c->m2_construction);
            $dup = $limpios->first(fn ($b) => $b->portal !== $c->portal
                && abs((float) ($tipo === 'land' ? $b->m2_total : $b->m2_construction) - $m2) <= 1.5
                && ($b->bedrooms === $c->bedrooms || ! $b->bedrooms || ! $c->bedrooms)
                && abs((float) $b->list_price - (float) $c->list_price) <= 0.015 * (float) $b->list_price);
            if (! $dup) {
                $limpios->push($c);
            }
        }

        return $limpios;
    }

    /** Calcula las casillas del mes y decide publicar o retener. Devuelve categoría => [n, estado]. */
    public function calcular(MarketZone $zone, string $op, string $tipo): array
    {
        $pool = self::pool($zone->id, $op, $tipo);
        $anteriores = MarketZoneSnapshot::oficialesDeZona($zone->id)[$op][$tipo] ?? [];
        $periodo = now()->startOfMonth()->toDateString();
        $cats = $tipo === 'land' ? ['all' => $pool] : ['new' => $pool->where('age_category', 'new'), 'mid' => $pool->where('age_category', 'mid'), 'old' => $pool->where('age_category', 'old')];
        $out = [];
        foreach ($cats as $cat => $grupo) {
            $st = MercadoEstadistica::estadisticas($grupo->pluck('price_m2')->map(fn ($v) => (float) $v));
            if ($st['n'] < MercadoEstadistica::MIN_ANUNCIOS) {
                $out[$cat] = [$st['n'], 'sin datos suficientes'];

                continue;
            }
            $antes = $anteriores[$cat] ?? null;
            // whereDate: en SQLite la fecha se guarda con hora y una comparación exacta duplicaba la casilla
            $existente = MarketZoneSnapshot::where(['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_type' => $tipo, 'age_category' => $cat])
                ->whereDate('period', $periodo)->first();
            if ($antes && $existente && $antes->is($existente)) {
                $antes = MarketZoneSnapshot::where(['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_type' => $tipo, 'age_category' => $cat])
                    ->where('period', '<', $periodo)->publicable()->orderByDesc('period')->first();
            }
            $cambio = $antes && $antes->price_m2_avg > 0 ? $st['mediana'] / (float) $antes->price_m2_avg - 1 : null;
            $motivo = match (true) {
                $st['n'] < MarketZoneSnapshot::MIN_PUBLICAR => 'Menos de ' . MarketZoneSnapshot::MIN_PUBLICAR . ' anuncios',
                $st['p25'] > 0 && $st['p75'] > $st['p25'] * MarketZoneSnapshot::MAX_DISPERSION => 'Rango demasiado disperso',
                ! $antes => 'Primer dato de esta casilla',
                ! $antes->es_anuncios_reales => 'Primer dato con anuncios reales (antes: estimado de la IA)',
                $cambio !== null && abs($cambio) > self::MAX_CAMBIO => 'Cambio de ' . round($cambio * 100) . '% contra el dato publicado',
                default => null,
            };
            // Un dato ya aprobado este mes no se vuelve a retener si no cambió de forma relevante
            $yaAprobado = $existente?->publicado_at && abs($st['mediana'] / max(1, (float) $existente->price_m2_avg) - 1) <= 0.02;
            $fuentes = $grupo->pluck('portal')->unique()->count();
            ($existente ?? new MarketZoneSnapshot(['market_zone_id' => $zone->id, 'operation_type' => $op, 'property_type' => $tipo, 'age_category' => $cat, 'period' => $periodo]))->fill(
                ['price_m2_low' => $st['p25'], 'price_m2_avg' => $st['mediana'], 'price_m2_high' => $st['p75'],
                    'sample_size' => $st['n'], 'listings_found' => $st['n_total'], 'confidence' => MercadoEstadistica::confianza($st),
                    'source' => 'portales', 'source_raw' => null, 'fuentes' => $fuentes,
                    'anterior_avg' => $antes?->price_m2_avg, 'retenido_motivo' => $yaAprobado ? null : $motivo,
                    'publicado_at' => $yaAprobado ? $existente->publicado_at : ($motivo ? null : now()),
                    'notes' => "Mediana de {$st['n']} anuncios de {$fuentes} portal(es), vistos en los últimos " . self::VENTANA_DIAS . " días, sin repetidos ni {$st['atipicos']} atípicos.",
                ]
            )->save();
            $out[$cat] = [$st['n'], $yaAprobado || ! $motivo ? 'publicado' : 'retenido: ' . $motivo];
        }

        return $out;
    }
}
