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

    public function test_cuestionario_movil_y_datos_nuevos(): void
    {
        $v = file_get_contents(resource_path('views/visit-response/feedback-form.blade.php'));
        // 16 px en los campos (iOS hace zoom con menos) y la pregunta concreta según la respuesta
        $this->assertStringContainsString('font-size:16px', $v);
        $this->assertStringContainsString('¿Qué te hizo dudar?', $v);
        $this->assertStringContainsString('name="feedback_tags[]"', $v);
        $this->assertStringContainsString('name="price_suggested"', $v);
        $this->assertStringNotContainsString('anónima', $v);   // "nunca verá tu nombre" (el equipo sí lo ve)
        $m = new \ReflectionMethod(\App\Http\Controllers\VisitResponseController::class, 'monto');
        $this->assertSame(4100000.0, $m->invoke(null, '$4.1M'));
        $this->assertSame(4100000.0, $m->invoke(null, '4,100,000'));
        $this->assertNull($m->invoke(null, '12'));
    }

    public function test_comentario_al_dueno_solo_revisado_y_sin_decir_imparciales(): void
    {
        $v = new \App\Models\Interaction(['visitor_comment' => 'Soy la vecina del 3', 'comentario_dueno_estado' => 'pendiente']);
        $this->assertNull($v->comentarioParaDueno());
        $v->comentario_dueno_estado = 'aprobado';
        $v->comentario_dueno = 'Me parece caro';
        $this->assertSame('Me parece caro', $v->comentarioParaDueno());
        foreach (['Http/Controllers/Portal/PortalPropertyController.php', 'Support/AvisosDueno.php'] as $f) {
            $this->assertStringContainsString('comentarioParaDueno()', file_get_contents(app_path($f)));
        }
        // Representamos al dueño: nunca "imparciales" en el cuestionario
        $this->assertStringNotContainsString('imparcial', mb_strtolower(file_get_contents(resource_path('views/visit-response/feedback-form.blade.php'))));
    }
}
