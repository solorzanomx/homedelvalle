<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Property;
use App\Models\PropertySendRecipient;
use App\Models\Task;
use App\Models\User;
use App\Services\InteresadosService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * "Enviar a interesados" (2026-11-30, docs/funcionalidades/enviar-a-interesados.md). Datos ficticios.
 * Esquema mínimo propio (el migrate completo no corre en SQLite, igual que otros tests del proyecto).
 */
class EnviarAInteresadosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->string('phone')->nullable(); $t->string('password')->nullable(); $t->timestamps();
        });
        Schema::create('market_colonias', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); $t->timestamps(); });
        Schema::create('properties', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->decimal('price', 14, 2)->default(0); $t->string('city')->nullable(); $t->string('colony')->nullable();
            $t->integer('bedrooms')->nullable(); $t->integer('bathrooms')->nullable(); $t->string('photo')->nullable(); $t->string('status')->default('available'); $t->timestamp('available_since')->nullable();
            $t->string('property_type')->nullable(); $t->string('operation_type')->default('sale'); $t->string('currency')->default('MXN');
            $t->decimal('monthly_rent_price', 14, 2)->nullable(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('broker_id')->nullable();
            $t->unsignedBigInteger('market_colonia_id')->nullable(); $t->string('easybroker_id')->nullable(); $t->decimal('area', 10, 2)->nullable();
            $t->decimal('construction_area', 10, 2)->nullable(); $t->integer('parking')->nullable(); $t->timestamps();
        });
        Schema::create('property_photos', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('property_id'); $t->string('path'); $t->boolean('is_primary')->default(false); $t->integer('sort_order')->default(0); $t->timestamps(); });
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->string('phone')->nullable(); $t->string('whatsapp')->nullable();
            $t->decimal('budget_min', 14, 2)->nullable(); $t->decimal('budget_max', 14, 2)->nullable(); $t->string('property_type')->nullable();
            $t->string('client_type')->nullable(); $t->text('interest_types')->nullable(); $t->string('lead_source')->nullable();
            $t->string('lead_temperature')->nullable(); $t->string('zone_of_interest')->nullable(); $t->unsignedBigInteger('assigned_user_id')->nullable(); $t->timestamps();
        });
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id(); $t->string('form_type'); $t->string('source_page')->nullable(); $t->string('full_name'); $t->string('email')->nullable(); $t->string('phone')->nullable();
            $t->text('payload')->nullable(); $t->string('status')->default('new'); $t->string('client_type')->nullable(); $t->string('lead_temperature')->default('warm');
            $t->decimal('budget_min', 14, 2)->nullable(); $t->decimal('budget_max', 14, 2)->nullable(); $t->string('property_type')->nullable();
            $t->text('interest_types')->nullable(); $t->string('utm_source')->nullable(); $t->unsignedBigInteger('client_id')->nullable();
            $t->unsignedBigInteger('assigned_to')->nullable(); $t->string('lost_reason')->nullable(); $t->string('zona')->nullable(); $t->timestamp('contacted_at')->nullable(); $t->timestamp('next_follow_up_at')->nullable(); $t->timestamp('nutricion_desde')->nullable(); $t->timestamps();
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('channel')->nullable();
            $t->string('direction')->nullable(); $t->string('subject')->nullable(); $t->text('body')->nullable(); $t->string('status')->nullable();
            $t->string('external_id')->nullable(); $t->timestamp('sent_at')->nullable(); $t->timestamp('clicked_at')->nullable(); $t->timestamp('opened_at')->nullable();
            $t->integer('click_count')->default(0); $t->integer('open_count')->default(0); $t->text('metadata')->nullable(); $t->string('trackable_type')->nullable(); $t->unsignedBigInteger('trackable_id')->nullable(); $t->timestamps();
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable();
            $t->string('title'); $t->text('description')->nullable(); $t->string('priority')->nullable(); $t->string('status')->nullable(); $t->date('due_date')->nullable(); $t->string('source')->nullable(); $t->timestamps();
        });
        Schema::create('interactions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('form_submission_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->string('type')->nullable(); $t->text('description')->nullable(); $t->string('outcome')->nullable(); $t->timestamps();
        });
        Schema::create('inmueble_rechazos', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id')->nullable(); $t->unsignedBigInteger('form_submission_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable();
            $t->string('inmueble_texto')->nullable(); $t->decimal('precio', 14, 2)->nullable(); $t->string('colonia')->nullable(); $t->string('motivo', 30); $t->string('nota', 500)->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->timestamps();
        });
        Schema::create('operations', function (Blueprint $t) {
            $t->id(); $t->string('type'); $t->string('stage')->nullable(); $t->string('phase')->nullable(); $t->string('target_type')->nullable();
            $t->string('status')->default('active'); $t->unsignedBigInteger('property_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('form_submission_id')->nullable(); $t->decimal('amount', 14, 2)->nullable();
            $t->string('currency')->nullable(); $t->text('notes')->nullable(); $t->timestamp('cancelled_at')->nullable(); $t->timestamps();
        });
        (require database_path('migrations/2026_11_30_100000_interesados_y_permisos_contacto.php'))->up();
        (require database_path('migrations/2026_11_30_130000_cartera_invitaciones.php'))->up();
    }

    private function depa(): Property
    {
        return Property::create(['title' => 'Departamento ficticio con balcón', 'price' => 4400000, 'property_type' => 'Apartment', 'operation_type' => 'sale', 'colony' => 'Del Valle Centro']);
    }

    private function lead(array $a): FormSubmission
    {
        return FormSubmission::withoutEvents(fn () => FormSubmission::create($a + ['form_type' => 'inmuebles24', 'full_name' => 'Persona Ficticia', 'phone' => 'sin teléfono', 'utm_source' => 'inmuebles24']));
    }

    public function test_cruce_por_presupuesto_o_por_el_inmueble_que_consulto(): void
    {
        $p = $this->depa();
        $estimado = $this->lead(['full_name' => 'Ana Ficticia', 'email' => 'ana@example.com', 'client_type' => 'buyer',
            'payload' => ['precio' => 'MN 4.200.000', 'tipo_propiedad' => 'Departamento', 'tipo_operacion' => 'Venta']]);
        $declarado = $this->lead(['full_name' => 'Beto Ficticio', 'email' => 'beto@example.com', 'client_type' => 'buyer', 'budget_min' => 4000000, 'budget_max' => 5000000]);
        $this->lead(['full_name' => 'Caro Cara', 'email' => 'caro@example.com', 'client_type' => 'buyer', 'payload' => ['precio' => 'MN 9.500.000']]);       // fuera de rango
        $this->lead(['full_name' => 'Dani Renta', 'email' => 'dani@example.com', 'client_type' => 'renter', 'budget_max' => 4400000]);                        // busca rentar
        $this->lead(['full_name' => 'Eva Casa', 'email' => 'eva@example.com', 'client_type' => 'buyer', 'property_type' => 'Casa', 'budget_max' => 4500000]); // otro tipo
        $soloWa = $this->lead(['full_name' => 'Fer Sin Correo', 'email' => 'i24-1@sin-correo.inmuebles24', 'phone' => '55 1234 5678', 'client_type' => 'buyer', 'budget_max' => 4400000]);
        // Cliente con el mismo correo que el lead estimado: sale una sola vez (como cliente)
        Client::create(['name' => 'Ana Ficticia', 'email' => 'ANA@example.com', 'client_type' => 'buyer', 'budget_min' => 4000000, 'budget_max' => 4600000]);

        $c = collect((new InteresadosService)->candidatos($p))->keyBy('nombre');

        $this->assertEqualsCanonicalizing(['Ana Ficticia', 'Beto Ficticio', 'Fer Sin Correo'], $c->keys()->all());
        $this->assertSame('client', $c['Ana Ficticia']['tipo']);
        $this->assertStringContainsString('Su presupuesto', $c['Beto Ficticio']['motivos'][0]);
        $this->assertFalse($c['Fer Sin Correo']['puede_email']);   // correo de relleno del portal
        $this->assertTrue($c['Fer Sin Correo']['puede_wa']);

        // Sin el cliente, el lead entra por el inmueble que consultó (rango estimado)
        Client::query()->delete();
        $c = collect((new InteresadosService)->candidatos($p))->keyBy('nombre');
        $this->assertStringContainsString('rango estimado', $c['Ana Ficticia']['motivos'][0]);
        $this->assertSame('lead:' . $estimado->id, $c['Ana Ficticia']['key']);
    }

    public function test_no_se_repite_y_respeta_bajas_y_rebotes(): void
    {
        $p = $this->depa();
        $user = User::forceCreate(['name' => 'Asesor Ficticio', 'email' => 'asesor@example.com']);
        $l = $this->lead(['email' => 'gina@example.com', 'phone' => '5512345678', 'client_type' => 'buyer', 'budget_max' => 4400000]);
        $svc = new InteresadosService;

        $envio = $svc->enviar($p, $user, ['lead:' . $l->id, 'lead:99999'], 'Asunto', 'Hola', false);   // id inventado: se ignora
        $this->assertSame(1, $envio->recipients()->count());
        $r = $envio->recipients()->first();
        $this->assertSame('no_elegido', $r->email_status);
        $this->assertSame('5512345678', $r->phone);

        $fila = collect($svc->candidatos($p))->firstWhere('key', 'lead:' . $l->id);
        $this->assertStringStartsWith('Ya lo recibió', $fila['excluido']);

        // Otro inmueble: correo rebotado → solo WhatsApp; baja → no se le manda
        $p2 = Property::create(['title' => 'Otro depa ficticio', 'price' => 4300000, 'property_type' => 'Apartment', 'operation_type' => 'sale']);
        ContactConsent::registrar('email', 'bounced', 'gina@example.com', null, 'rebote');
        $fila = collect($svc->candidatos($p2))->firstWhere('key', 'lead:' . $l->id);
        $this->assertNull($fila['excluido']);
        $this->assertFalse($fila['puede_email']);
        $this->assertTrue($fila['puede_wa']);

        $svc->baja($r);
        $fila = collect($svc->candidatos($p2))->firstWhere('key', 'lead:' . $l->id);
        $this->assertSame('Se dio de baja', $fila['excluido']);
    }

    public function test_clic_calienta_y_crea_tarea_una_sola_vez(): void
    {
        $p = $this->depa();
        $user = User::forceCreate(['name' => 'Asesor Ficticio', 'email' => 'asesor@example.com']);
        $l = $this->lead(['email' => 'hugo@example.com', 'client_type' => 'buyer', 'budget_max' => 4400000, 'lead_temperature' => 'cold']);
        $svc = new InteresadosService;
        $r = $svc->enviar($p, $user, ['lead:' . $l->id], 'Asunto', null, false)->recipients()->first();

        $svc->registrarClic($r, 'mail');
        $svc->registrarClic($r->fresh(), 'mail');

        $this->assertSame('hot', $l->fresh()->lead_temperature);
        $this->assertSame(1, Task::where('source', 'interesados')->count());
        $this->assertSame($user->id, Task::first()->user_id);   // sin responsable asignado: quien hizo el envío
        $this->assertSame('correo', $r->fresh()->clicked_via);
        $this->assertStringContainsString('/i/' . $r->token, $svc->mensajeWhatsApp($r, $user));
    }

    public function test_reglas_que_no_deben_romperse(): void
    {
        // Un GET nunca da de baja (los antivirus de correo abren las ligas solos)
        $c = file_get_contents(app_path('Http/Controllers/InteresadoPublicoController.php'));
        $get = substr($c, strpos($c, 'public function baja('), 250);
        $this->assertStringNotContainsString('->baja(', $get);
        // El correo pasa por EmailService (candado del modo prueba) y nunca muestra el número exterior
        $this->assertStringContainsString('app(EmailService::class)->send(', file_get_contents(app_path('Services/InteresadosService.php')));
        $this->assertStringNotContainsString('->address', file_get_contents(resource_path('views/emails/interesados.blade.php')));
        $this->assertSame('depa', InteresadosService::familia('Departamento'));
        $this->assertSame('casa', InteresadosService::familia('CondoHouse'));
        $this->assertSame(4200000.0, InteresadosService::montoDeTexto('MN 4.200.000'));
        $this->assertSame(4200000.0, InteresadosService::montoDeTexto('$4,200,000.00'));
        $this->assertSame('5512345678', ContactConsent::telefono('+52 1 55 1234 5678'));
    }

    /** Vender Fase 2 (docs/funcionalidades/vender-fase2.md): del comprador a los inmuebles, con la misma regla. */
    public function test_inmuebles_que_le_cuadran_a_un_comprador(): void
    {
        $p = $this->depa();   // $4.4M depa, sin publicar como 'available'
        $p->update(['status' => 'available']);
        Property::create(['title' => 'Casa ficticia', 'price' => 4300000, 'property_type' => 'House', 'operation_type' => 'sale', 'status' => 'available']);
        Property::create(['title' => 'Depa caro ficticio', 'price' => 9000000, 'property_type' => 'Apartment', 'operation_type' => 'sale', 'status' => 'available']);
        Property::create(['title' => 'Depa vendido ficticio', 'price' => 4400000, 'property_type' => 'Apartment', 'operation_type' => 'sale', 'status' => 'sold']);

        // Sin presupuesto: se estima con el inmueble que consultó en su lead
        $c = Client::create(['name' => 'Iván Ficticio', 'email' => 'ivan@example.com', 'phone' => '5512340000', 'client_type' => 'buyer', 'property_type' => 'Departamento']);
        $this->lead(['client_id' => $c->id, 'email' => 'ivan@example.com', 'client_type' => 'buyer', 'payload' => ['precio' => 'MN 4.500.000']]);

        $svc = new InteresadosService;
        $m = collect($svc->inmueblesPara($c));
        $this->assertSame([$p->id], $m->pluck('property.id')->all());   // ni la casa, ni el caro, ni el vendido
        $this->assertStringContainsString('estimado', $svc->rangoTexto($c));

        // Y en el otro sentido sale igual (misma regla)
        $this->assertNotNull(collect($svc->candidatos($p))->firstWhere('key', 'client:' . $c->id));

        // No le gustó por caro (2026-12-16): ya no se le ofrece ni en su lista ni al enviar a interesados, y el Portal no lo muestra
        \App\Models\InmuebleRechazo::create(['property_id' => $p->id, 'client_id' => $c->id, 'motivo' => 'precio', 'precio' => 4400000]);
        $f = collect($svc->inmueblesPara($c))->firstWhere('property.id', $p->id);
        $this->assertTrue(! $f || $f['excluido'] !== null);
        $this->assertStringContainsString('caro', (string) collect($svc->candidatos($p))->firstWhere('key', 'client:' . $c->id)['excluido']);
        \App\Models\InmuebleRechazo::query()->delete();

        // Con su búsqueda de compra con monto, ese monto manda
        $c2 = Client::create(['name' => 'Juan Ficticio', 'phone' => '5512340001', 'client_type' => 'buyer']);
        \App\Models\Operation::withoutEvents(fn () => \App\Models\Operation::create(['type' => 'comprador', 'stage' => 'contacto', 'status' => 'active', 'client_id' => $c2->id, 'amount' => 9000000]));
        $this->assertSame(['Depa caro ficticio'], collect($svc->inmueblesPara($c2))->pluck('property.title')->all());
    }

    public function test_al_convertir_un_lead_comprador_nace_su_busqueda(): void
    {
        $c = Client::create(['name' => 'Kari Ficticia', 'email' => 'kari@example.com', 'client_type' => 'buyer']);
        $l = $this->lead(['client_id' => $c->id, 'email' => 'kari@example.com', 'client_type' => 'buyer', 'payload' => ['precio' => 'MN 3.900.000']]);
        $svc = app(\App\Services\LeadConversionService::class);

        $op = \App\Models\Operation::withoutEvents(fn () => $svc->asegurarBusquedaComprador($l, $c));
        $this->assertSame('comprador', $op->type);
        $this->assertEquals(3900000, (float) $op->amount);
        $this->assertStringContainsString('estimado', $op->notes);
        // no duplica
        $this->assertSame($op->id, \App\Models\Operation::withoutEvents(fn () => $svc->asegurarBusquedaComprador($l, $c))->id);
        // un inquilino no
        $r = $this->lead(['email' => 'renta@example.com', 'client_type' => 'renter']);
        $this->assertNull($svc->asegurarBusquedaComprador($r, $c));
    }

    /** Cartera con permiso (docs/funcionalidades/cartera-con-permiso.md). */
    public function test_cartera_con_permiso(): void
    {
        $svc = app(\App\Services\CarteraService::class);
        $ok = $this->lead(['full_name' => 'Laura Ficticia', 'email' => 'laura@example.com', 'phone' => '5512341111', 'client_type' => 'buyer', 'contacted_at' => now()->subDays(2)]);
        $this->lead(['email' => 'dueno@example.com', 'form_type' => 'vendedor', 'client_type' => 'owner', 'contacted_at' => now()->subDays(2)]);   // dueño
        $this->lead(['email' => 'i24-9@sin-correo.inmuebles24', 'client_type' => 'buyer', 'contacted_at' => now()->subDays(2)]);               // sin correo real
        $this->lead(['email' => 'nuevo@example.com', 'client_type' => 'buyer', 'contacted_at' => now()]);                                       // contactado hoy
        $this->lead(['email' => 'nadie@example.com', 'client_type' => 'buyer']);                                                                // sin contactar

        $this->assertSame([$ok->id], $svc->pendientesAutomaticos()->pluck('id')->all());

        $inv = $svc->invitar($ok, null, 'whatsapp');
        $this->assertSame($inv->id, $svc->invitar($ok, null, 'whatsapp')->id);   // una vigente
        $this->assertCount(0, $svc->pendientesAutomaticos());                       // ya invitado
        $this->assertStringContainsString('/cartera/' . $inv->token, $svc->mensajeWhatsApp($inv, null));

        $svc->confirmar($inv, ['operacion' => 'comprar', 'tipo' => 'Departamento', 'desde' => '4,000,000', 'hasta' => '4,800,000', 'recamaras' => '2', 'colonias' => 'Del Valle, Narvarte', 'correo' => true, 'whatsapp' => true]);
        $l = $ok->fresh();
        $this->assertEquals(4800000, (float) $l->budget_max);
        $this->assertSame(['Del Valle', 'Narvarte'], $l->payload['busca_zonas']);
        $this->assertSame('optin', ContactConsent::estado('laura@example.com', '5512341111')['whatsapp']);

        // En "Enviar a interesados" sale primero, con su etiqueta
        $fila = collect((new InteresadosService)->candidatos($this->depa()))->firstWhere('key', 'lead:' . $ok->id);
        $this->assertSame('Pidió que le avisemos', $fila['motivos'][0]);

        // "No, gracias" = baja de los dos canales
        $svc->declinar($inv);
        $this->assertSame(['email' => 'optout', 'whatsapp' => 'optout'], ContactConsent::estado('laura@example.com', '5512341111'));

        // 2026-12-15: una invitación que el modo prueba DETUVO no cierra los 180 días
        $otro = $this->lead(['full_name' => 'Mara Ficticia', 'email' => 'mara@example.com', 'client_type' => 'buyer', 'contacted_at' => now()->subDays(2)]);
        \App\Models\CarteraInvitacion::create(['token' => 'tok-detenido', 'form_submission_id' => $otro->id, 'email' => 'mara@example.com', 'canal' => 'email', 'email_status' => 'detenido']);
        $this->assertContains($otro->id, $svc->pendientesAutomaticos()->pluck('id')->all());

        // Un GET nunca cambia nada (los antivirus abren las ligas)
        $c = file_get_contents(app_path('Http/Controllers/CarteraController.php'));
        $this->assertStringNotContainsString('confirmar', substr($c, strpos($c, 'public function show('), 300));
    }
}
