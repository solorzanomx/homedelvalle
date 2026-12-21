<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** El precio de la Presentación se guarda y la Opinión de Valor aporta el precio AUTORIZADO (2026-12-20). */
class PresentacionPrecioTest extends TestCase
{
    public function test_precio_guardado_y_autorizado(): void
    {
        $raiz = dirname(__DIR__, 2);
        $svc = file_get_contents($raiz . '/app/Services/PresentationGeneratorService.php');
        $this->assertStringContainsString('$captacion->presentacion_precio', $svc);     // manda al rehacerse (enviar, adjuntar, pdfVigente)
        $this->assertStringContainsString('$v->final_price ?? $v->suggested_list_price', $svc);   // precio autorizado con el dueño
        $ed = file_get_contents($raiz . '/app/Livewire/Admin/PresentationEditor.php');
        $this->assertStringContainsString("'presentacion_precio' =>", $ed);             // el editor lo guarda
    }
}
