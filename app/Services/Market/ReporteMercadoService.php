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
    /**
     * En el reporte (prensa, constructoras) cada casilla necesita 10 anuncios o más; el sitio publica desde 5.
     * Revisión 2026-12-28: casas seminuevas con 7 anuncios salían más baratas que las antiguas.
     */
    public const MIN_REPORTE = 10;

    /** Terrenos: la tabla solo sale si hay al menos 3 zonas con dato (con una sola se veía pobre). */
    public const MIN_ZONAS_TERRENO = 3;

    public static function confiable($s): ?object
    {
        return $s && (int) $s->sample_size >= self::MIN_REPORTE ? $s : null;
    }

    /** Datos del reporte, incluidos los destacados calculados (nada redactado por IA). */
    public function datos(): array
    {
        // Solo casillas con MIN_REPORTE anuncios o más (destacados incluidos)
        $zonas = array_map(function ($z) {
            foreach (['venta', 'renta'] as $op) {
                $z[$op] = collect($z[$op])->map(fn ($ages) => collect($ages)->filter(fn ($s) => self::confiable($s))->all())->filter()->all();
            }
            if ($z['rendimiento'] && ! (isset($z['venta']['apartment'][$z['rendimiento']['edad']]) && isset($z['renta']['apartment'][$z['rendimiento']['edad']]))) {
                $z['rendimiento'] = null;
            }

            return $z;
        }, ObservatorioResumen::zonas());
        $cifras = ObservatorioResumen::cifras();
        // Locales y oficinas en renta: UNA antigüedad para todas las zonas (antes cada zona daba la primera que tenía)
        $edadLocal = collect(['mid', 'new', 'old'])->sortByDesc(fn ($e) => collect($zonas)->filter(fn ($z) => isset($z['renta']['office'][$e]))->count())->first();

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
            // Tendencia oficial del valor (Índice SHF, avalúos): BJ a 5 años + último año, nunca el nacional
            'shf' => \App\Support\IndiceShfDatos::paraClientes(),
            'zonas' => $zonas, 'cifras' => $cifras, 'trimestre' => ObservatorioResumen::trimestre(),
            'edadRef' => $edadRef, 'edadLocal' => $edadLocal,
            'terrenos' => collect($zonas)->filter(fn ($z) => isset($z['venta']['land']['all']))->count() >= self::MIN_ZONAS_TERRENO
                ? collect($zonas)->filter(fn ($z) => isset($z['venta']['land']['all']))->values()->all() : [],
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
