<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Support\FichaPublica;
use Tests\TestCase;

/** Ficha pública: número del asesor a cargo y similares de la zona (2026-12-23). */
class FichaPublicaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Catálogo de colonias de BJ (en producción sale de market_zones) y número general del sitio
        \Illuminate\Support\Facades\Cache::put('lead_zona_colonias_bj', ['LETRAN VALLE', 'NARVARTE ORIENTE', 'DEL VALLE CENTRO'], 60);
        \Illuminate\Support\Facades\Schema::create('site_settings', fn ($t) => [$t->id(), $t->string('whatsapp_number')->nullable(), $t->string('contact_phone')->nullable()]);
        \Illuminate\Support\Facades\DB::table('site_settings')->insert(['whatsapp_number' => '5599990000']);
    }

    private function prop(array $a): Property
    {
        $p = (new Property())->forceFill($a + ['operation_type' => 'sale', 'property_type' => 'Apartment']);
        $p->setRelation('marketColonia', null);

        return $p;
    }

    public function test_similares_solo_de_la_zona_y_precio_parecido(): void
    {
        $base = $this->prop(['id' => 1, 'colony' => 'Letrán Valle', 'city' => 'Ciudad de México', 'price' => 4450000, 'latitude' => 19.37, 'longitude' => -99.15]);
        $cands = collect([
            $this->prop(['id' => 2, 'colony' => 'Villas Terrasol', 'city' => 'Acapulco', 'price' => 3450000]),
            $this->prop(['id' => 3, 'colony' => 'Narvarte Oriente', 'city' => 'Ciudad de México', 'price' => 4800000, 'latitude' => 19.39, 'longitude' => -99.15]),
            $this->prop(['id' => 4, 'colony' => 'Letrán Valle', 'city' => 'Ciudad de México', 'price' => 5200000, 'latitude' => 19.37, 'longitude' => -99.151]),
            $this->prop(['id' => 5, 'colony' => 'Del Valle Centro', 'city' => 'Ciudad de México', 'price' => 15000000]),
        ]);
        $ids = FichaPublica::ordenar($base, $cands)->pluck('id')->all();
        $this->assertSame([4, 3], $ids);   // misma colonia primero; sin Acapulco ni la de precio 3 veces mayor
    }

    public function test_numero_del_asesor_a_cargo(): void
    {
        $p = $this->prop(['id' => 1]);
        $p->setRelation('assignedUser', (new User())->forceFill(['name' => 'Ana Laura', 'last_name' => 'Monsivais', 'title' => 'Directora General',
            'phone' => '55 1234 5678', 'whatsapp' => '5512345678', 'is_active' => true, 'show_phone_on_properties' => true]));
        $c = FichaPublica::contacto($p);
        $this->assertSame('Ana Laura Monsivais', $c['nombre']);
        $this->assertSame('525512345678', $c['wa']);
        $this->assertSame('525512345678', $c['tel']);
    }
}
