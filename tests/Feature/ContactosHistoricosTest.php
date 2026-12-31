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
}
