<?php

namespace Tests\Unit;

use App\Services\Market\ObservatorioV3;
use Tests\TestCase;

/** Observatorio v3: cierre mensual con revisión (2026-12-02, docs/funcionalidades/observatorio-y-valuacion.md). */
class ObservatorioV3Test extends TestCase
{
    public function test_reglas_del_cierre_que_no_se_deben_romper(): void
    {
        $v3 = file_get_contents(app_path('Services/Market/ObservatorioV3.php'));
        $this->assertStringContainsString("'Primer dato de esta casilla'", $v3);              // la 1.ª publicación la revisa el broker
        $this->assertStringContainsString('Primer dato con anuncios reales', $v3);            // y el paso de estimado de IA a real
        $this->assertStringContainsString('MAX_CAMBIO = 0.08', $v3);                         // > 8% = retenido
        $this->assertStringContainsString("whereDate('period'", $v3);                         // SQLite duplicaba casillas
        $this->assertSame(0.08, ObservatorioV3::MAX_CAMBIO);
        $this->assertContains(['sale', 'land'], ObservatorioV3::TRABAJOS);                    // terrenos (negocio de constructoras)

        $cron = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString("Schedule::command('market:observatorio')", $cron);
        $this->assertStringNotContainsString("Schedule::command('market:refresh')", $cron);   // Perplexity traía ~0 anuncios
    }

    public function test_un_anuncio_con_300_cajones_no_tumba_la_zona(): void
    {
        $this->assertSame(2, ObservatorioV3::cuenta(2));
        $this->assertSame(2, ObservatorioV3::cuenta('2.5'));
        $this->assertNull(ObservatorioV3::cuenta(300));   // la columna es tinyint: antes fallaba la zona entera cada día
        $this->assertNull(ObservatorioV3::cuenta(null));
        $this->assertNull(ObservatorioV3::cuenta(-1));
        $this->assertStringContainsString('catch (\\Illuminate\\Database\\QueryException', file_get_contents(app_path('Services/Market/ObservatorioV3.php')));
    }
}
