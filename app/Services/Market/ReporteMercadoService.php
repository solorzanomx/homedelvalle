<?php

namespace App\Services\Market;

use App\Support\ObservatorioResumen;
use Illuminate\Support\Facades\File;
use Spatie\Browsershot\Browsershot;

/**
 * Reporte trimestral "Mercado Inmobiliario Benito Juárez" (2026-12-02). Solo con precios PUBLICADOS de anuncios
 * reales (ObservatorioResumen): lo mismo que muestra /precios. Para prensa, LinkedIn, constructoras y propietarios.
 * docs/funcionalidades/observatorio-y-valuacion.md
 */
class ReporteMercadoService
{
    /** Datos del reporte, incluidos los destacados calculados (nada redactado por IA). */
    public function datos(): array
    {
        $zonas = ObservatorioResumen::zonas();
        $cifras = ObservatorioResumen::cifras();

        // Destacados: depto seminuevo en venta (o la antigüedad con más zonas publicadas)
        $edadRef = collect(['mid', 'old', 'new'])->sortByDesc(fn ($e) => collect($zonas)->filter(fn ($z) => isset($z['venta']['apartment'][$e]))->count())->first();
        $conRef = collect($zonas)->filter(fn ($z) => isset($z['venta']['apartment'][$edadRef]))
            ->map(fn ($z) => ['zona' => $z['zona']->name, 'precio' => (float) $z['venta']['apartment'][$edadRef]->price_m2_avg]);
        $nuevoVsAntiguo = collect($zonas)->filter(fn ($z) => isset($z['venta']['apartment']['new'], $z['venta']['apartment']['old']))
            ->map(fn ($z) => $z['venta']['apartment']['new']->price_m2_avg / $z['venta']['apartment']['old']->price_m2_avg - 1);
        $rend = collect($zonas)->filter(fn ($z) => $z['rendimiento'])->sortByDesc(fn ($z) => $z['rendimiento']['pct']);

        $sinDatos = collect($zonas)->filter(fn ($z) => ! $z['venta'] && ! $z['renta'])->map(fn ($z) => $z['zona']->name)->values()->all();
        $zonas = array_values(array_filter($zonas, fn ($z) => $z['venta'] || $z['renta']));

        return [
            'sinDatos' => $sinDatos,
            'zonas' => $zonas, 'cifras' => $cifras, 'trimestre' => ObservatorioResumen::trimestre(),
            'edadRef' => $edadRef,
            // "la más cara / la más accesible" solo tiene sentido comparando 2 zonas o más
            'mayor' => $conRef->count() >= 2 ? $conRef->sortByDesc('precio')->first() : null,
            'menor' => $conRef->count() >= 2 ? $conRef->sortBy('precio')->first() : null,
            'primaNuevo' => $nuevoVsAntiguo->isNotEmpty() ? round($nuevoVsAntiguo->median() * 100) : null,
            'mejorRendimiento' => $rend->first(),
        ];
    }

    public function html(): string
    {
        return view('pdf.reporte-mercado', $this->datos())->render();
    }

    public function generarPdf(): string
    {
        set_time_limit(120);
        $dir = storage_path('app/reportes-mercado');
        File::ensureDirectoryExists($dir);
        $path = $dir . '/reporte-mercado-bj-' . str_replace(' ', '-', strtolower(ObservatorioResumen::trimestre())) . '-' . now()->format('Ymd-His') . '.pdf';

        Browsershot::html($this->html())
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->windowSize(816, 1056)
            ->paperSize(215.9, 279.4)
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->emulateMedia('screen')
            ->timeout(90)
            ->savePdf($path);

        return $path;
    }
}
