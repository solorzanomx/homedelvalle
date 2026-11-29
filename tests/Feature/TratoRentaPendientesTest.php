<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RentalCobro;
use App\Models\RentalProcess;
use App\Support\RentaResumen;
use App\Support\TenantRoadmap;
use Tests\TestCase;

/** Trato de renta, Fase 1 (2026-11-29, docs/funcionalidades/trato-renta-pendientes-y-cobros.md). Datos ficticios. */
class TratoRentaPendientesTest extends TestCase
{
    private function renta(array $attrs, array $cobros = []): RentalProcess
    {
        $r = new RentalProcess($attrs);
        $r->setRelation('cobros', collect(array_map(fn ($c) => new RentalCobro($c), $cobros)));

        return $r;
    }

    public function test_cobros_toma_el_apartado_a_cuenta(): void
    {
        // Caso típico: depósito 2 meses + primer mes, apartado de 10 mil ya pagado
        $r = $this->renta(['monthly_rent' => 26500, 'deposit_amount' => 53000, 'deposit_months' => 2,
            'apartado_amount' => 10000, 'apartado_paid_at' => now()]);
        $c = RentaResumen::cobros($r);
        $this->assertSame(79500.0, $c['pactado']);
        $this->assertSame(69500.0, $c['falta']);
        $this->assertFalse($c['deposito_cubierto']);

        $r = $this->renta($r->getAttributes(), [['concepto' => 'deposito', 'monto' => 43000], ['concepto' => 'primer_mes', 'monto' => 26500]]);
        $c = RentaResumen::cobros($r);
        $this->assertSame(0.0, (float) $c['falta']);
        $this->assertTrue($c['deposito_cubierto']);       // 43k + 10k de apartado = 53k
    }

    public function test_deposito_en_garantia_es_una_ruta_explicita(): void
    {
        $this->assertSame(TenantRoadmap::ROUTE_DEPOSITO, TenantRoadmap::route(new RentalProcess(['guarantee_type' => 'deposito_garantia'])));
        // 'deposito' es el default de la columna: sigue siendo "sin definir"
        $this->assertSame(TenantRoadmap::ROUTE_UNDECIDED, TenantRoadmap::route(new RentalProcess(['guarantee_type' => 'deposito'])));
        $this->assertArrayHasKey('deposito_garantia', RentalProcess::GUARANTEE_TYPES);
    }

    public function test_inquilino_empresa_se_muestra_con_su_representante(): void
    {
        $r = new RentalProcess();
        $r->setRelation('tenantClient', new Client(['name' => 'Persona Ficticia', 'is_company' => true, 'company_name' => 'Empresa Ficticia SA de CV']));
        $this->assertSame('Empresa Ficticia SA de CV · rep. Persona Ficticia', RentaResumen::inquilino($r));
    }

    public function test_pantalla_sin_style_anidado_y_plantillas_solo_de_arrendamiento(): void
    {
        $vista = file_get_contents(resource_path('views/rentals/show.blade.php'));
        $this->assertStringNotContainsString('<style>', $vista);   // el layout ya lo envuelve: anidarlo tiraba las 2 columnas
        $this->assertStringContainsString("whereIn('type', ['rental', 'renewal'])", file_get_contents(app_path('Http/Controllers/RentalProcessController.php')));
        $this->assertStringContainsString('Instalación de voz y datos', \App\Services\InventarioEntregaGeneratorService::DEFAULT_ITEMS_OFICINA);
        $this->assertStringNotContainsString('recámaras', \App\Services\InventarioEntregaGeneratorService::DEFAULT_ITEMS_OFICINA);
    }

    public function test_obligado_solidario_mas_pagares_es_una_garantia_propia(): void
    {
        $r = new RentalProcess(['guarantee_type' => 'obligado_pagares', 'obligado_required' => false]);
        $this->assertSame(TenantRoadmap::ROUTE_OBLIGADO, TenantRoadmap::route($r));
        // Es la garantía misma: el obligado se exige aunque esté marcado como exento
        $this->assertTrue(app(\App\Services\ObligadoSolidarioService::class)->isRequired($r));
        // Póliza exentada sigue sin exigirlo
        $this->assertFalse(app(\App\Services\ObligadoSolidarioService::class)->isRequired(new RentalProcess(['guarantee_type' => 'poliza_juridica', 'obligado_required' => false])));
        $this->assertArrayHasKey('obligado_pagares', RentalProcess::GUARANTEE_TYPES);
        $this->assertStringContainsString("'obligado_pagares'", file_get_contents(app_path('Services/PagaresGeneratorService.php')));
    }

    public function test_se_puede_quitar_o_mover_al_co_arrendatario(): void
    {
        $rutas = file_get_contents(base_path('routes/web.php'));
        $this->assertStringContainsString("name('rentals.co-tenant.remove')", $rutas);
        $this->assertStringContainsString("name('rentals.co-tenant.to-obligado')", $rutas);
        $ctrl = file_get_contents(app_path('Http/Controllers/RentalProcessController.php'));
        // Solo desvincula: nunca borra la ficha de la persona
        $cuerpo = substr($ctrl, strpos($ctrl, 'function removeCoTenant'), 700);
        $this->assertStringContainsString("'co_tenant_client_id' => null", $cuerpo);
        $this->assertStringNotContainsString('->delete()', $cuerpo);
    }

    public function test_obligado_y_co_arrendatario_tienen_perfil_propio(): void
    {
        $c = new Client(['lead_source' => 'obligado_solidario']);
        $this->assertTrue($c->esTercero());
        $this->assertSame('Obligado solidario', \App\Support\ClienteResumen::queEs($c));
        $this->assertFalse((new Client(['lead_source' => 'obligado_solidario', 'interest_types' => ['compra']]))->esTercero());
        // Registro: ya no descarta el correo en silencio; reutiliza la ficha existente (asesor) o avisa
        foreach (['ObligadoSolidarioService', 'CoTenantService'] as $svc) {
            $code = file_get_contents(app_path("Services/{$svc}.php"));
            $this->assertStringContainsString('public ?string $aviso', $code);
            $this->assertStringContainsString("se ligó esa misma ficha", $code);
        }
    }
}
