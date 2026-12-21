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

    /** Dos personas a la vez (2026-12-21): cada guardado es de UN campo y se trae lo del otro cada 3 s. */
    public function test_edicion_al_mismo_tiempo(): void
    {
        $v = file_get_contents(resource_path('views/admin/form-submissions/_panorama.blade.php'));
        $this->assertStringContainsString('fd.append(el.name, el.value)', $v);          // nunca el formulario completo
        $this->assertStringContainsString('el === document.activeElement || pendientes[el.name]', $v);   // no pisa lo que escribes
        $this->assertStringContainsString('notas_mias', $v);                            // notas de cada quien
        $c = file_get_contents(app_path('Http/Controllers/Admin/PanoramaLegalController.php'));
        $this->assertStringContainsString('lockForUpdate()', $c);
        $this->assertStringContainsString("\$pan['notas_por'][\$yo->id]", $c);
        $this->assertStringNotContainsString('<form id="pan-validar"', explode('</form>', $v)[0]);   // sin formularios anidados
    }

    public function test_juicio(): void
    {
        $this->assertArrayHasKey('juicio', PanoramaLegal::TIPOS);
        $this->assertSame(9, PanoramaLegal::diasAlPlazo(['juicio_plazo' => now()->addDays(9)->toDateString()]));
        $docs = PanoramaLegal::documentos('juicio', ['juicio_expediente' => 'si', 'juicio_abogado' => 'no']);
        $this->assertTrue($docs[0][1]);   // ya tienen la copia de la demanda
        $this->assertCount(5, $docs);     // sin abogado: no se pide lo de su abogado
    }

    /** Dónde está el inmueble (2026-12-21): dirección exacta o cuenta catastral, para SEDUVI; firma con el teléfono de Ana Laura. */
    public function test_inmueble_y_firma(): void
    {
        $this->assertContains('Azcapotzalco', \App\Support\InmuebleLead::ALCALDIAS);
        $r = file_get_contents(app_path('Support/RutaHerencia.php'));
        $this->assertStringContainsString("['ubicacion']", $r);                      // la ruta de herencia lo pregunta
        $this->assertStringContainsString("'ubicacion' => 'Para revisar qué tiene el inmueble", $r);
        $p = file_get_contents(app_path('Support/PanoramaLegal.php'));
        $this->assertStringContainsString("'puesto' => 'Legal y fiscal · Home del Valle'", $p);   // sin «Dirección legal»
        $this->assertStringContainsString("\$ana?->whatsapp ?: \$ana?->phone", $p);              // su teléfono, no el de HDV
        $this->assertStringContainsString("\$v['firma']['tel'] ?: \$tel", file_get_contents(resource_path('views/pdf/panorama-legal.blade.php')));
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
