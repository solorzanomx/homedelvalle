<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Deal;
use App\Models\Operation;
use App\Models\Property;
use App\Models\PurchaseOffer;
use App\Models\User;
use App\Services\PurchaseOfferGeneratorService;
use App\Support\PortalOferta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Oferta de compra desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md). Datos ficticios.
 * Esquema mínimo propio (el migrate completo no corre en SQLite, igual que otros tests del proyecto).
 */
class OfertaDesdePortalTest extends TestCase
{
    private Operation $op;
    private Client $a;
    private Client $b;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->boolean('is_active')->default(true); $t->text('push_avisos')->nullable(); $t->string('password')->nullable(); $t->timestamps();
        });
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->string('first_name')->nullable(); $t->string('last_name_paterno')->nullable();
            $t->string('last_name_materno')->nullable(); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('assigned_user_id')->nullable();
            $t->text('interest_types')->nullable(); $t->timestamps();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->decimal('price', 14, 2)->default(0); $t->string('colony')->nullable(); $t->unsignedBigInteger('client_id')->nullable(); $t->timestamps();
        });
        Schema::create('operations', function (Blueprint $t) {
            $t->id(); $t->string('type'); $t->string('stage')->nullable(); $t->string('phase')->nullable(); $t->string('status')->default('active');
            $t->unsignedBigInteger('property_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('secondary_client_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->decimal('amount', 14, 2)->nullable(); $t->timestamps();
        });
        Schema::create('deals', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->unsignedBigInteger('client_id'); $t->string('stage')->default('lead');
            $t->boolean('oferta_portal')->default(false); $t->timestamps();
        });
        Schema::create('purchase_offers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('operation_id'); $t->unsignedBigInteger('client_id')->nullable(); $t->decimal('precio_ofertado', 14, 2);
            $t->decimal('monto_apartado', 14, 2)->nullable(); $t->decimal('pago_firma_contrato', 14, 2)->nullable(); $t->decimal('pago_firma_escritura', 14, 2)->nullable();
            $t->string('forma_pago')->nullable(); $t->unsignedSmallInteger('vigencia_dias')->default(8); $t->text('comentarios')->nullable(); $t->string('status')->default('pending');
            $t->timestamp('offered_at')->nullable(); $t->string('last_pdf_path')->nullable(); $t->boolean('revision_digital')->default(false); $t->unsignedSmallInteger('plazo_revision_dias')->nullable();
            $t->string('origen', 10)->default('crm'); $t->timestamp('confirmada_at')->nullable(); $t->string('confirmada_ip', 45)->nullable(); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type'); $t->string('title'); $t->text('body')->nullable(); $t->text('data')->nullable(); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) { $t->id(); $t->boolean('clausulas_revision_validadas')->default(false); $t->timestamps(); });

        // El PDF real usa Chrome (Browsershot): aquí solo un archivo de mentira
        $this->app->instance(PurchaseOfferGeneratorService::class, new class extends PurchaseOfferGeneratorService {
            public function registrar(PurchaseOffer $offer, ?int $uploadedBy): string
            {
                $p = sys_get_temp_dir() . '/oferta-test-' . $offer->id . '.pdf';
                file_put_contents($p, '%PDF-1.4 prueba');
                $offer->update(['last_pdf_path' => $p]);

                return $p;
            }
        });

        Model::withoutEvents(function () {
            $asesor = User::create(['name' => 'Asesora', 'email' => 'asesora@test.local', 'role' => 'broker']);
            $dueno = Client::create(['name' => 'Dueño Prueba']);
            $p = Property::create(['title' => 'Depa en Letrán Valle', 'price' => 5000000, 'colony' => 'Letrán Valle', 'client_id' => $dueno->id]);
            $this->op = Operation::create(['type' => 'venta', 'stage' => 'candidatos', 'status' => 'active', 'property_id' => $p->id, 'client_id' => $dueno->id, 'user_id' => $asesor->id]);
            $this->a = Client::create(['name' => 'Compradora A', 'interest_types' => ['compra']]);
            $this->b = Client::create(['name' => 'Comprador B', 'first_name' => 'Beto', 'last_name_paterno' => 'Prueba', 'interest_types' => ['compra']]);
        });
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['precio_ofertado' => 4800000, 'monto_apartado' => 50000, 'pago_firma_contrato' => 450000,
            'forma_pago' => 'credito_bancario', 'vigencia_dias' => 15, 'first_name' => 'Ana', 'last_name_paterno' => 'Ficticia', 'confirmo' => '1'];
    }

    private function crear(Client $c, array $d = []): PurchaseOffer
    {
        return Model::withoutEvents(fn () => PortalOferta::crear($this->op, $c, $this->datos($d), null, '127.0.0.1'));
    }

    public function test_sin_habilitar_no_ve_el_inmueble_ni_puede_ofertar(): void
    {
        $this->assertNull(PortalOferta::operacionDe($this->a));
        $this->expectException(ValidationException::class);
        $this->crear($this->a);
    }

    public function test_habilitado_ofertar_genera_la_oferta_del_portal(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $this->assertSame($this->op->id, PortalOferta::operacionDe($this->a)?->id);
        $this->assertSame('por_ofertar', PortalOferta::etapa($this->op, $this->a));

        $o = $this->crear($this->a);
        $this->assertSame('portal', $o->origen);
        $this->assertNotNull($o->confirmada_at);
        $this->assertSame($this->a->id, $o->client_id);
        $this->assertEquals(4300000, (float) $o->pago_firma_escritura);   // 4.8M − 50k − 450k
        $this->assertSame('Crédito bancario', $o->forma_pago);
        $this->assertSame('Ana', $this->a->fresh()->first_name);          // nombre legal: se llena lo vacío
        $this->assertSame('enviada', PortalOferta::etapa($this->op, $this->a));
        $this->assertSame(1, \App\Models\Notification::where('type', 'oferta_portal')->count());

        // Con una oferta en revisión no puede mandar otra
        $this->assertNotNull(PortalOferta::bloqueo($this->op, $this->a));
    }

    public function test_no_pisa_el_nombre_legal_ni_acepta_pagos_mayores_al_precio(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->b));
        $this->crear($this->b, ['first_name' => 'Otro']);
        $this->assertSame('Beto', $this->b->fresh()->first_name);

        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $this->expectException(ValidationException::class);
        $this->crear($this->a, ['monto_apartado' => 3000000, 'pago_firma_contrato' => 2000000]);
    }

    public function test_cada_comprador_ve_solo_su_estado(): void
    {
        Model::withoutEvents(function () {
            PortalOferta::habilitar($this->op, $this->a);
            PortalOferta::habilitar($this->op, $this->b);
        });
        $oa = $this->crear($this->a);
        $ob = $this->crear($this->b);
        // El dueño acepta la de B (como acceptPurchaseOffer): la de A queda rechazada
        $ob->update(['status' => 'accepted']);
        $oa->update(['status' => 'rejected']);
        Operation::withoutEvents(fn () => $this->op->update(['stage' => 'oferta_aceptada', 'secondary_client_id' => $this->b->id]));

        $this->assertSame('oferta_aceptada', PortalOferta::etapa($this->op->fresh(), $this->b));
        $this->assertSame('no_aceptada', PortalOferta::etapa($this->op->fresh(), $this->a));   // antes le salía "¡aceptada!"
        $this->assertNotNull(PortalOferta::bloqueo($this->op->fresh(), $this->a));
        $this->assertSame($oa->id, PortalOferta::ofertaDe($this->op, $this->a)->id);
    }

    public function test_rutas_y_pantallas(): void
    {
        $portal = file_get_contents(base_path('routes/portal.php'));
        $this->assertStringContainsString("name('mi-compra.ofertar')", $portal);
        $ctl = file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php'));
        // El PDF solo se entrega a su dueño
        $this->assertStringContainsString('(int) $offer->client_id === (int) $client->id', $ctl);
        $this->assertStringContainsString('PortalOferta::operacionDe', file_get_contents(app_path('Http/Middleware/EnsurePortalLegalAcceptance.php')));
        $this->assertStringContainsString('$portalBuyerStage', file_get_contents(resource_path('views/layouts/portal.blade.php')));
        $show = file_get_contents(resource_path('views/operations/show.blade.php'));
        $this->assertStringContainsString("route('operations.oferta-portal.habilitar'", $show);
        $this->assertStringContainsString("oferta-compra.imprimible", $show);
        // Un solo camino para generar y adjuntar la oferta (CRM y Portal)
        $this->assertStringContainsString('$generator->registrar($offer', file_get_contents(app_path('Http/Controllers/OperationController.php')));
    }
}
