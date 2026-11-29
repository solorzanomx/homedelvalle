<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Vender → Captar (2026-11-29): buscador que no filtraba, días en etapa reales, etiqueta legible,
 * operación sin cliente, y leads de renta sin correo que se pegaban al primer cliente sin correo.
 * (Probado de punta a punta en tinker; aquí se protege el cableado.)
 */
class CaptarFixesTest extends TestCase
{
    public function test_cableado(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/Admin/CaptacionAdminController.php'));
        $this->assertStringContainsString("filled('search')", $c);
        $this->assertStringContainsString('$diasEnEtapa', $c);

        $v = file_get_contents(resource_path('views/admin/captaciones/pipeline.blade.php'));
        $this->assertStringContainsString('Captacion::INTENTS[$intent]', $v);

        $this->assertStringContainsString('$client?->photo', file_get_contents(resource_path('views/operations/show.blade.php')));

        $l = file_get_contents(app_path('Listeners/CreateOperationFromLead.php'));
        $this->assertStringNotContainsString("firstOrCreate(\n                ['email' => \$sub->email]", $l);
        $this->assertStringNotContainsString("Client::firstOrCreate(", $l);       // nunca por correo vacío
        $this->assertStringContainsString('LeadResumen::tel10', $l);
        $this->assertStringContainsString('$yaActiva', $l);                     // no otra captación si ya hay una activa
        $this->assertStringContainsString('temperaturaCliente', $l);

        // Completar ficha reutiliza la operación (no crea otra)
        $i = file_get_contents(app_path('Services/CaptacionIntakeService.php'));
        $this->assertStringContainsString('operacionReutilizable(', $i);
        $this->assertStringContainsString("'operation_id' => \$op->id", file_get_contents(resource_path('views/admin/captaciones/pipeline.blade.php')));
        $this->assertStringContainsString('te falta', file_get_contents(resource_path('views/operations/show.blade.php')));
    }
}
