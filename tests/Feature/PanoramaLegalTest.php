<?php

namespace Tests\Feature;

use App\Support\PanoramaLegal;
use Tests\TestCase;

/** Panorama de tu caso (2026-12-21): firma Ana Laura, nunca cifras de dinero, lo legal fijo y validado antes de enviar. */
class PanoramaLegalTest extends TestCase
{
    public function test_camino(): void
    {
        $this->assertSame('notario', PanoramaLegal::camino(['de_acuerdo' => 'si', 'mayores' => 'si'])['clave']);
        $this->assertSame('juicio', PanoramaLegal::camino(['de_acuerdo' => 'si', 'mayores' => 'no'])['clave']);
        $this->assertSame('juicio', PanoramaLegal::camino(['de_acuerdo' => 'no'])['clave']);
        $this->assertSame('por_confirmar', PanoramaLegal::camino([])['clave']);
    }

    public function test_reglas(): void
    {
        $pdf = file_get_contents(resource_path('views/pdf/panorama-legal.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/\$\s?\d|number_format|cotizado/', $pdf);   // cotización abierta: nunca dinero en el PDF
        $this->assertStringContainsString('Ana Laura Monsivais', file_get_contents(app_path('Support/PanoramaLegal.php')));
        $c = file_get_contents(app_path('Http/Controllers/Admin/PanoramaLegalController.php'));
        $this->assertStringContainsString('$this->candado($submission)', $c);   // sin validar no se envía
        $this->assertStringContainsString('ModoPrueba::manual', $c);
        $this->assertStringContainsString('PanoramaLegal::validado', file_get_contents(app_path('Http/Controllers/GuiaController.php')));
        $this->assertStringNotContainsString('$15,000', file_get_contents(app_path('Support/ProtocoloLeads.php')));   // honorarios por caso
    }
}
