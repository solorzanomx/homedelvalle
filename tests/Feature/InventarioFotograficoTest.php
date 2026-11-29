<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Property;
use App\Models\RentalInventory;
use App\Models\RentalProcess;
use App\Services\InventarioFotograficoService;
use Tests\TestCase;

/** Inventario fotográfico de entrega (2026-11-29, docs/funcionalidades/inventario-fotografico.md). */
class InventarioFotograficoTest extends TestCase
{
    private function renta(string $tipo, int $rec = 0, int $banos = 0): RentalProcess
    {
        $r = new RentalProcess(['owner_client_id' => 10, 'tenant_client_id' => 20]);
        $r->setRelation('property', new Property(['property_type' => $tipo, 'bedrooms' => $rec, 'bathrooms' => $banos]));

        return $r;
    }

    public function test_espacios_sugeridos_segun_el_tipo_de_inmueble(): void
    {
        $ofi = InventarioFotograficoService::espaciosSugeridos($this->renta('Office'));
        $this->assertContains('Recepción', $ofi);
        $this->assertContains('Sala de juntas', $ofi);
        $this->assertNotContains('Recámara', $ofi);

        $depa = InventarioFotograficoService::espaciosSugeridos($this->renta('Apartment', 2, 2));
        $this->assertContains('Recámara 2', $depa);
        $this->assertContains('Baño 2', $depa);
        // Siempre: medidores y llaves al final
        $this->assertSame(InventarioFotograficoService::LLAVES, end($depa));
        $this->assertContains(InventarioFotograficoService::MEDIDORES, $ofi);
    }

    public function test_solo_propietario_e_inquilino_tienen_acceso(): void
    {
        $r = $this->renta('Office');
        $c = fn ($id) => tap(new Client(), fn ($x) => $x->id = $id);
        $this->assertSame('propietario', InventarioFotograficoService::rolEnTrato($r, $c(10)));
        $this->assertSame('inquilino', InventarioFotograficoService::rolEnTrato($r, $c(20)));
        $this->assertNull(InventarioFotograficoService::rolEnTrato($r, $c(99)));
        $this->assertNull(InventarioFotograficoService::rolEnTrato($r, null));
    }

    public function test_cerrado_congela_y_el_pdf_es_del_trato(): void
    {
        $inv = new RentalInventory(['rental_process_id' => 7, 'status' => 'cerrado', 'closed_at' => now()]);
        $this->assertTrue($inv->cerrado());
        $this->assertSame('INVF-00007', $inv->folio());
        $this->assertSame(now()->addDays(RentalInventory::DIAS_REVISION)->toDateString(), $inv->limiteRevision()->toDateString());

        $ctrl = file_get_contents(app_path('Http/Controllers/InventarioFotograficoController.php'));
        foreach (['borrarFoto', 'borrarEspacio'] as $m) {
            $cuerpo = substr($ctrl, strpos($ctrl, "function {$m}"), 400);
            $this->assertStringContainsString('$this->borrador($inv)', $cuerpo, "{$m} debe bloquearse si está cerrado");
        }
        $svc = file_get_contents(app_path('Services/InventarioFotograficoService.php'));
        $this->assertStringContainsString("'client_id' => null", $svc);      // lo ven ambas partes en el Portal
        $this->assertStringContainsString("'es_adenda' => \$inv->cerrado()", $svc);
        // Portal: solo inventarios cerrados
        $portal = file_get_contents(app_path('Http/Controllers/Portal/PortalRentalController.php'));
        $this->assertStringContainsString("->where('status', 'cerrado')->firstOrFail()", $portal);
    }
}
