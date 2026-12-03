<?php

namespace App\Support;

use App\Models\MarketComparable;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\ObservatorioV3;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Cifras del Observatorio para la página de metodología y el reporte trimestral (2026-12-02).
 * Solo datos PUBLICADOS de anuncios reales (oficialesDeZona + es_anuncios_reales): lo que diga la metodología o
 * el reporte es exactamente lo que muestra /precios. docs/funcionalidades/observatorio-y-valuacion.md
 */
class ObservatorioResumen
{
    /**
     * Cómo se nombra la fuente en lo que ve el público y el cliente (decisión de Alejandro, 2026-12-02): nunca el
     * nombre de un portal; "oferta publicada en los principales portales y canales de comercialización". Los nombres
     * solo aparecen en pantallas internas del CRM.
     */
    public const FUENTE_PUBLICA = 'la oferta publicada en los principales portales y canales de comercialización inmobiliaria';

    public const TIPOS = ['apartment' => 'Departamento', 'house' => 'Casa', 'office' => 'Local / oficina', 'land' => 'Terreno'];

    public const EDADES = ['new' => 'Nuevo (0–5 años)', 'mid' => 'Seminuevo (6–20 años)', 'old' => 'Antiguo (más de 20 años)'];

    /** Cifras de respaldo (cacheadas 1 h): anuncios vigentes sin repetidos, colonias, corte, casillas publicadas. */
    public static function cifras(): array
    {
        // El caché no restaura objetos (Carbon): la fecha se guarda como texto y se convierte aquí
        $c = Cache::remember('observatorio.cifras', 3600, function () {
            $anuncios = 0;
            foreach (MarketZone::published()->pluck('id') as $zid) {
                foreach (ObservatorioV3::TRABAJOS as [$op, $tipo]) {
                    $anuncios += ObservatorioV3::pool($zid, $op, $tipo)->count();
                }
            }
            $vigentes = MarketComparable::whereNotNull('portal')->where('last_seen_at', '>=', now()->subDays(ObservatorioV3::VENTANA_DIAS));
            $publicadas = 0;
            foreach (MarketZone::published()->pluck('id') as $zid) {
                $publicadas += collect(MarketZoneSnapshot::oficialesDeZona($zid))->flatten()->filter(fn ($s) => $s->es_anuncios_reales)->count();
            }

            return [
                'anuncios' => $anuncios,
                'colonias' => (clone $vigentes)->distinct('market_colonia_id')->count('market_colonia_id'),
                'zonas' => MarketZone::published()->count(),
                'corte' => ($c = (clone $vigentes)->max('last_seen_at')) ? Carbon::parse($c)->toIso8601String() : null,
                'casillas_publicadas' => $publicadas,
                'fuente' => self::FUENTE_PUBLICA,
            ];
        });
        $c['corte'] = $c['corte'] ? Carbon::parse($c['corte']) : null;

        return $c;
    }

    /**
     * Por zona: datos publicados de anuncios reales + rendimiento bruto de renta (depto) cuando hay venta y renta reales.
     *
     * @return array<int, array{zona: MarketZone, venta: array, renta: array, rendimiento: ?float, periodo: ?Carbon}>
     */
    public static function zonas(): array
    {
        $out = [];
        foreach (MarketZone::published()->orderBy('sort_order')->get() as $z) {
            $of = MarketZoneSnapshot::oficialesDeZona($z->id);
            $reales = fn ($op) => collect($of[$op] ?? [])->map(fn ($ages) => collect($ages)->filter(fn ($s) => $s->es_anuncios_reales)->all())->filter()->all();
            $venta = $reales('sale');
            $renta = $reales('rent');
            // Rendimiento bruto: renta anual / precio, con la misma antigüedad (seminuevo, o la que haya en ambos)
            $rend = null;
            foreach (['mid', 'old', 'new'] as $edad) {
                $v = $venta['apartment'][$edad] ?? null;
                $r = $renta['apartment'][$edad] ?? null;
                if ($v && $r && $v->price_m2_avg > 0) {
                    $rend = ['pct' => round($r->price_m2_avg * 12 / $v->price_m2_avg * 100, 1), 'edad' => $edad];
                    break;
                }
            }
            $periodos = collect([$venta, $renta])->flatten()->pluck('period')->filter();
            $out[] = ['zona' => $z, 'venta' => $venta, 'renta' => $renta, 'rendimiento' => $rend,
                'periodo' => $periodos->isNotEmpty() ? Carbon::parse($periodos->max()) : null];
        }

        return $out;
    }

    /** "T4 2026" del mes dado (por defecto, el actual). */
    public static function trimestre(?Carbon $fecha = null): string
    {
        $fecha ??= now();

        return 'T' . $fecha->quarter . ' ' . $fecha->year;
    }
}
