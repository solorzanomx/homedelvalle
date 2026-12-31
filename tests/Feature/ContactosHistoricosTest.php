<?php

namespace Tests\Feature;

use App\Models\ContactoHistorico;
use App\Support\ImportarContactosEasyBroker as Imp;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Contactos históricos de EasyBroker (2026-12-31). Datos inventados: el archivo real nunca va al repo. */
class ContactosHistoricosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('contactos_historicos');
        (require base_path('database/migrations/2026_12_31_150000_create_contactos_historicos.php'))->up();
        (require base_path('database/migrations/2026_12_31_160000_contactos_historicos_en_crm.php'))->up();
        (require base_path('database/migrations/2026_12_31_170000_contactos_historicos_correo.php'))->up();
        Schema::dropIfExists('contact_consents');
        Schema::create('contact_consents', fn ($t) => [$t->id(), $t->string('channel'), $t->string('status'), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('source')->nullable(), $t->timestamps()]);
    }

    private function filas(): array
    {
        $f = fn (array $x) => $x + ['nombre' => '', 'apellido' => '', 'email' => '', 'teléfono celular' => '', 'teléfono' => '', 'lista de etiquetas' => '',
            'descripción privada' => '', 'fuente' => '', 'fecha de creación' => '', 'puesto' => '', 'empresa' => ''];

        return [
            $f(['nombre' => 'Rosa', 'apellido' => 'Prueba', 'email' => 'Rosa.Prueba@Ejemplo.test', 'teléfono celular' => '(55) 1111-2222', 'lista de etiquetas' => 'propietario', 'descripción privada' => 'Casa en venta 2019', 'fecha de creación' => 43500.5]),
            $f(['nombre' => 'Rosa P.', 'teléfono' => '+52 55 1111 2222', 'lista de etiquetas' => 'arrendador', 'descripción privada' => 'Volvió a llamar']),   // repetida por teléfono
            $f(['nombre' => 'Obra Ficticia', 'email' => 'obra@ejemplo.test', 'lista de etiquetas' => 'constructor']),
            $f(['nombre' => 'Solo portal', 'email' => 'abc123@propiedades.com', 'lista de etiquetas' => 'comprador']),   // correo reenviador y sin teléfono: fuera
            $f(['nombre' => 'Nadie']),
            $f(['nombre' => 'Ana', 'email' => 'ana@ejemplo.test', 'lista de etiquetas' => 'Arrendatario', 'fecha de creación' => '2026-03-01']),
        ];
    }

    public function test_limpia_une_repetidos_y_clasifica(): void
    {
        $l = Imp::limpiar($this->filas());
        $this->assertCount(3, $l);
        $rosa = $l[0];
        $this->assertSame('propietario', $rosa['tipo']);
        $this->assertSame('rosa.prueba@ejemplo.test', $rosa['email']);
        $this->assertSame('5511112222', $rosa['telefono']);
        $this->assertStringContainsString('Volvió a llamar', $rosa['notas']);
        $this->assertSame('2019-02-04', $rosa['alta_en']);
        $this->assertSame('constructor', $l[1]['tipo']);
        $this->assertSame('inquilino', $l[2]['tipo']);
        $this->assertSame('broker', Imp::tipo('Corredor Inmobiliario'));
        $this->assertSame('otro', Imp::tipo(''));
    }

    public function test_importar_no_duplica_y_reconoce_a_la_persona(): void
    {
        $r = Imp::importar($this->filas());
        $this->assertSame(3, $r['nuevos']);
        $r = Imp::importar($this->filas());
        $this->assertSame(0, $r['nuevos']);
        $this->assertSame(3, $r['actualizados']);
        $this->assertSame(3, ContactoHistorico::count());

        $this->assertSame('propietario', ContactoHistorico::de('55-1111-2222', null)->first()->tipo);
        $this->assertSame('constructor', ContactoHistorico::de(null, ' OBRA@ejemplo.test ')->first()->tipo);
        $this->assertTrue(ContactoHistorico::de(null, null)->isEmpty());
        $this->assertTrue(ContactoHistorico::de('5599998888', 'otro@ejemplo.test')->isEmpty());
    }

    public function test_la_pantalla_es_solo_para_admins_y_la_tarjeta_va_en_las_fichas(): void
    {
        foreach (['admin.contactos-historicos.index', 'admin.contactos-historicos.importar', 'admin.contactos-historicos.revisar'] as $n) {
            $this->assertContains('admin', app('router')->getRoutes()->getByName($n)->gatherMiddleware(), $n);
        }
        $this->assertStringContainsString('_ya_lo_conociamos', file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString('_ya_lo_conociamos', file_get_contents(resource_path('views/clients/show.blade.php')));
        // Nada de esta base se manda: el importador no toca clientes ni leads
        $this->assertStringNotContainsString('Client::', file_get_contents(app_path('Support/ImportarContactosEasyBroker.php')));
        $this->assertStringNotContainsString('FormSubmission', file_get_contents(app_path('Support/ImportarContactosEasyBroker.php')));
    }

    public function test_dice_si_ya_esta_en_el_crm_y_ofrece_agregarlo(): void
    {
        foreach (['clients', 'brokers', 'form_submissions', 'developer_contacts', 'provider_contacts'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('clients', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('whatsapp')->nullable(), $t->softDeletes()]);
        Schema::create('brokers', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable()]);
        \DB::table('clients')->insert([['name' => 'Rosa Cliente', 'email' => null, 'phone' => null, 'whatsapp' => '+52 (55) 1111-2222', 'deleted_at' => null],
            ['name' => 'Borrada', 'email' => 'ana@ejemplo.test', 'phone' => null, 'whatsapp' => null, 'deleted_at' => now()]]);
        \DB::table('brokers')->insert(['name' => 'Obra Broker', 'email' => 'OBRA@ejemplo.test', 'phone' => null]);

        Imp::importar($this->filas());
        $this->assertSame(2, (new \App\Support\ContactosEnCrm)->cruzarTodos());

        $rosa = ContactoHistorico::where('telefono', '5511112222')->first();
        $this->assertTrue($rosa->esta_en_crm);
        $this->assertSame('cliente', $rosa->en_crm[0]['tipo']);
        $this->assertSame('broker', ContactoHistorico::where('email', 'obra@ejemplo.test')->first()->en_crm[0]['tipo']);
        $ana = ContactoHistorico::where('email', 'ana@ejemplo.test')->first();
        $this->assertFalse($ana->esta_en_crm, 'un cliente borrado no cuenta');

        $ligas = \App\Support\ContactosEnCrm::agregar($ana);
        $this->assertArrayHasKey('Cliente', $ligas);
        $this->assertStringContainsString('email=ana%40ejemplo.test', $ligas['Cliente']);
    }

    public function test_revisa_correos_sin_mandar_nada(): void
    {
        \DB::table('contact_consents')->insert([['channel' => 'email', 'status' => 'bounced', 'email' => 'rebote@ejemplo.test', 'created_at' => now()],
            ['channel' => 'email', 'status' => 'optout', 'email' => 'baja@ejemplo.test', 'created_at' => now()]]);
        $r = (new \App\Support\RevisarCorreos)->fijarDns(['empresa-viva.test' => true, 'empresa-cerrada.test' => false]);

        $this->assertSame(['ok', null], $r->revisar('Alguien@Gmail.com'));
        $this->assertSame(['mal_escrito', 'alguien@gmail.com'], $r->revisar('alguien@gmial.com'));
        $this->assertSame(['mal_escrito', 'otra@hotmail.com'], $r->revisar('otra@hotmal.com'));
        $this->assertSame('desechable', $r->revisar('x@mailinator.com')[0]);
        $this->assertSame('desechable', $r->revisar('no@empresa-viva.test')[0]);
        $this->assertSame('invalido', $r->revisar('sin arroba')[0]);
        $this->assertSame('sin_correo', $r->revisar(null)[0]);
        $this->assertSame('ok', $r->revisar('ventas@empresa-viva.test')[0]);
        $this->assertSame('dominio', $r->revisar('ventas@empresa-cerrada.test')[0]);
        $this->assertSame('rebote', $r->revisar('rebote@ejemplo.test')[0]);
        $this->assertSame('baja', $r->revisar('baja@ejemplo.test')[0]);
    }

    public function test_felicitacion_por_tandas_solo_a_los_que_valen(): void
    {
        Schema::dropIfExists('clients');
        Schema::create('clients', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('whatsapp')->nullable(), $t->timestamp('envios_pausados_at')->nullable()]);
        Schema::dropIfExists('envios_temporada');
        Schema::create('envios_temporada', fn ($t) => [$t->id(), $t->string('campana'), $t->string('email'), $t->string('tipo'), $t->string('estado'), $t->string('error')->nullable(), $t->timestamps()]);
        $mk = fn ($h, $tipo, $email, $estado = 'ok', $crm = false, $alta = '2020-01-01') => ContactoHistorico::create(['huella' => $h, 'tipo' => $tipo, 'nombre' => 'Persona ' . $h,
            'email' => $email, 'email_estado' => $estado, 'esta_en_crm' => $crm, 'alta_en' => $alta]);
        $mk('a', 'constructor', 'a@ejemplo.test', 'ok', false, '2024-01-01');
        $mk('b', 'propietario', 'b@ejemplo.test');
        $mk('c', 'inquilino', 'c@ejemplo.test');                 // inquilino viejo: no
        $mk('d', 'broker', 'd@ejemplo.test', 'dominio');          // correo muerto: no
        $mk('e', 'proveedor', 'e@ejemplo.test', 'ok', true);      // ya está en el CRM: no

        $this->assertSame(['a', 'b'], \App\Support\FelicitacionHistoricos::pendientes()->pluck('huella')->all());

        $mail = \Mockery::mock(\App\Services\EmailService::class);
        $mail->shouldReceive('send')->once()->withArgs(fn ($to, $asunto, $html) => $to === 'a@ejemplo.test' && str_contains($html, 'terreno'))->andReturn(true);
        $n = \App\Support\FelicitacionHistoricos::tanda(1, $mail, null, 0);
        $this->assertSame(1, $n['enviado']);
        $this->assertNotNull(ContactoHistorico::where('huella', 'a')->first()->felicitado_at);
        $this->assertSame(['b'], \App\Support\FelicitacionHistoricos::pendientes()->pluck('huella')->all(), 'no repite al ya felicitado');

        // b se dio de alta como cliente HOY (el cruce nocturno aún no corre): la tanda no le escribe
        \DB::table('clients')->insert(['email' => 'B@ejemplo.test']);
        $mail2 = \Mockery::mock(\App\Services\EmailService::class);
        $mail2->shouldNotReceive('send');
        $n = \App\Support\FelicitacionHistoricos::tanda(5, $mail2, null, 0);
        $this->assertSame(1, $n['ya_en_crm']);
        $this->assertSame(0, $n['enviado']);
        $this->assertTrue(ContactoHistorico::where('huella', 'b')->first()->esta_en_crm);

        $html = \App\Support\FelicitacionHistoricos::html(ContactoHistorico::where('huella', 'b')->first());
        foreach (['no dudes', 'espero que estés bien', 'Hola, soy'] as $prohibido) {
            $this->assertStringNotContainsStringIgnoringCase($prohibido, $html);
        }
        $this->assertStringContainsString('opinión de valor', $html);
    }

    public function test_si_contesta_queda_vigente_y_hay_tarea(): void
    {
        Schema::dropIfExists('tasks');
        Schema::create('tasks', fn ($t) => [$t->id(), $t->unsignedBigInteger('user_id')->nullable(), $t->string('title'), $t->text('description')->nullable(), $t->string('priority')->nullable(),
            $t->string('status')->nullable(), $t->date('due_date')->nullable(), $t->string('source')->nullable(), $t->string('tipo')->nullable(), $t->unsignedBigInteger('contacto_historico_id')->nullable(), $t->timestamps()]);
        Schema::dropIfExists('users');
        Schema::create('users', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('role')->nullable(), $t->timestamps()]);
        ContactoHistorico::create(['huella' => 'z', 'tipo' => 'constructor', 'email' => 'obra@ejemplo.test', 'email_estado' => 'ok']);

        $this->assertTrue(\App\Support\FelicitacionHistoricos::contesto('Obra@Ejemplo.test'));
        $this->assertSame('contesto', ContactoHistorico::first()->email_estado);
        $this->assertSame(1, \DB::table('tasks')->where('source', 'historicos')->whereNotNull('contacto_historico_id')->count());
        $this->assertFalse(\App\Support\FelicitacionHistoricos::contesto('nadie@ejemplo.test'));
    }

    public function test_sugiere_100_luego_200_luego_el_resto_y_frena_si_rebota(): void
    {
        $S = fn ($env, $hoy, $reb, $por) => \App\Support\FelicitacionHistoricos::sugerencia(['enviados' => $env, 'hoy' => $hoy, 'rebotaron' => $reb, 'por_enviar' => $por]);
        $this->assertSame(100, $S(0, 0, 0, 500)['cuantos']);                       // día 1
        $this->assertSame(0, $S(100, 100, 0, 400)['cuantos']);                     // día 1 ya salió: esperar
        $this->assertStringContainsString('Hoy toca mandar 200', $S(100, 0, 2, 400)['texto']);   // día 2
        $this->assertSame(100, $S(150, 50, 2, 350)['cuantos']);                    // día 2 a medias: faltan 150, este clic 100
        $this->assertStringContainsString('Hoy toca mandar 200', $S(300, 0, 5, 200)['texto']);   // día 3: el resto
        $this->assertSame('rojo', $S(100, 0, 9, 400)['color']);                    // rebotó 9 %: parar
        $this->assertSame(0, $S(500, 0, 3, 0)['cuantos']);
    }

    public function test_borra_solo_inquilinos_y_compradores_viejos_sin_nota_ni_crm(): void
    {
        Schema::dropIfExists('clients');
        Schema::create('clients', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('whatsapp')->nullable()]);
        $mk = fn ($h, $tipo, $alta, $extra = []) => ContactoHistorico::create(['huella' => $h, 'tipo' => $tipo, 'email' => $h . '@ejemplo.test', 'alta_en' => $alta] + $extra);
        $mk('viejo', 'inquilino', '2018-01-01');
        $mk('viejo2', 'otro', null);
        $mk('reciente', 'inquilino', '2025-03-01');
        $mk('nota', 'comprador', '2018-01-01', ['notas' => 'Compró con nosotros']);
        $mk('constructor', 'constructor', '2016-01-01');
        $mk('hoyencrm', 'comprador', '2017-01-01');
        \DB::table('clients')->insert(['email' => 'hoyencrm@ejemplo.test']);

        $this->assertSame(3, \App\Support\FelicitacionHistoricos::borrables()->count());
        $this->assertSame([2, 1], \App\Support\FelicitacionHistoricos::borrarViejos());
        $this->assertEqualsCanonicalizing(['reciente', 'nota', 'constructor', 'hoyencrm'], ContactoHistorico::pluck('huella')->all());
    }

    public function test_borra_los_que_rebotaron_y_la_marca_de_rebote_se_queda(): void
    {
        Schema::dropIfExists('clients');
        Schema::create('clients', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('whatsapp')->nullable()]);
        ContactoHistorico::create(['huella' => 'r1', 'tipo' => 'constructor', 'email' => 'r1@ejemplo.test', 'email_estado' => 'ok', 'felicitado_at' => now()]);
        ContactoHistorico::create(['huella' => 'r2', 'tipo' => 'broker', 'email' => 'r2@ejemplo.test', 'email_estado' => 'rebote']);
        ContactoHistorico::create(['huella' => 'r3', 'tipo' => 'propietario', 'email' => 'r3@ejemplo.test', 'email_estado' => 'rebote']);
        ContactoHistorico::create(['huella' => 'ok', 'tipo' => 'propietario', 'email' => 'bien@ejemplo.test', 'email_estado' => 'ok']);
        \DB::table('contact_consents')->insert(['channel' => 'email', 'status' => 'bounced', 'email' => 'r1@ejemplo.test', 'created_at' => now()]);   // el webhook, antes de la revisión nocturna
        \DB::table('clients')->insert(['email' => 'r3@ejemplo.test']);   // ya en el CRM: se queda

        $this->assertSame(3, \App\Support\FelicitacionHistoricos::rebotados()->count());
        $this->assertSame([2, 1], \App\Support\FelicitacionHistoricos::borrarRebotados());
        $this->assertEqualsCanonicalizing(['r3', 'ok'], ContactoHistorico::pluck('huella')->all());
        $this->assertSame(1, \DB::table('contact_consents')->where('email', 'r1@ejemplo.test')->where('status', 'bounced')->count());
    }

    public function test_aperturas_filtro_por_dominio_y_borrar_seleccion(): void
    {
        Schema::dropIfExists('messages');
        Schema::create('messages', fn ($t) => [$t->id(), $t->string('channel')->nullable(), $t->string('subject')->nullable(), $t->json('metadata')->nullable(),
            $t->timestamp('opened_at')->nullable(), $t->timestamp('clicked_at')->nullable(), $t->timestamps()]);
        Schema::dropIfExists('clients');
        Schema::create('clients', fn ($t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(), $t->string('whatsapp')->nullable()]);
        $A = \App\Support\FelicitacionHistoricos::ASUNTO;
        \DB::table('messages')->insert([
            ['channel' => 'email', 'subject' => $A, 'metadata' => json_encode(['to' => 'Abrio@Ejemplo.test']), 'opened_at' => now(), 'clicked_at' => null],
            ['channel' => 'email', 'subject' => $A, 'metadata' => json_encode(['to' => 'clic@ejemplo.test']), 'opened_at' => now(), 'clicked_at' => now()],
            ['channel' => 'email', 'subject' => 'Otro asunto', 'metadata' => json_encode(['to' => 'otro@ejemplo.test']), 'opened_at' => now(), 'clicked_at' => null],
        ]);
        $ap = \App\Support\FelicitacionHistoricos::aperturas();
        $this->assertEqualsCanonicalizing(['abrio@ejemplo.test', 'clic@ejemplo.test'], array_keys($ap));
        $this->assertNotNull($ap['clic@ejemplo.test']['clic']);

        $C = \App\Http\Controllers\Admin\ContactoHistoricoController::class;
        $this->assertSame('notaria134.com', $C::dominio(' @Notaria134.com '));
        $this->assertSame('notaria134.com', $C::dominio('juan@notaria134.com'));
        $this->assertNull($C::dominio('no es dominio'));

        $mk = fn ($h, $email) => ContactoHistorico::create(['huella' => $h, 'tipo' => 'proveedor', 'email' => $email]);
        $a = $mk('n1', 'uno@notaria134.com');
        $b = $mk('n2', 'dos@mail.notaria134.com');
        $mk('n3', 'tres@otranotaria134.com');   // no termina en «.notaria134.com»: no entra
        $d = $mk('n4', 'cuatro@notaria134.com');
        \DB::table('clients')->insert(['email' => 'cuatro@notaria134.com']);   // ya en el CRM: no se borra

        $dom = 'notaria134.com';
        $ids = ContactoHistorico::where(fn ($x) => $x->where('email', 'like', '%@' . $dom)->orWhere('email', 'like', '%.' . $dom))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $d->id], $ids);

        $req = \Illuminate\Http\Request::create('/x', 'POST', ['ids' => $ids]);
        app(\Illuminate\Contracts\Routing\UrlGenerator::class)->setRequest($req);
        (new $C)->borrarSeleccion($req);
        $this->assertEqualsCanonicalizing(['n3', 'n4'], ContactoHistorico::pluck('huella')->all());
        $this->assertSame('borrar-seleccion', last(explode('/', route('admin.contactos-historicos.borrar-seleccion'))));
    }
}
