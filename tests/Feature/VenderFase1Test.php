<?php

namespace Tests\Feature;

use App\Http\Controllers\OperationController;
use Tests\TestCase;

/** Menú Vender, Fase 1 (2026-11-29, docs/funcionalidades/vender-fase1.md). */
class VenderFase1Test extends TestCase
{
    public function test_vistas_sin_style_anidado_y_barra_de_avance_con_el_campo_real(): void
    {
        $v = file_get_contents(resource_path('views/operations/index.blade.php'));
        $this->assertStringNotContainsString("@section('styles')\n<style>", $v);
        $this->assertStringNotContainsString("where('completed', true)", $v);      // el campo es is_completed
        $this->assertStringContainsString("where('is_completed', true)", $v);
    }

    public function test_numeros_por_pantalla_y_pestanas_solo_en_la_vista_general(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/OperationController.php'));
        foreach (['Inmuebles en venta', 'Valor en venta', 'Listos para ofertar', 'Vendidas en', '0.05'] as $k) {
            $this->assertStringContainsString($k, $c);
        }
        $this->assertStringContainsString('@if(empty($numeros))', file_get_contents(resource_path('views/operations/index.blade.php')));
    }

    public function test_cerrar_operacion_estancada_con_motivo(): void
    {
        $this->assertArrayHasKey('duplicada', OperationController::MOTIVOS_CIERRE);
        $this->assertStringContainsString("name('operations.cerrar')", file_get_contents(base_path('routes/web.php')));
        $c = file_get_contents(app_path('Http/Controllers/OperationController.php'));
        $cuerpo = substr($c, strpos($c, 'public function cerrar'), 900);
        $this->assertStringContainsString("'status' => 'cancelled'", $cuerpo);
        $this->assertStringNotContainsString('->delete()', $cuerpo);
    }
}
