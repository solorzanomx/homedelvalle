<?php

namespace Tests\Feature;

use App\Http\Controllers\MovilController;
use Tests\TestCase;

/**
 * Visitas (2026-12-13, docs/funcionalidades/agendar-visitas.md): confirmar respondiendo, aviso para llamar si no
 * confirma, «No llegó» y «Lo está pensando» con seguimiento.
 */
class VisitasConfirmarSeguimientoTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertArrayHasKey('pensando', MovilController::RESULTADOS_VISITA);
        $this->assertArrayHasKey('no_asistio', MovilController::RESULTADOS_VISITA);
        $this->assertContains('no_llego', MovilController::ENVIOS_VISITA);
        $this->assertContains('seguimiento', MovilController::ENVIOS_VISITA);

        $i = file_get_contents(app_path('Models/Interaction.php'));
        $this->assertStringContainsString('Respóndeme *SÍ* para confirmar', $i);

        $c = file_get_contents(app_path('Http/Controllers/MovilController.php'));
        $this->assertStringContainsString('$this->seguimientoDeVisita(', $c);   // no llegó / pensando dejan tarea
        $this->assertStringContainsString("'visits:sin-confirmar'", file_get_contents(base_path('routes/console.php')));
        $this->assertStringContainsString('aviso_sin_confirmar_at', file_get_contents(app_path('Console/Commands/VisitasSinConfirmar.php')));
    }
}
