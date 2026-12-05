<?php

namespace Tests\Unit;

use App\Support\OpinionesInmueble;
use Tests\TestCase;

/** Opiniones de las visitas por inmueble (2026-12-05, docs/funcionalidades/visitas-opinion-y-promocion.md). */
class OpinionesInmuebleTest extends TestCase
{
    public function test_termometro_y_vistas(): void
    {
        $t = OpinionesInmueble::termometro(['resumen' => ['gusto' => 2, 'neutral' => 1, 'no_gusto' => 0, 'precio_alto' => 2, 'precio_negociable' => 0, 'precio_justo' => 1]]);
        $this->assertSame('👍 2 · 😐 1 · 👎 0 — precio: alto 2 · negociable 0 · justo 1', $t);
        $this->assertStringContainsString("@include('properties._opiniones-visitas')", file_get_contents(resource_path('views/properties/show.blade.php')));
        // El dueño nunca ve nombres: la frase es la misma anónima de PromocionInmueble
        $this->assertStringContainsString('PromocionInmueble::opiniones', file_get_contents(app_path('Support/OpinionesInmueble.php')));
    }
}
