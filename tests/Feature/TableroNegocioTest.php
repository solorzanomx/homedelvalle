<?php

namespace Tests\Feature;

use App\Support\TableroNegocio;
use Tests\TestCase;

/** Tablero del negocio (docs/funcionalidades/tablero-negocio.md). */
class TableroNegocioTest extends TestCase
{
    public function test_probabilidades_por_etapa_crecen_hacia_el_cierre_y_existen(): void
    {
        $ventas = \App\Models\Operation::VENTA_STAGES;
        $prev = 0;
        foreach ($ventas as $etapa) {
            if (! isset(TableroNegocio::PROB_VENTA[$etapa])) {
                continue;   // 'cierre' ya es cobrado/por cobrar, no «en camino»
            }
            $this->assertGreaterThanOrEqual($prev, TableroNegocio::PROB_VENTA[$etapa], $etapa);
            $prev = TableroNegocio::PROB_VENTA[$etapa];
        }
        $this->assertArrayNotHasKey('cierre', TableroNegocio::PROB_VENTA);
        foreach (array_keys(TableroNegocio::PROB_RENTA) as $etapa) {
            $this->assertArrayHasKey($etapa, \App\Models\RentalProcess::STAGES);
            $this->assertNotContains($etapa, \App\Support\RegistroComision::RENTA_FIRMADA);   // lo firmado ya no está «en camino»
        }
    }

    public function test_solo_admins_y_esta_en_el_menu(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.negocio'));
        $c = file_get_contents(app_path('Http/Controllers/Admin/TableroNegocioController.php'));
        $this->assertStringContainsString("['super_admin', 'admin']", $c);
        $menu = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $this->assertStringContainsString("route('admin.negocio')", $menu);
        // Fuente única: los leads por contactar se cuentan con la misma regla que la bandeja
        $this->assertStringContainsString("aplicarBandeja(FormSubmission::query(), 'por_contactar')", file_get_contents(app_path('Support/TableroNegocio.php')));
    }
}
