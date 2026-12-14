<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Support\PartesOperacion;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Varias personas por lado de una venta (2026-12-14): nombres, rutas con rol y expediente por persona. */
class PartesOperacionTest extends TestCase
{
    public function test_lista_de_nombres_y_rutas(): void
    {
        $c = fn (string $n) => new Client(['name' => $n]);
        $this->assertSame('Ana Uno', PartesOperacion::lista(collect([$c('Ana Uno')])));
        $this->assertSame('Ana Uno y Beto Dos', PartesOperacion::lista(collect([$c('Ana Uno'), $c('Beto Dos')])));
        $this->assertSame('ANA UNO, BETO DOS y CECI TRES', PartesOperacion::lista(collect([$c('Ana Uno'), $c('Beto Dos'), $c('Ceci Tres')]), true));
        $this->assertSame('—', PartesOperacion::lista(collect()));

        foreach (['properties.duenos.store', 'properties.duenos.destroy', 'operations.compradores.store', 'operations.compradores.destroy'] as $n) {
            $this->assertContains('viewer', (array) Route::getRoutes()->getByName($n)->gatherMiddleware(), $n);
        }
        // Expediente: una sección por persona y la subida acepta a todas (validación por pertenencia)
        $this->assertStringContainsString("'c:' . \$c->id", file_get_contents(app_path('Support/OperationDocumentChecklist.php')));
        $this->assertStringContainsString('PartesOperacion::vendedores($operation)', file_get_contents(app_path('Http/Controllers/RentalDocumentController.php')));
        // El apoderado solo existe con dueños registrados (nunca «Carla, representada por Carla»)
        $po = file_get_contents(app_path('Support/PartesOperacion.php'));
        // Portal: un comprador sube los documentos de quien compra con él (mismo trato), revalidado en cada subida
        $this->assertStringContainsString('PartesOperacion::puedeSubirPor($me, $this->forClientId)', file_get_contents(app_path('Livewire/Portal/DocumentUploader.php')));
        $this->assertStringContainsString('coCompradoresPara($client, $operation)', file_get_contents(resource_path('views/portal/mi-compra.blade.php')));
        $this->assertStringContainsString("return \$todos->contains('id', \$yo->id)", $po);   // solo si él mismo es comprador de ese trato
        $this->assertStringContainsString('$registrados->isNotEmpty() && ! $registrados->contains($p->client_id)', $po);
        // Por defecto firman los dueños: el representante solo si se marcó que firma con poder (2026-12-14)
        $this->assertStringContainsString('! $p->firma_representante', $po);
    }
}
