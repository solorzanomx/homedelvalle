<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\RutaHerencia;
use Tests\TestCase;

/** Ruta de la herencia: datos de la familia (2026-12-16, caso real de un heredero con discapacidad, 18 años sin regularizar). */
class RutaHerenciaFamiliaTest extends TestCase
{
    private function lead(array $datos, array $extra = []): FormSubmission
    {
        return new FormSubmission(['full_name' => 'Israel', 'phone' => '9331176069', 'form_type' => 'contacto', 'source_page' => '/',
            'payload' => ['origen' => 'blog_calculadora_sucesion', 'intencion_inmueble' => 'resolver', 'ruta_herencia' => ['datos' => $datos]] + $extra]);
    }

    public function test_datos_de_la_familia(): void
    {
        foreach (['testamento', 'herederos', 'conyuge', 'discapacidad', 'fallecio'] as $k) {
            $this->assertArrayHasKey($k, RutaHerencia::DATOS);
        }
        // Lo de la familia se anota, no se pregunta como interrogatorio; el testamento sí, y primero
        $l = $this->lead(['conyuge' => 'si', 'discapacidad' => 'si', 'fallecio' => 'mas_10']);
        $this->assertSame(['testamento', 'ubicacion', 'de_acuerdo', 'mayores', 'escritura', 'albacea'], RutaHerencia::faltantes($l));   // dónde está, tras el testamento (2026-12-21)
        // La calculadora ya dijo testamento y herederos
        $c = $this->lead([], ['con_testamento' => 'no', 'num_herederos' => 5]);
        $this->assertSame('no', RutaHerencia::datos($c)['testamento']);
        $this->assertSame('5', RutaHerencia::datos($c)['herederos']);

        $completo = $this->lead(['testamento' => 'no', 'conyuge' => 'si', 'discapacidad' => 'si', 'fallecio' => 'mas_10', 'de_acuerdo' => 'si', 'mayores' => 'si', 'escritura' => 'familia', 'albacea' => 'no']);
        $camino = RutaHerencia::camino($completo);
        $this->assertStringContainsString('discapacidad', $camino);
        $this->assertStringContainsString('su parte queda protegida', $camino);
        $this->assertStringContainsString('cómo estaban casados', $camino);
        $this->assertStringContainsString('predial o agua atrasados', $camino);
        $this->assertStringContainsString('nombrar apoyos', RutaHerencia::tramites($completo));
        $this->assertStringContainsString("'discapacidad'", file_get_contents(resource_path('views/admin/form-submissions/_ruta-herencia.blade.php')));
    }
}
