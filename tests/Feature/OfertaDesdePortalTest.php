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
            $t->unsignedBigInteger('user_id')->nullable(); $t->decimal('amount', 14, 2)->nullable(); $t->date('expected_close_date')->nullable(); $t->timestamps();
        });
        Schema::create('deals', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->unsignedBigInteger('client_id'); $t->string('stage')->default('lead');
            $t->boolean('oferta_portal')->default(false); $t->timestamp('oferta_portal_quitada_at')->nullable(); $t->timestamps();
        });
        Schema::create('interactions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable(); $t->string('type');
            $t->timestamp('scheduled_at')->nullable(); $t->string('outcome')->nullable(); $t->string('visitor_reaction')->nullable(); $t->timestamps();
        });
        Schema::create('purchase_offers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('operation_id'); $t->unsignedBigInteger('client_id')->nullable(); $t->decimal('precio_ofertado', 14, 2);
            $t->decimal('monto_apartado', 14, 2)->nullable(); $t->decimal('pago_firma_contrato', 14, 2)->nullable(); $t->decimal('pago_firma_escritura', 14, 2)->nullable();
            $t->string('forma_pago')->nullable(); $t->unsignedSmallInteger('vigencia_dias')->default(8); $t->text('comentarios')->nullable(); $t->string('status')->default('pending');
            $t->timestamp('offered_at')->nullable(); $t->string('sala_token')->nullable(); $t->timestamp('sala_abierta_at')->nullable(); $t->timestamp('sala_expira_at')->nullable(); $t->string('last_pdf_path')->nullable(); $t->boolean('revision_digital')->default(false); $t->unsignedSmallInteger('plazo_revision_dias')->nullable();
            $t->string('origen', 10)->default('crm'); $t->string('hecha_por')->nullable(); $t->timestamp('confirmada_at')->nullable(); $t->string('confirmada_ip', 45)->nullable(); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type'); $t->string('title'); $t->text('body')->nullable(); $t->text('data')->nullable(); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('operation_id')->nullable(); $t->string('category');
            $t->string('status')->default('pending'); $t->string('file_path')->nullable(); $t->timestamps();
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable();
            $t->string('title'); $t->text('description')->nullable(); $t->string('priority')->nullable(); $t->string('status')->default('pending');
            $t->date('due_date')->nullable(); $t->string('source')->nullable(); $t->timestamps();
        });
        Schema::create('compra_acompanantes', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('acompanante_id'); $t->unsignedBigInteger('comprador_id'); $t->string('relacion')->nullable();
            $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
        });
        Schema::table('clients', function (Blueprint $t) { $t->string('phone')->nullable(); $t->string('whatsapp')->nullable(); $t->string('lead_source')->nullable(); });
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

    private function ine(Client $c, string $status = 'pending'): void
    {
        Model::withoutEvents(fn () => \App\Models\Document::create(['client_id' => $c->id, 'category' => 'ine_ambas', 'status' => $status, 'file_path' => 'x']));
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

    /** 2026-12-08: quien ya visitó el inmueble entra a su Portal y oferta, sin esperar a que lo habiliten. */
    public function test_quien_ya_visito_puede_ofertar_salvo_que_no_le_gusto_o_se_le_quito(): void
    {
        $visita = fn (Client $c, array $x = []) => \Illuminate\Support\Facades\DB::table('interactions')->insert($x + [
            'client_id' => $c->id, 'property_id' => $this->op->property_id, 'type' => 'visit', 'scheduled_at' => now()->subDays(2), 'created_at' => now(), 'updated_at' => now()]);

        $visita($this->a);
        $this->assertSame($this->op->id, PortalOferta::operacionDe($this->a)?->id);
        $this->assertTrue(PortalOferta::compradores($this->op)->contains('id', $this->a->id));

        $visita($this->b, ['visitor_reaction' => 'disliked']);
        $this->assertNull(PortalOferta::operacionDe($this->b));

        // Visita futura o cancelada: todavía no
        $c = Model::withoutEvents(fn () => Client::create(['name' => 'C', 'interest_types' => ['compra']]));
        $visita($c, ['scheduled_at' => now()->addDay()]);
        $this->assertNull(PortalOferta::operacionDe($c));

        // El asesor le quita el acceso: la visita ya no lo vuelve a habilitar
        Model::withoutEvents(fn () => PortalOferta::quitar($this->op, $this->a));
        $this->assertNull(PortalOferta::operacionDe($this->a));
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $this->assertSame($this->op->id, PortalOferta::operacionDe($this->a)?->id);
    }

    /** 2026-12-08: "si la generas y te equivocas no puedes regresar". */
    public function test_corregir_anula_la_oferta_y_precarga_la_nueva(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $this->ine($this->a);
        $o = $this->crear($this->a, ['forma_pago' => 'credito_bancario', 'monto_contado' => 3300000, 'monto_credito' => 1500000, 'forma_pago_detalle' => 'BBVA']);
        $this->assertTrue(PortalOferta::puedeCorregir($o));

        $datos = Model::withoutEvents(fn () => PortalOferta::corregir($o));
        $this->assertSame('corregida', $o->fresh()->status);
        $this->assertSame('4,800,000', $datos['precio_ofertado']);
        $this->assertSame('credito_bancario', $datos['forma_pago']);
        $this->assertSame('3,300,000', $datos['monto_contado']);
        $this->assertSame('1,500,000', $datos['monto_credito']);
        $this->assertSame('BBVA', $datos['forma_pago_detalle']);
        // Vuelve a "haz tu propuesta" y puede generar la corregida; la anterior no se borra
        $this->assertSame('por_ofertar', PortalOferta::etapa($this->op, $this->a));
        $this->assertNull(PortalOferta::bloqueo($this->op, $this->a));
        $nueva = $this->crear($this->a, ['precio_ofertado' => 4700000]);
        $this->assertSame($nueva->id, PortalOferta::ofertaDe($this->op, $this->a)->id);
        $this->assertSame(2, PurchaseOffer::count());

        // Aceptada ya no se corrige
        Model::withoutEvents(fn () => $nueva->update(['status' => 'accepted']));
        $this->assertFalse(PortalOferta::puedeCorregir($nueva->fresh()));
    }

    public function test_habilitado_ofertar_genera_la_oferta_del_portal(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        // Sin identificación no puede ofertar (paso 1 obligatorio)
        $this->assertStringContainsString('identifícate', PortalOferta::bloqueo($this->op, $this->a));
        $this->ine($this->a);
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
        $this->ine($this->a); $this->ine($this->b);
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
        $this->ine($this->a); $this->ine($this->b);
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

        // Camino: el que no ganó se detiene en "Respuesta"; el que ganó sigue al apartado
        $ca = \App\Support\CaminoComprador::para($this->a, $this->op->fresh(), $oa->fresh(), 'no_aceptada');
        $this->assertSame('respuesta', $ca['actual']);
        $this->assertNull(collect($ca['pasos'])->firstWhere('key', 'apartado'));   // del apartado en adelante solo si ganó
        $cb = \App\Support\CaminoComprador::para($this->b, $this->op->fresh(), $ob->fresh(), 'oferta_aceptada');
        $this->assertSame('apartado', $cb['actual']);
    }

    public function test_camino_identificate_primero_y_pago_recomendado(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $c = \App\Support\CaminoComprador::para($this->a, $this->op, null, 'por_ofertar');
        $this->assertSame('identificacion', $c['actual']);
        $this->assertSame('bloqueado', collect($c['pasos'])->firstWhere('key', 'propuesta')['estado']);
        $this->ine($this->a);
        $c = \App\Support\CaminoComprador::para($this->a, $this->op, null, 'por_ofertar');
        $this->assertSame('propuesta', $c['actual']);   // después de la INE sigue la propuesta
        $this->assertSame(['identificacion', 'propuesta'], array_column($c['pasos'], 'key'));   // al entrar: solo dos pasos
        $this->assertSame('ahora', collect($c['pasos'])->firstWhere('key', 'propuesta')['estado']);
        $this->assertNull(PortalOferta::bloqueo($this->op, $this->a));
        $this->assertSame(['id' => 'revision', 'fondos' => null], PortalOferta::respaldo($this->a));
    }

    public function test_extranjera_se_identifica_con_tarjeta_de_residente(): void
    {
        Model::withoutEvents(fn () => \App\Models\Document::create(['client_id' => $this->b->id, 'category' => 'documento_migratorio', 'status' => 'pending', 'file_path' => 'x']));
        $this->assertSame('revision', \App\Support\CaminoComprador::identificacion($this->b));
    }

    public function test_en_la_vista_previa_nadie_acepta_por_el_cliente(): void
    {
        $this->assertStringContainsString("session('impersonating_as')", file_get_contents(app_path('Http/Controllers/Portal/PortalLegalController.php')));
        $this->assertStringContainsString("session('impersonating_as')", file_get_contents(app_path('Http/Middleware/EnsurePortalLegalAcceptance.php')));
        $this->assertStringNotContainsString('LegalAcceptance::where', file_get_contents(app_path('Services/ClientPortalService.php')));
        // 2026-12-08: el asesor puede VER el paso 2 en la vista previa, pero ni generar ni corregir la oferta del cliente
        $ctrl = file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php'));
        $this->assertSame(2, substr_count($ctrl, "session('impersonating_as')"));
        $this->assertStringContainsString('$verPaso2', file_get_contents(resource_path('views/portal/mi-compra.blade.php')));
    }

    public function test_confirmar_la_oferta_que_lleno_el_asesor(): void
    {
        $o = Model::withoutEvents(fn () => PurchaseOffer::create(['operation_id' => $this->op->id, 'client_id' => $this->a->id, 'precio_ofertado' => 4900000,
            'vigencia_dias' => 8, 'offered_at' => now(), 'origen' => 'crm']));
        $url = PortalOferta::urlConfirmar($o);
        $this->assertStringContainsString('signature=', $url);
        Model::withoutEvents(fn () => PortalOferta::confirmar($o, '127.0.0.1'));
        $this->assertNotNull($o->fresh()->confirmada_at);
        $this->assertSame(1, \App\Models\Notification::where('type', 'oferta_portal')->count());
        // La ruta pública exige firma
        $this->assertStringContainsString("'signed'", file_get_contents(base_path('routes/web.php')));
    }

    public function test_papa_ayuda_y_la_hija_confirma(): void
    {
        Model::withoutEvents(fn () => PortalOferta::habilitar($this->op, $this->a));
        $papa = Model::withoutEvents(fn () => PortalOferta::agregarAcompanante($this->a, ['name' => 'Papá Ficticio', 'email' => 'papa@test.local', 'relacion' => 'papa_mama'], null));
        $this->assertTrue($papa->esTercero());                                  // fuera de "Todos" los clientes
        $this->assertSame($this->a->id, PortalOferta::acompanaA($papa)->id);
        $this->assertSame($this->op->id, PortalOferta::operacionDe($papa)->id); // ve la operación de su hija

        // Su comprobante de fondos cuenta para la hija (él paga); su INE no la identifica a ella
        Model::withoutEvents(fn () => \App\Models\Document::create(['client_id' => $papa->id, 'category' => 'estado_cuenta', 'status' => 'pending', 'file_path' => 'x']));
        $this->assertSame('revision', PortalOferta::respaldo($this->a)['fondos']);
        $this->assertNull(PortalOferta::respaldo($this->a)['id']);

        // Llena la propuesta A NOMBRE de la hija: queda por confirmar
        $this->ine($this->a);
        $o = Model::withoutEvents(fn () => PortalOferta::crear($this->op, $this->a, $this->datos(), null, '127.0.0.1', $papa));
        $this->assertSame($this->a->id, $o->client_id);
        $this->assertSame('familiar', $o->origen);
        $this->assertTrue($o->por_confirmar);
        $this->assertStringContainsString('Papá Ficticio (papá / mamá)', $o->hecha_por);
        Model::withoutEvents(fn () => PortalOferta::confirmar($o, '127.0.0.1'));
        $this->assertFalse($o->fresh()->por_confirmar);

        // Solo la hija confirma; el cargador deja al papá subir a nombre de ella
        $ctl = file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php'));
        $this->assertStringContainsString('(int) $offer->client_id === (int) $client->id && $offer->status', $ctl);
        $this->assertStringContainsString('CompraAcompanante::where(\'acompanante_id\', $me->id)', file_get_contents(app_path('Livewire/Portal/DocumentUploader.php')));
        // Mismo correo = mismo cliente (no se duplica)
        $otra = Model::withoutEvents(fn () => PortalOferta::agregarAcompanante($this->b, ['name' => 'Otro nombre', 'email' => 'papa@test.local'], null));
        $this->assertSame($papa->id, $otra->id);
    }

    public function test_la_carta_oferta_no_muestra_el_nombre_del_propietario(): void
    {
        // El comprador recibe la carta; la identidad del dueño queda bajo custodia de Home del Valle (2026-12-07)
        $this->assertStringNotContainsString('{{ $sellerName }}', file_get_contents(resource_path('views/pdf/oferta-compra.blade.php')));
    }

    public function test_rutas_y_pantallas(): void
    {
        // Con una compra en curso, su inicio es ese proceso: sin "otros inmuebles que te pueden interesar"
        $this->assertStringContainsString("return redirect()->route('portal.mi-compra');", file_get_contents(app_path('Http/Controllers/Portal/PortalDashboardController.php')));
        $this->assertStringContainsString('$compraEnCurso', file_get_contents(resource_path('views/layouts/portal.blade.php')));
        // El expediente (checklist de la notaría) no se le muestra al comprador antes de que acepten su propuesta
        $this->assertStringContainsString('$compradorAntesDeAceptar', file_get_contents(resource_path('views/layouts/portal.blade.php')));
        $this->assertStringContainsString('No necesitas llenar nada de esto ahora', file_get_contents(resource_path('views/portal/expediente.blade.php')));
        $portal = file_get_contents(base_path('routes/portal.php'));
        $this->assertStringContainsString("name('mi-compra.ofertar')", $portal);
        $ctl = file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php'));
        // El PDF solo se entrega a su dueño
        $this->assertStringContainsString('(int) $offer->client_id === (int) $client->id', $ctl);
        $this->assertStringContainsString('PortalOferta::operacionDe', file_get_contents(app_path('Http/Middleware/EnsurePortalLegalAcceptance.php')));
        $this->assertStringContainsString('$portalBuyerStage', file_get_contents(resource_path('views/layouts/portal.blade.php')));
        // Inmueble en venta sin operación: botón en su ficha para crearla (nunca duplica una activa)
        $this->assertStringContainsString("properties.operacion-venta.store", file_get_contents(resource_path('views/properties/show.blade.php')));
        $this->assertStringContainsString("where('status', 'active')->first()", file_get_contents(app_path('Http/Controllers/OfertaPortalController.php')));
        $show = file_get_contents(resource_path('views/operations/show.blade.php'));
        $this->assertStringContainsString("route('operations.oferta-portal.habilitar'", $show);
        $this->assertStringContainsString("oferta-compra.imprimible", $show);
        // Un solo camino para generar y adjuntar la oferta (CRM y Portal)
        $this->assertStringContainsString('$generator->registrar($offer', file_get_contents(app_path('Http/Controllers/OperationController.php')));
    }
}
