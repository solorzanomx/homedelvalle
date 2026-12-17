<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Qué sigue después del resumen de Analiza tu predio (2026-12-17). */
class AnalizaPredioSiguientePasoTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertTrue(Route::has('landing.analiza-predio.llamar'));
        $this->assertContains('signed', Route::getRoutes()->getByName('landing.analiza-predio.llamar')->gatherMiddleware());   // solo con la liga del correo
        $this->assertStringContainsString('AnalizaPredioSeguimiento::abrio(', file_get_contents(app_path('Http/Controllers/LandingController.php')));
        $v = file_get_contents(resource_path('views/public/analiza-tu-predio-reporte.blade.php'));
        $this->assertStringContainsString('¿Qué sigue?', $v);
        $this->assertStringContainsString('data-form-name="analiza_predio_llamar"', $v);   // GA4
        $this->assertStringContainsString('<x-public.aviso-corto />', $v);                  // aviso de privacidad en todo formulario público
        $this->assertDoesNotMatchRegularExpression('/\$\s?\d{1,3},\d{3}/', $v);      // NUNCA una cifra en pesos en Analiza tu predio
        $s = file_get_contents(app_path('Support/AnalizaPredioSeguimiento.php'));
        $this->assertStringContainsString("whereDate('created_at', today())", $s);         // una vez al día
        $this->assertStringContainsString('Nunca dar pesos por teléfono', $s);
    }
}
