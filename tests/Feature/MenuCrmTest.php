<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Menú en el orden del trabajo (2026-11-29). docs/funcionalidades/menu-crm.md
 * Protege: secciones Mi día / Vender / Predios / Rentar; predios FUERA del bloque de permiso de usuarios
 * (antes el equipo no los veía); captaciones de venta y de renta separadas por target_type.
 */
class MenuCrmTest extends TestCase
{
    public function test_menu_en_orden_y_predios_visibles(): void
    {
        $s = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $pos = fn ($t) => strpos($s, $t);
        foreach (['data-section="principal"', 'data-section="procesos"', 'data-section="predios"', 'data-section="rentas"'] as $sec) {
            $this->assertNotFalse($pos($sec), $sec);
        }
        $this->assertTrue($pos('data-section="procesos"') < $pos('data-section="predios"') && $pos('data-section="predios"') < $pos('data-section="rentas"'));
        foreach (['1. Captar', '2. En venta', '3. Compradores', '4. Vendidas', '2. En renta', '3. Inquilinos', '4. Trámite con inquilino', '5. Rentadas'] as $item) {
            $this->assertStringContainsString($item, $s);
        }
        // Prospección aparece una sola vez y antes de Configuración (no dentro de @permission('users.view'))
        $this->assertSame(1, substr_count($s, "route('prospeccion-predios.index')"));
        $this->assertTrue($pos("route('prospeccion-predios.index')") < $pos("@permission('users.view')"));
    }

    public function test_captaciones_de_venta_y_renta_separadas(): void
    {
        $renta = file_get_contents(app_path('Http/Controllers/Admin/RentalsAdminController.php'));
        $this->assertStringContainsString("->where('target_type', 'renta')", $renta);
        $this->assertStringNotContainsString("where('intent', 'renta')", $renta);   // valor que no existe

        $venta = file_get_contents(app_path('Http/Controllers/Admin/CaptacionAdminController.php'));
        $this->assertStringContainsString("orWhere('target_type', '!=', 'renta')", $venta);
    }
}
