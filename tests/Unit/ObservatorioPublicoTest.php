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
        $web = file_get_contents(base_path('routes/web.php'));
        $this->assertLessThan(strpos($web, "'/{zona}'"), strpos($web, "'/metodologia'"));   // antes de /{zona}
        $met = file_get_contents(resource_path('views/public/mercado/metodologia.blade.php'));
        $this->assertStringContainsString('precios de oferta', $met);
        $this->assertStringContainsString('ningún precio lo calcula, completa ni inventa una inteligencia artificial', $met);
    }
}
