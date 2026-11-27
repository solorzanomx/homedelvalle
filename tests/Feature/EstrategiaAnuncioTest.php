<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Services\AI\Providers\AnthropicProvider;
use App\Services\Marketing\ListingStrategyService;
use App\Services\Property\OtraOperacionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Estrategia de anuncio + venta y renta a la vez (2026-11-27). Protege:
 *  - modelos 5.x: sin temperature (400), salida JSON por esquema, respaldo ante rechazo, y el texto se
 *    lee aunque el primer bloque sea "thinking";
 *  - el prompt nunca lleva el número exterior;
 *  - el esquema JSON cumple las reglas de structured outputs (additionalProperties:false, required);
 *  - duplicar en la otra operación liga ambas, nace en captación y no copia integraciones;
 *  - lo que suceda primero archiva la otra.
 */
class EstrategiaAnuncioTest extends TestCase
{
    public function test_proveedor_anthropic_para_modelos_5x(): void
    {
        config(['services.anthropic.api_key' => 'test']);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => '{"ok":true}']],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ])]);

        $txt = (new AnthropicProvider())->complete('hola', 'sys', [
            'model' => 'claude-opus-5-5', 'max_tokens' => 1000, 'temperature' => 0.7,
            'json_schema' => ['type' => 'object', 'properties' => [], 'additionalProperties' => false], 'effort' => 'medium',
        ]);

        $this->assertSame('{"ok":true}', $txt); // no el bloque thinking
        Http::assertSent(function ($req) {
            $b = $req->data();
            return !array_key_exists('temperature', $b)
                && $b['output_config']['format']['type'] === 'json_schema'
                && $b['output_config']['effort'] === 'medium'
                && $b['fallbacks'] === 'default'
                && $req->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01');
        });

        $this->assertTrue(AnthropicProvider::aceptaTemperatura('claude-sonnet-4-6'));
        $this->assertFalse(AnthropicProvider::aceptaTemperatura('claude-opus-5-5'));
    }

    public function test_rechazo_de_claude_es_error_claro(): void
    {
        config(['services.anthropic.api_key' => 'test']);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [], 'stop_reason' => 'refusal', 'stop_details' => ['category' => 'cyber'],
            'usage' => ['input_tokens' => 1, 'output_tokens' => 0],
        ])]);
        $this->expectExceptionMessage('declinó');
        (new AnthropicProvider())->complete('x', null, ['model' => 'claude-opus-5-5']);
    }

    public function test_esquema_cumple_structured_outputs(): void
    {
        $revisar = function (array $s) use (&$revisar) {
            if (($s['type'] ?? null) === 'object') {
                $this->assertFalse($s['additionalProperties']);
                $this->assertEqualsCanonicalizing(array_keys($s['properties']), $s['required']);
                foreach ($s['properties'] as $p) $revisar($p);
            }
            if (($s['type'] ?? null) === 'array') $revisar($s['items']);
        };
        $revisar(ListingStrategyService::esquema());
    }

    public function test_excedidos_y_titulo_de_la_otra_operacion(): void
    {
        $this->assertSame(['sitio_seo' => '61/60'], ListingStrategyService::excedidos(['sitio_seo' => str_repeat('a', 61), 'inmuebles24' => 'corto']));
        $this->assertSame('Oficinas en renta en Del Valle', OtraOperacionService::tituloOtraOperacion('Oficinas en venta en Del Valle', 'rental'));
        $this->assertSame('Casa Narvarte (venta)', OtraOperacionService::tituloOtraOperacion('Casa Narvarte', 'sale'));
    }

    public function test_duplicar_liga_y_lo_que_suceda_primero_cierra_la_otra(): void
    {
        $this->esquema();
        $p = Property::forceCreate([
            'title' => 'Oficinas en venta Calle Falsa', 'address' => 'Calle Falsa 1234', 'price' => 9000000,
            'status' => 'available', 'property_type' => 'Office', 'operation_type' => 'sale',
            'easybroker_id' => 'EB-1', 'easybroker_status' => 'published', 'construction_area' => 200,
        ]);
        \DB::table('property_photos')->insert(['property_id' => $p->id, 'path' => 'properties/photos/x.jpg', 'sort_order' => 1, 'is_primary' => 1]);

        $n = app(OtraOperacionService::class)->duplicar($p, 45000);

        $this->assertSame('rental', $n->operation_type);
        $this->assertSame('captacion', $n->status);           // no sale público sin revisar
        $this->assertNull($n->easybroker_id);                  // integraciones no se copian
        $this->assertSame($p->id, $n->linked_property_id);
        $this->assertSame($n->id, $p->fresh()->linked_property_id);
        $this->assertSame(1, \DB::table('property_photos')->where('property_id', $n->id)->count());

        // Rendimiento bruto: 45,000 × 12 / 9,000,000 = 6%
        $this->assertEquals(6.0, app(ListingStrategyService::class)->diagnostico($p->fresh())['rendimiento_bruto']);

        // Se renta la copia → la de venta se archiva (sin EasyBroker real: la llamada falla y solo se registra)
        Http::fake(['*' => Http::response([], 500)]);
        $n->update(['status' => 'rented']);
        $this->assertSame('archived', $p->fresh()->status);
        $this->assertStringContainsString('rentó', $p->fresh()->archived_reason);
    }

    public function test_prompt_no_lleva_numero_exterior(): void
    {
        $this->esquema();
        $p = Property::forceCreate([
            'title' => 'Casa', 'address' => 'Calle Falsa 1234, Colonia Ejemplo', 'colony' => 'Colonia Ejemplo',
            'price' => 5000000, 'status' => 'available', 'property_type' => 'House', 'operation_type' => 'sale',
            'description' => 'Bonita casa.',
        ]);
        $svc = app(ListingStrategyService::class);
        $prompt = (new \ReflectionMethod($svc, 'prompt'))->invoke($svc, $p->fresh(), $svc->diagnostico($p));
        $this->assertStringContainsString('Calle Falsa', $prompt);
        $this->assertStringNotContainsString('1234', $prompt);
    }

    public function test_observaciones_del_broker_mandan_en_el_prompt(): void
    {
        $this->esquema();
        $p = Property::forceCreate([
            'title' => 'Casa', 'address' => 'Calle Falsa 99', 'colony' => 'Roma Norte', 'price' => 9000000,
            'status' => 'captacion', 'property_type' => 'House', 'operation_type' => 'sale', 'year_built' => 2025,
            'strategy_notes' => 'Casa de 1950 remodelada al 100%. No es nueva.',
        ]);
        $svc = app(ListingStrategyService::class);
        $prompt = (new \ReflectionMethod($svc, 'prompt'))->invoke($svc, $p->fresh(), $svc->diagnostico($p), $p->strategy_notes);
        $this->assertStringStartsWith('OBSERVACIONES DEL BROKER', $prompt);
        $this->assertStringContainsString('remodelada al 100%', $prompt);
        $sys = (new \ReflectionMethod($svc, 'system'))->invoke($svc);
        $this->assertStringContainsString('nunca "nuevo"', $sys);

        $sinNotas = (new \ReflectionMethod($svc, 'prompt'))->invoke($svc, $p->fresh(), $svc->diagnostico($p), null);
        $this->assertStringNotContainsString('OBSERVACIONES', $sinNotas);
    }

    private function esquema(): void
    {
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            foreach (['title', 'address', 'colony', 'city', 'zipcode', 'status', 'property_type', 'operation_type', 'currency',
                      'description', 'photo', 'furnished', 'easybroker_id', 'easybroker_status', 'easybroker_public_url',
                      'inmuebles24_ad_code', 'archived_reason', 'strategy_notes', 'owner_relation', 'google_maps_url', 'amenities'] as $c) {
                $t->text($c)->nullable();
            }
            foreach (['price', 'area', 'construction_area', 'lot_area', 'maintenance_fee', 'latitude', 'longitude'] as $c) {
                $t->decimal($c, 14, 2)->nullable();
            }
            foreach (['bedrooms', 'bathrooms', 'half_bathrooms', 'parking', 'floors', 'year_built', 'client_id', 'broker_id',
                      'market_colonia_id', 'linked_property_id', 'is_featured'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            $t->timestamp('easybroker_published_at')->nullable();
            $t->timestamps();
        });
        Schema::create('property_photos', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->string('path'); $t->string('description')->nullable();
            $t->boolean('is_primary')->default(false); $t->integer('sort_order')->default(0); $t->timestamps();
        });
        Schema::create('property_development_profiles', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->json('seduvi_data')->nullable();
            $t->unsignedBigInteger('seduvi_document_id')->nullable(); $t->timestamps();
        });
        Schema::create('property_views', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->timestamp('viewed_at')->nullable();
        });
        Schema::create('deals', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id')->nullable(); $t->timestamps();
        });
        Schema::create('market_colonias', function (Blueprint $t) { $t->id(); $t->string('name'); $t->timestamps(); });
    }
}
