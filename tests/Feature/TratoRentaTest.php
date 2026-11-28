<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Camino único de renta (2026-11-29): el trato (RentalProcess) nace cuando el inquilino quiere apartar,
 * se liga a la operación "En renta" y al cerrarla NO se crea otro. docs/funcionalidades/trato-de-renta.md
 * (Verificado de punta a punta en tinker; aquí se protege el cableado.)
 */
class TratoRentaTest extends TestCase
{
    public function test_cableado_del_trato(): void
    {
        $store = file_get_contents(app_path('Http/Controllers/RentalProcessController.php'));
        $this->assertStringContainsString('TratoRentaService::ETAPA_CON_INQUILINO', $store);   // con inquilino no nace en "captacion"
        $this->assertStringContainsString('TratoRentaService::class)->vincular(', $store);

        $spawn = file_get_contents(app_path('Services/OperationChecklistService.php'));
        $this->assertStringContainsString('->tratoExistente($operation)', $spawn);            // al cerrar reutiliza, no duplica

        $lead = file_get_contents(app_path('Http/Controllers/Admin/FormSubmissionController.php'));
        $this->assertStringContainsString("boolean('iniciar_trato')", $lead);

        // Ficha del cliente: "Captar en renta" (no "Nueva renta", que creaba un trato sin inquilino)
        $ficha = file_get_contents(resource_path('views/clients/show.blade.php'));
        $this->assertStringContainsString("'tipo' => 'renta'", $ficha);
        $this->assertStringNotContainsString("route('rentals.create', ['owner'", $ficha);

        $this->assertSame('investigacion', \App\Services\TratoRentaService::ETAPA_CON_INQUILINO);
        $this->assertContains('investigacion', \App\Models\Operation::RENTA_STAGES);
        $this->assertArrayHasKey('investigacion', \App\Models\RentalProcess::STAGES);
    }
}
