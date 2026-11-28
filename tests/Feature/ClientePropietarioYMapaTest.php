<?php

namespace Tests\Feature;

use App\Http\Controllers\ClientController;
use App\Models\Client;
use App\Models\Property;
use App\Services\GoogleMapsLinkService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Alta de cliente propietario/representante con su inmueble + liga de Google Maps (2026-11-27).
 * Protege:
 *  - solo ligas de Google (nunca se sigue una URL arbitraria: SSRF);
 *  - coordenadas del pin (!3d!4d) antes que el centro de la vista (@lat,lng);
 *  - dirección/colonia/C.P. salen del texto del lugar;
 *  - el inmueble nuevo nace "En captación", ligado al cliente con su relación (propietario/representante).
 */
class ClientePropietarioYMapaTest extends TestCase
{
    // Dirección ficticia
    private const LIGA = 'https://www.google.com/maps/place/Calle+M%C3%A9rida+120,+Col.+Del+Valle+Centro,+Benito+Ju%C3%A1rez,+03000+Ciudad+de+M%C3%A9xico,+CDMX/@19.3900000,-99.1600000,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d19.3912345!4d-99.1567890!16s';

    public function test_solo_acepta_ligas_de_google_maps(): void
    {
        $this->assertTrue(GoogleMapsLinkService::esLigaValida('https://maps.app.goo.gl/AbC123'));
        $this->assertTrue(GoogleMapsLinkService::esLigaValida('https://goo.gl/maps/AbC123'));
        $this->assertTrue(GoogleMapsLinkService::esLigaValida(self::LIGA));
        $this->assertTrue(GoogleMapsLinkService::esLigaValida('https://www.google.com.mx/maps?q=19.39,-99.16'));

        $this->assertFalse(GoogleMapsLinkService::esLigaValida('https://google.com.evil.io/maps'));
        $this->assertFalse(GoogleMapsLinkService::esLigaValida('https://goo.gl/xyz'));
        $this->assertFalse(GoogleMapsLinkService::esLigaValida('http://127.0.0.1/maps'));
        $this->assertFalse(GoogleMapsLinkService::esLigaValida('javascript:alert(1)'));
        $this->assertFalse(GoogleMapsLinkService::esLigaValida(null));
    }

    public function test_parsea_pin_y_direccion_de_la_liga(): void
    {
        $d = GoogleMapsLinkService::parsear(self::LIGA);

        $this->assertSame(19.3912345, $d['lat']);    // el pin, no el centro de la vista (@19.39)
        $this->assertSame(-99.156789, $d['lng']);
        $this->assertSame('Calle Mérida 120', $d['address']);
        $this->assertSame('Del Valle Centro', $d['colony']);
        $this->assertSame('03000', $d['zipcode']);
        $this->assertSame('CDMX', $d['city']);

        $q = GoogleMapsLinkService::parsear('https://maps.google.com/?q=19.4001,-99.1702');
        $this->assertSame([19.4001, -99.1702], [$q['lat'], $q['lng']]);
        $this->assertNull($q['address']);
    }

    public function test_liga_corta_no_sigue_redirecciones_fuera_de_google(): void
    {
        Http::fake([
            'maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'https://sitio-malo.example.com/maps/place/x']),
            '*' => Http::response('no', 200),
        ]);
        $this->assertNull((new GoogleMapsLinkService())->resolver('https://maps.app.goo.gl/AbC123'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'sitio-malo'));
    }

    public function test_liga_corta_se_expande_y_lee(): void
    {
        Http::fake([
            'maps.app.goo.gl/*' => Http::response('', 302, ['Location' => self::LIGA]),
            '*' => Http::response([], 500),
        ]);
        $d = (new GoogleMapsLinkService())->resolver('https://maps.app.goo.gl/AbC123');
        $this->assertSame('Calle Mérida 120', $d['address']);
        $this->assertSame(19.3912345, $d['lat']);
    }

    public function test_alta_de_cliente_crea_su_inmueble_en_captacion(): void
    {
        $this->esquema();
        $client = Client::forceCreate(['name' => 'Dueña Ejemplo', 'email' => 'duena@example.com']);

        $p = $this->ligar($client, [
            'owner_relation' => 'representante', 'owner_property_mode' => 'new',
            'np_address' => 'Calle Mérida 120', 'np_colony' => 'Colonia Ejemplo', 'np_zipcode' => '03000',
            'np_property_type' => 'Land', 'np_google_maps_url' => self::LIGA,
            'np_latitude' => 19.3912345, 'np_longitude' => -99.156789,
        ], ['venta']);

        $this->assertSame('captacion', $p->status);
        $this->assertSame($client->id, $p->client_id);
        $this->assertSame('representante', $p->owner_relation);
        $this->assertSame('sale', $p->operation_type);
        $this->assertSame('Terreno en Colonia Ejemplo', $p->title);
        $this->assertEquals(19.3912345, (float) $p->latitude);
    }

    public function test_solo_renta_propietario_crea_inmueble_en_renta(): void
    {
        $this->esquema();
        $client = Client::forceCreate(['name' => 'Dueño', 'email' => 'dueno@example.com']);
        $p = $this->ligar($client, ['owner_property_mode' => 'new', 'np_address' => 'Calle Falsa 1'], ['renta_propietario']);
        $this->assertSame('rental', $p->operation_type);
        $this->assertSame('propietario', $p->owner_relation);
    }

    public function test_liga_propiedad_existente(): void
    {
        $this->esquema();
        $client = Client::forceCreate(['name' => 'Dueño', 'email' => 'dueno2@example.com']);
        $prop = Property::forceCreate(['title' => 'Casa', 'address' => 'Calle Falsa 2', 'price' => 0, 'status' => 'captacion']);

        $this->ligar($client, ['owner_property_mode' => 'existing', 'owner_property_id' => $prop->id, 'owner_relation' => 'propietario'], ['venta']);

        $this->assertSame($client->id, $prop->fresh()->client_id);
        $this->assertSame('propietario', $prop->fresh()->owner_relation);
    }

    /**
     * 2026-11-28 (reporte de Alejandro editando un cliente existente): "Su inmueble" solo existía en el ALTA.
     * Ahora es un parcial compartido por alta y edición, y update() liga/crea el inmueble igual que store().
     */
    public function test_su_inmueble_tambien_al_editar_cliente(): void
    {
        $this->esquema();
        $client = Client::forceCreate(['name' => 'Dueño', 'email' => 'dueno3@example.com']);
        $suya = Property::forceCreate(['title' => 'Casa', 'address' => 'Calle Falsa 3', 'price' => 0, 'status' => 'captacion',
            'client_id' => $client->id, 'owner_relation' => 'representante']);
        $libre = Property::forceCreate(['title' => 'Depto', 'address' => 'Calle Falsa 4', 'price' => 0, 'status' => 'captacion']);

        // Edición: lista sus inmuebles, siempre visible (no depende de tener marcado Venta) y permite agregar otro
        $html = view('clients._su_inmueble', ['owned' => collect([$suya]), 'propertiesSinDueno' => collect([$libre])])->render();
        $this->assertStringContainsString('Inmuebles de este cliente', $html);
        $this->assertStringContainsString('Calle Falsa 3', $html);
        $this->assertStringContainsString('Representante', $html);
        $this->assertStringContainsString('Agregar otro inmueble', $html);
        $this->assertStringContainsString('Calle Falsa 4', $html);
        $this->assertStringNotContainsString('class="type-section"', $html);

        // Alta: sin inmuebles, la sección depende del interés (venta / renta propietario)
        $alta = view('clients._su_inmueble', ['owned' => collect(), 'propertiesSinDueno' => collect()])->render();
        $this->assertStringContainsString('class="type-section"', $alta);

        // Las dos pantallas usan el parcial y update() liga el inmueble
        $this->assertStringContainsString("@include('clients._su_inmueble'", file_get_contents(resource_path('views/clients/edit.blade.php')));
        $this->assertStringContainsString("@include('clients._su_inmueble'", file_get_contents(resource_path('views/clients/create.blade.php')));
        $update = (new \ReflectionMethod(ClientController::class, 'update'));
        $src = implode('', array_slice(file(app_path('Http/Controllers/ClientController.php')), $update->getStartLine(), $update->getEndLine() - $update->getStartLine()));
        $this->assertStringContainsString('ligarInmueblePropio', $src);
    }

    private function ligar(Client $c, array $v, array $interes): Property
    {
        $m = new \ReflectionMethod(ClientController::class, 'ligarInmueblePropio');
        return $m->invoke(app(ClientController::class), $c, $v + ['owner_relation' => null, 'np_operation_type' => null,
            'np_property_type' => null, 'np_market_colonia_id' => null], $interes);
    }

    private function esquema(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->timestamps();
        });
        Schema::create('market_colonias', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->decimal('price', 14, 2);
            $t->string('status')->default('available');
            $t->string('property_type')->default('House');
            $t->string('operation_type')->default('sale');
            $t->string('address')->nullable();
            $t->string('colony')->nullable();
            $t->string('zipcode')->nullable();
            $t->string('city')->nullable();
            $t->unsignedBigInteger('market_colonia_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            $t->string('owner_relation')->nullable();
            $t->string('google_maps_url', 1000)->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->timestamps();
        });
    }
}
