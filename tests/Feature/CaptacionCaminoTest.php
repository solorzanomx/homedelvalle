<?php

namespace Tests\Feature;

use App\Models\Operation;
use Tests\TestCase;

/** Captación con el camino real (2026-12-20): Presentación → visita → Opinión de valor → precio → Acuerdo, documentos en paralelo. */
class CaptacionCaminoTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertSame('Opinión de valor', Operation::STAGES['avaluo']);   // nunca «Avalúo»: eso lo hace un perito
        $cam = file_get_contents(app_path('Support/CaminoCaptacion.php'));
        $this->assertStringContainsString('CaminoVendedor::para($c)', $cam);   // misma base que el Portal del vendedor
        $this->assertStringContainsString("'paralelo'", $cam);                  // documentos nunca bloquean
        $v = file_get_contents(resource_path('views/admin/captaciones/show.blade.php'));
        $this->assertStringNotContainsString('Disponible cuando se completen los documentos', $v);
        $this->assertStringContainsString("@include('admin.captaciones._camino')", $v);
        $this->assertStringContainsString("@include('clients._correo'", $v);
        $this->assertStringContainsString('value="90"', $v);                    // vigencia del Acuerdo = la que promete la Presentación
    }
}
