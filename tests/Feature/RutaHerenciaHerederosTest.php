<?php

namespace Tests\Feature;

use App\Support\RutaHerencia;
use Tests\TestCase;

/** «¿Cuántos herederos son?» se guardaba pero se volvía a ver en «— sin saber —» (2026-12-21): PHP vuelve enteros las llaves «1».."6". */
class RutaHerenciaHerederosTest extends TestCase
{
    public function test_comparacion_como_texto(): void
    {
        $this->assertIsInt(array_key_first(RutaHerencia::DATOS['herederos']['opciones']));   // por eso no sirve ===
        $v = file_get_contents(resource_path('views/admin/form-submissions/_ruta-herencia.blade.php'));
        $this->assertStringContainsString('(string) $datosRuta[$k] === (string) $v', $v);
        $c = file_get_contents(app_path('Http/Controllers/Admin/GuiasLeadsController.php'));
        $this->assertStringContainsString("\$ruta['datos'][\$k] = (string) \$v;", $c);
    }
}
