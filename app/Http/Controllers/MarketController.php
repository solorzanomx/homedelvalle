<?php

namespace App\Http\Controllers;

use App\Models\MarketColonia;
use App\Models\MarketPriceSnapshot;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use Illuminate\View\View;

class MarketController extends Controller
{
    // ─── /mercado ─────────────────────────────────────────────────────────────

    public function index(): View
    {
        $zones = MarketZone::published()
            ->with(['publishedColonias'])
            ->orderBy('sort_order')
            ->get()
            ->map(function (MarketZone $zone) {
                // Precio promedio: departamento seminuevo de venta (zona-level)
                // El mismo dato oficial que muestra la página de la zona (antes podía diferir)
                $snap = MarketZoneSnapshot::oficialesDeZona($zone->id)['sale']['apartment']['mid'] ?? null;
                $zone->avg_price_m2     = $snap ? (int) $snap->price_m2_avg : null;
                $zone->snap_confidence  = $snap?->confidence;
                $zone->snap_listings    = $snap?->sample_size;
                $zone->snap_period      = $snap?->period;
                $zone->snap_source      = $snap?->source;
                return $zone;
            });

        return view('public.mercado.index', compact('zones'));
    }

    // ─── /precios/metodologia ────────────────────────────────────────────────

    public function metodologia(): View
    {
        return view('public.mercado.metodologia', ['cifras' => \App\Support\ObservatorioResumen::cifras()]);
    }

    // ─── /mercado/{zona} ──────────────────────────────────────────────────────

    public function zone(string $zoneSlug): View
    {
        $zone     = MarketZone::where('slug', $zoneSlug)->where('is_published', true)->firstOrFail();
        $allZones = MarketZone::published()->orderBy('sort_order')->get();
        $colonias = $zone->publishedColonias()->orderBy('name')->get();

        // El dato oficial de cada casilla (el mismo en encabezado, tabla, gráfica, portada y Presentación)
        $zoneSnaps = MarketZoneSnapshot::oficialesDeZona($zone->id);
        $saleSnaps = $zoneSnaps['sale'] ?? [];
        $rentSnaps = $zoneSnaps['rent'] ?? [];

        // Stats de credibilidad
        $saleMeta = $this->snapMeta($saleSnaps);
        $rentMeta = $this->snapMeta($rentSnaps);

        // Precio hero (depto seminuevo venta)
        $heroPriceSale = ($saleSnaps['apartment']['mid'] ?? null)?->price_m2_avg;   // siempre depto seminuevo, como dice la etiqueta

        // Datos históricos para gráficas (últimos 12 meses, depto seminuevo)
        $chartSale = MarketZoneSnapshot::chartDataForZone($zone->id, 'sale', 'apartment', 'mid', 12);
        $chartRent = MarketZoneSnapshot::chartDataForZone($zone->id, 'rent', 'apartment', 'mid', 12);

        // Validación por agente
        $isValidated = MarketZoneSnapshot::isZoneValidated($zone->id);
        $validatedBy = MarketZoneSnapshot::validatedBy($zone->id);

        // Related blog posts (for blog ↔ precios interconnection)
        $relatedPosts = \App\Models\Post::published()
            ->where(function ($q) use ($zone) {
                $q->where('title', 'like', '%' . $zone->name . '%')
                  ->orWhere('focus_keyword', 'like', '%' . strtolower($zone->name) . '%')
                  ->orWhere('zona_mercado_slug', $zone->slug);
            })
            ->latest('published_at')
            ->take(3)
            ->get(['id', 'title', 'slug', 'published_at']);

        return view('public.mercado.zone', compact(
            'zone', 'allZones', 'colonias',
            'saleSnaps', 'rentSnaps',
            'saleMeta', 'rentMeta',
            'heroPriceSale',
            'chartSale', 'chartRent',
            'isValidated', 'validatedBy',
            'relatedPosts',
        ));
    }

    // ─── /mercado/{zona}/{colonia} ────────────────────────────────────────────

    public function colonia(string $zoneSlug, string $coloniaSlug): View
    {
        $zone    = MarketZone::where('slug', $zoneSlug)->where('is_published', true)->firstOrFail();
        $colonia = MarketColonia::where('slug', $coloniaSlug)
            ->where('market_zone_id', $zone->id)
            ->where('is_published', true)
            ->firstOrFail();

        // Usa snapshots de zona como referencia (zone-level data)
        $allZones  = MarketZone::published()->orderBy('sort_order')->get();
        $zoneSnaps = MarketZoneSnapshot::oficialesDeZona($zone->id);
        $saleSnaps = $zoneSnaps['sale'] ?? [];
        $rentSnaps = $zoneSnaps['rent'] ?? [];
        $saleMeta  = $this->snapMeta($saleSnaps);
        $rentMeta  = $this->snapMeta($rentSnaps);

        $heroPriceSale = ($saleSnaps['apartment']['mid'] ?? null)?->price_m2_avg;   // siempre depto seminuevo, como dice la etiqueta

        $siblings = $zone->publishedColonias()
            ->where('id', '!=', $colonia->id)
            ->orderBy('name')
            ->get();

        return view('public.mercado.colonia', compact(
            'zone', 'colonia', 'siblings', 'allZones',
            'saleSnaps', 'rentSnaps',
            'saleMeta', 'rentMeta',
            'heroPriceSale',
        ));
    }

    // ─── /mercado/opinion-de-valor ────────────────────────────────────────────

    public function opinionForm(): View
    {
        $colonias = MarketColonia::published()->with('zone')->orderBy('name')->get()->groupBy('zone.name');
        return view('public.mercado.opinion', compact('colonias'));
    }

    // ─── Helpers privados ─────────────────────────────────────────────────────

    /**
     * Respaldo de una sección (venta o renta): cuántos anuncios REALES respaldan las casillas mostradas (solo las
     * de anuncios contados por el sistema, sin sumar meses), cuántas son estimadas, y el mes más reciente.
     */
    private function snapMeta(array $snaps): array
    {
        $allSnaps = collect($snaps)->flatten()->filter();
        $reales = $allSnaps->filter(fn ($s) => $s->es_anuncios_reales);
        $orden = ['high' => 3, 'medium' => 2, 'low' => 1];

        return [
            'total_listings' => (int) $reales->sum('sample_size'),   // anuncios reales (antes sumaba 3 meses y las estimadas)
            'estimadas'      => $allSnaps->count() - $reales->count(),
            'casillas'       => $allSnaps->count(),
            'last_period'    => $allSnaps->sortByDesc('period')->first()?->period,
            'confidence'     => $reales->sortByDesc(fn ($s) => $orden[$s->confidence] ?? 0)->first()?->confidence ?? 'low',
            'has_data'       => $allSnaps->isNotEmpty(),
        ];
    }
}
