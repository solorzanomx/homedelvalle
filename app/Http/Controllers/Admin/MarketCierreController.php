<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketUpdateRun;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\ObservatorioV3;
use Illuminate\Http\Request;

/**
 * Cierre mensual del Observatorio (v3, 2026-12-02): lo que cambió más de 8% o es el primer dato real queda
 * RETENIDO aquí hasta que el broker lo apruebe; mientras, el sitio muestra el dato anterior.
 * docs/funcionalidades/observatorio-y-valuacion.md
 */
class MarketCierreController extends Controller
{
    public function index()
    {
        $mes = now()->startOfMonth();
        $snaps = MarketZoneSnapshot::with('zone')->where('source', 'portales')->whereDate('period', $mes->toDateString())
            ->orderBy('market_zone_id')->orderBy('operation_type')->orderBy('property_type')->get();
        $runs = MarketUpdateRun::whereJsonContains('property_types', 'v3')->where('created_at', '>=', $mes)->latest()->get();
        $hechos = $runs->where('status', 'done')->count();
        $total = MarketZone::published()->count() * count(ObservatorioV3::TRABAJOS);

        return view('admin.market.cierre', [
            'retenidos' => $snaps->whereNull('publicado_at'),
            'publicados' => $snaps->whereNotNull('publicado_at'),
            'runs' => $runs->take(20), 'hechos' => $hechos, 'total' => $total, 'mes' => $mes,
            'fallidos' => $runs->where('status', 'failed')->count(),
            'zonas' => MarketZone::pluck('name', 'id'),
            // Verificador externo (2026-12-03): mediana de un portal grande leída por Claude in Chrome
            'verif' => \App\Models\MarketExternalCheck::whereDate('period', $mes->toDateString())->get()
                ->keyBy(fn ($c) => "{$c->market_zone_id}|{$c->operation_type}|{$c->property_type}"),
        ]);
    }

    public function publicar(Request $request, MarketZoneSnapshot $snapshot)
    {
        abort_unless($snapshot->source === 'portales', 404);
        if ((int) $snapshot->sample_size < MarketZoneSnapshot::MIN_PUBLICAR) {
            return back()->with('error', 'Con menos de ' . MarketZoneSnapshot::MIN_PUBLICAR . ' anuncios no se publica.');
        }
        $this->aprobar($snapshot, $request->user());

        return back()->with('success', 'Publicado: ' . ($snapshot->zone->name ?? '') . ' · $' . number_format($snapshot->price_m2_avg) . '/m².');
    }

    public function publicarTodos(Request $request)
    {
        $n = 0;
        MarketZoneSnapshot::where('source', 'portales')->whereDate('period', now()->startOfMonth()->toDateString())->whereNull('publicado_at')
            ->where('sample_size', '>=', MarketZoneSnapshot::MIN_PUBLICAR)->get()
            ->each(function ($s) use ($request, &$n) {
                if ((float) $s->price_m2_high <= (float) $s->price_m2_low * MarketZoneSnapshot::MAX_DISPERSION) {
                    $this->aprobar($s, $request->user());
                    $n++;
                }
            });

        return back()->with('success', "{$n} precios publicados.");
    }

    /** Reporte trimestral en PDF con lo publicado (para prensa, LinkedIn, constructoras y propietarios). */
    public function reporte()
    {
        if (\App\Support\ObservatorioResumen::cifras()['casillas_publicadas'] === 0) {
            return back()->with('error', 'Todavía no hay precios publicados con anuncios reales: publica el cierre del mes primero.');
        }
        try {
            $path = app(\App\Services\Market\ReporteMercadoService::class)->generarPdf();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo generar el PDF: ' . \Illuminate\Support\Str::limit($e->getMessage(), 150));
        }

        return response()->download($path, 'Mercado-Inmobiliario-Benito-Juarez-' . str_replace(' ', '-', \App\Support\ObservatorioResumen::trimestre()) . '.pdf');
    }

    private function aprobar(MarketZoneSnapshot $s, $user): void
    {
        \Illuminate\Support\Facades\Cache::forget('observatorio.cifras');
        $s->update(['publicado_at' => now(), 'is_validated' => true, 'validated_by' => $user?->full_name ?: $user?->name, 'validated_at' => now(),
            'notes' => trim($s->notes . ' Aprobado por ' . ($user?->name ?? 'el equipo') . ' el ' . now()->format('d/m/Y') . ($s->retenido_motivo ? " (retenido: {$s->retenido_motivo})" : '') . '.')]);
    }
}
