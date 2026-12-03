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
        foreach (ListingStrategyService::esquema()['$defs'] as $def) $revisar($def);
        $revisar(ListingStrategyService::esquemaConstructoras());
    }

    public function test_trae_reel_vertical_y_video_horizontal_de_youtube(): void
    {
        $props = ListingStrategyService::esquema()['properties'];
        $this->assertArrayHasKey('video', $props);
        $yt = $props['video_youtube']['properties'];
        foreach (['escenas', 'voz_en_off_completa', 'titulo_youtube', 'descripcion_youtube', 'miniatura', 'etiquetas', 'voz_en_off_ingles'] as $k) {
            $this->assertArrayHasKey($k, $yt);
        }
        $sys = (new \ReflectionMethod(ListingStrategyService::class, 'system'))->invoke(app(ListingStrategyService::class));
        $this->assertStringContainsString('VIDEO_YOUTUBE (horizontal 16:9, 90–180 s', $sys);
    }

    public function test_detecta_predio_para_constructora(): void
    {
        // Caso tipo Rébsamen: H 4/20, 7 viviendas, 1,062 m² posibles contra 496 existentes
        $f = ['clave' => 'H 4/20', 'terreno' => 331.77, 'viviendas' => 7, 'construible' => 1062, 'construccion_existente' => 496,
              'vendibles' => 850, 'm2_por_unidad' => 121, 'anio_existente' => 1966, 'precio_m2_terreno' => 44609,
              'incidencia' => 17412, 'incidencia_pct' => null, 'esquemas' => ['Venta de contado']];
        $dv = ListingStrategyService::evaluarPotencial($f, 'House');
        $this->assertSame('alto', $dv['nivel']);
        $this->assertSame(2.1, $dv['multiplo']);
        $this->assertStringContainsString('7 viviendas permitidas', $dv['texto']);

        $casaGrande = ListingStrategyService::evaluarPotencial(['viviendas' => 1, 'construible' => 300, 'construccion_existente' => 280], 'House');
        $this->assertSame('bajo', $casaGrande['nivel']);
        $this->assertSame('medio', ListingStrategyService::evaluarPotencial(['viviendas' => 3, 'construible' => 400, 'construccion_existente' => 350], 'House')['nivel']);
        $this->assertSame('alto', ListingStrategyService::evaluarPotencial(['viviendas' => 2, 'construible' => 300, 'construccion_existente' => 0], 'Land')['nivel']);

        $bloque = ListingStrategyService::bloqueDesarrollo($dv, 3);
        $this->assertStringContainsString('Viviendas permitidas (Norma 11): 7', $bloque);
        $this->assertStringContainsString('cartera de Home del Valle que buscan en esta zona y presupuesto: 3', $bloque);
        $this->assertStringContainsString('no afirmes zonificación', ListingStrategyService::bloqueDesarrollo(['nivel' => 'sin_datos', 'texto' => '']));

        // El esquema decide el enfoque antes que todo lo demás; los textos a constructoras nunca llevan análisis interno
        $props = ListingStrategyService::esquema()['properties'];
        $this->assertSame('desarrollo', array_key_first($props));
        // El paquete para constructoras va en una 2.ª llamada: el esquema principal está en el límite de gramática
        $this->assertSame(['aplica', 'enfoque', 'por_que'], array_keys($props['desarrollo']['properties']));
        $this->assertArrayHasKey('mensaje_whatsapp', ListingStrategyService::esquemaConstructoras()['properties']);
        foreach (['system', 'systemConstructoras'] as $m) {
            $sys = (new \ReflectionMethod(ListingStrategyService::class, $m))->invoke(app(ListingStrategyService::class));
            $this->assertStringContainsString('NUNCA ROI, utilidad, valor residual, veredicto ni precio de oferta sugerido', $sys);
        }
    }

    public function test_constructoras_de_la_cartera_por_zona_y_presupuesto(): void
    {
        $this->esquema();
        Schema::create('developer_companies', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('type')->nullable(); $t->string('status')->default('active'); $t->timestamps(); });
        Schema::create('developer_contacts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('developer_company_id')->nullable(); $t->string('name'); $t->string('phone')->nullable();
            $t->json('interest_zones')->nullable(); $t->decimal('budget_min', 14, 2)->nullable(); $t->decimal('budget_max', 14, 2)->nullable();
            $t->string('status')->default('active'); $t->timestamps();
        });
        $p = Property::forceCreate(['title' => 'Casa', 'colony' => 'Narvarte Poniente', 'price' => 14800000, 'status' => 'available', 'property_type' => 'House', 'operation_type' => 'sale']);
        $activa = \DB::table('developer_companies')->insertGetId(['name' => 'Activa', 'status' => 'active']);
        $inactiva = \DB::table('developer_companies')->insertGetId(['name' => 'Inactiva', 'status' => 'inactive']);
        \DB::table('developer_contacts')->insert([
            ['developer_company_id' => $activa, 'name' => 'Zona Narvarte', 'interest_zones' => json_encode(['Narvarte']), 'budget_max' => 20000000, 'status' => 'active'],
            ['developer_company_id' => null, 'name' => 'Toda BJ', 'interest_zones' => json_encode(['Benito Juárez']), 'budget_max' => null, 'status' => 'active'],
            ['developer_company_id' => $activa, 'name' => 'Solo Roma', 'interest_zones' => json_encode(['Roma Norte']), 'budget_max' => null, 'status' => 'active'],
            ['developer_company_id' => $activa, 'name' => 'Poco presupuesto', 'interest_zones' => null, 'budget_max' => 8000000, 'status' => 'active'],
            ['developer_company_id' => $inactiva, 'name' => 'Empresa inactiva', 'interest_zones' => null, 'budget_max' => null, 'status' => 'active'],
            ['developer_company_id' => $activa, 'name' => 'Contacto inactivo', 'interest_zones' => null, 'budget_max' => null, 'status' => 'inactive'],
        ]);

        $nombres = app(ListingStrategyService::class)->constructorasQueEncajan($p)->pluck('name')->sort()->values()->all();
        $this->assertSame(['Toda BJ', 'Zona Narvarte'], $nombres);

        $depto = Property::forceCreate(['title' => 'Depto', 'colony' => 'Narvarte Poniente', 'price' => 5000000, 'status' => 'available', 'property_type' => 'Apartment', 'operation_type' => 'sale']);
        $this->assertCount(0, app(ListingStrategyService::class)->constructorasQueEncajan($depto));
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
        $this->assertStringContainsString('Nunca presentes como obra nueva', $sys);

        $sinNotas = (new \ReflectionMethod($svc, 'prompt'))->invoke($svc, $p->fresh(), $svc->diagnostico($p), null);
        $this->assertStringNotContainsString('OBSERVACIONES', $sinNotas);
    }

    public function test_busqueda_web_reanuda_pause_turn_y_junta_fuentes(): void
    {
        config(['services.anthropic.api_key' => 'test']);
        Http::fakeSequence('api.anthropic.com/*')
            ->push(['content' => [['type' => 'server_tool_use', 'id' => 's1', 'name' => 'web_search', 'input' => ['query' => 'roma norte']]],
                    'stop_reason' => 'pause_turn', 'usage' => ['input_tokens' => 5, 'output_tokens' => 1, 'server_tool_use' => ['web_search_requests' => 3]]])
            ->push(['content' => [
                        ['type' => 'thinking', 'thinking' => ''],
                        ['type' => 'text', 'text' => 'Hay demanda extranjera', 'citations' => [['url' => 'https://ejemplo.mx/a', 'title' => 'Nota A']]],
                        ['type' => 'text', 'text' => ' alta.', 'citations' => [['url' => 'javascript:alert(1)', 'title' => 'x'], ['url' => 'https://ejemplo.mx/a', 'title' => 'Nota A']]],
                    ], 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 5, 'output_tokens' => 9, 'server_tool_use' => ['web_search_requests' => 2]]]);

        $prov = new AnthropicProvider();
        $txt = $prov->complete('investiga', 'sys', ['model' => 'claude-opus-5-5', 'web_search' => ['max_uses' => 8]]);

        $this->assertSame('Hay demanda extranjera alta.', $txt);
        $this->assertSame(5, $prov->ultimasBusquedas);
        $this->assertSame([['url' => 'https://ejemplo.mx/a', 'title' => 'Nota A']], $prov->ultimasFuentes);
        // Sin citas: toma los resultados de búsqueda anidados (dynamic filtering)
        $anidado = [['type' => 'code_execution_tool_result', 'content' => ['content' => [
            ['type' => 'web_search_tool_result', 'content' => [['type' => 'web_search_result', 'url' => 'https://portal.mx/x', 'title' => 'X']]],
        ]]]];
        $this->assertSame([['url' => 'https://portal.mx/x', 'title' => 'X']], AnthropicProvider::fuentesDe($anidado));
        $reqs = Http::recorded();
        $this->assertCount(2, $reqs);
        $this->assertSame('web_search_20260209', $reqs[0][0]->data()['tools'][0]['type']);
        // La reanudación reenvía lo recibido como turno del asistente, sin un mensaje "continúa"
        $msgs = $reqs[1][0]->data()['messages'];
        $this->assertCount(2, $msgs);
        $this->assertSame('assistant', $msgs[1]['role']);
        $this->assertSame('server_tool_use', $msgs[1]['content'][0]['type']);
    }

    public function test_evidencia_de_visitas_sin_nombres(): void
    {
        $this->esquema();
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('phone')->nullable();
            $t->string('nationality')->nullable(); $t->string('occupation')->nullable(); $t->decimal('budget_max', 14, 2)->nullable();
            $t->string('lead_source')->nullable(); $t->boolean('is_company')->default(false); $t->timestamps();
        });
        Schema::create('interactions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable();
            $t->string('type'); $t->text('description')->nullable(); $t->timestamp('scheduled_at')->nullable();
            $t->string('visitor_reaction')->nullable(); $t->text('visitor_comment')->nullable(); $t->string('price_perception')->nullable();
            $t->timestamps();
        });
        $p = Property::forceCreate(['title' => 'Casa', 'colony' => 'Roma Norte', 'status' => 'available', 'property_type' => 'House', 'operation_type' => 'sale']);
        $otra = Property::forceCreate(['title' => 'Depto', 'colony' => 'Roma Norte', 'status' => 'available', 'property_type' => 'Apartment', 'operation_type' => 'sale']);
        $c = \DB::table('clients')->insertGetId(['name' => 'John Smith', 'email' => 'john@x.test', 'phone' => '5512345678', 'nationality' => 'estadounidense', 'occupation' => 'desarrollador remoto']);
        \DB::table('interactions')->insert([
            ['client_id' => $c, 'property_id' => $p->id, 'type' => 'visit', 'description' => 'Le gustó la terraza', 'scheduled_at' => now()->subDays(3), 'visitor_reaction' => 'le_gusto', 'visitor_comment' => null, 'price_perception' => null],
            ['client_id' => $c, 'property_id' => $otra->id, 'type' => 'visit', 'description' => null, 'scheduled_at' => now()->subMonth(), 'visitor_reaction' => null, 'visitor_comment' => null, 'price_perception' => null],
        ]);

        $ev = app(ListingStrategyService::class)->evidenciaCrm($p->fresh());

        $this->assertStringContainsString('estadounidense', $ev);
        $this->assertStringContainsString('desarrollador remoto', $ev);
        $this->assertStringContainsString('Le gustó la terraza', $ev);
        $this->assertStringContainsString('Roma Norte en el último año, por nacionalidad: estadounidense (1)', $ev);
        foreach (['John', 'Smith', 'john@x.test', '5512345678'] as $privado) {
            $this->assertStringNotContainsString($privado, $ev);
        }
    }

    private function esquema(): void
    {
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->timestamp('available_since')->nullable();   // PropertyObserver (2026-12-03)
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
