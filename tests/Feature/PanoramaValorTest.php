<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\PanoramaValor;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** «Panorama de valor de tu casa» para quien no quiere dar datos (2026-12-17). */
class PanoramaValorTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertTrue(Route::has('panorama-valor.ver'));
        $this->assertContains('signed:relative', Route::getRoutes()->getByName('panorama-valor.ver')->gatherMiddleware());   // liga personal
        // No se inventa: sin m², sin año o en condominio → motivo, sin rango
        $sinM2 = new FormSubmission(['payload' => ['predio_colonia' => 'X', 'anio_construccion' => 1980]]);
        $this->assertNull(PanoramaValor::datos($sinM2));
        $this->assertStringContainsString('m² de construcción', PanoramaValor::motivoSin($sinM2));
        $condo = new FormSubmission(['payload' => ['construccion_actual_m2' => '200', 'anio_construccion' => 1980, 'cuentas_catastrales' => 4]]);
        $this->assertStringContainsString('condominio', PanoramaValor::motivoSin($condo));
        $this->assertSame(0.15, PanoramaValor::MARGEN);
        $v = file_get_contents(resource_path('views/public/panorama-valor.blade.php'));
        $this->assertStringContainsString('No es una opinión de valor ni un avalúo', $v);
        $this->assertDoesNotMatchRegularExpression('/inmuebles24|propiedades\.com|lamudi|vivanuncios/i', $v);   // nunca nombrar portales
        $this->assertStringContainsString('EstimadorValor::estimar', file_get_contents(app_path('Support/PanoramaValor.php')));   // mismo motor que la calculadora
    }
}
