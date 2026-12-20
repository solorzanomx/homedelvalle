<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Hoy (CRM), la app /m y Tareas cuentan los seguimientos de leads con UNA regla (2026-12-20): antes el tablero cortaba en 15
 * y decía «15 vencidos» habiendo 45, y la app cortaba en 30 sin los leads sin responsable.
 */
class SeguimientosMismaReglaTest extends TestCase
{
    public function test_las_tres_pantallas_usan_la_misma_regla(): void
    {
        $this->assertStringContainsString('LeadResumen::seguimientos(', file_get_contents(app_path('Http/Controllers/Admin/DashboardController.php')));
        $this->assertStringContainsString('LeadResumen::seguimientos(', file_get_contents(app_path('Support/SeguimientoMovil.php')));
        $this->assertStringContainsString('LeadResumen::seguimientos(', file_get_contents(app_path('Http/Controllers/TaskController.php')));
        $dash = file_get_contents(resource_path('views/admin/dashboard.blade.php'));
        $this->assertStringContainsString('$seguimientosTotal', $dash);   // la cifra es el conteo real, no la lista cortada
        $this->assertStringNotContainsString(':valor="$seguimientos->count()"', $dash);
        $this->assertStringContainsString("whereNotIn('status', ['completed', 'cancelled'])", file_get_contents(app_path('Http/Controllers/Admin/DashboardController.php')));
    }
}
