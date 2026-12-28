<?php

namespace Tests\Unit;

use App\Support\ObservatorioResumen;
use Tests\TestCase;

/** Metodología pública y reporte trimestral: solo datos publicados de anuncios reales (2026-12-02). */
class ObservatorioPublicoTest extends TestCase
{
    public function test_trimestre(): void
    {
        $this->assertSame('T4 2026', ObservatorioResumen::trimestre(\Illuminate\Support\Carbon::parse('2026-12-02')));
        $this->assertSame('T1 2027', ObservatorioResumen::trimestre(\Illuminate\Support\Carbon::parse('2027-01-15')));
    }

    public function test_reglas_que_no_se_deben_romper(): void
    {
        $res = file_get_contents(app_path('Support/ObservatorioResumen.php'));
        $this->assertStringContainsString('es_anuncios_reales', $res);              // nada estimado en metodología/reporte
        $this->assertStringContainsString('toIso8601String()', $res);              // el caché no restaura objetos Carbon
        $rep = file_get_contents(app_path('Services/Market/ReporteMercadoService.php'));
        $this->assertStringContainsString('count() >= 2', $rep);                    // "la más cara" solo comparando zonas
        // Revisión del reporte T4 2026 (2026-12-28): 10+ anuncios por casilla, locales con UNA antigüedad, terrenos con 3+ zonas
        $this->assertNull(\App\Services\Market\ReporteMercadoService::confiable((object) ['sample_size' => 7]));
        $this->assertNotNull(\App\Services\Market\ReporteMercadoService::confiable((object) ['sample_size' => 10]));
        $pdf = file_get_contents(resource_path('views/pdf/reporte-mercado.blade.php'));
        $this->assertStringContainsString("['office'][\$edadLocal]", $pdf);
        $this->assertStringNotContainsString('zona con el m² más alto', $pdf);
        $web = file_get_contents(base_path('routes/web.php'));
        $this->assertLessThan(strpos($web, "'/{zona}'"), strpos($web, "'/metodologia'"));   // antes de /{zona}
        $met = file_get_contents(resource_path('views/public/mercado/metodologia.blade.php'));
        $this->assertStringContainsString('precios de oferta', $met);
        $this->assertStringContainsString('ningún precio lo calcula, completa ni inventa una inteligencia artificial', $met);
    }

    public function test_nunca_se_nombra_la_fuente_en_lo_publico_ni_en_lo_del_cliente(): void
    {
        $vistas = ['views/public/mercado/metodologia.blade.php', 'views/public/mercado/zone.blade.php', 'views/public/mercado/index.blade.php',
            'views/public/mercado/colonia.blade.php', 'views/pdf/reporte-mercado.blade.php', 'views/admin/valuations/_pdf_portada.blade.php',
            'views/admin/valuations/_pdf_anexo.blade.php', 'views/admin/valuations/pdf.blade.php',
            'views/public/cuanto-vale-mi-inmueble.blade.php', 'views/livewire/forms/valor-inmueble.blade.php'];
        foreach ($vistas as $v) {
            $html = file_get_contents(resource_path($v));
            foreach (['Propiedades.com', 'Casas y Terrenos', 'casasyterrenos', 'Inmuebles24', 'Lamudi', 'Trovit'] as $portal) {
                $this->assertStringNotContainsStringIgnoringCase($portal, $html, "{$v} nombra {$portal}");
            }
        }
        $this->assertStringNotContainsString("\$c['url']", file_get_contents(resource_path('views/admin/valuations/pdf.blade.php')));   // sin ligas a anuncios en el PDF del cliente
    }
}
