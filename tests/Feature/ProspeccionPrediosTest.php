<?php

namespace Tests\Feature;

use App\Console\Commands\CalcularProspectosPredios as C;
use App\Models\CatastroPredio;
use App\Models\PredioProspecto;
use App\Models\ZonificacionPredio;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Prospección de predios (docs/funcionalidades/prospeccion-predios.md). Protege:
 *  - el cruce SEDUVI ↔ catastro parsea calle_numero (catastro.calle/numero vienen mal parseados);
 *  - colonia ambigua → sin catastro (nunca la construcción de otro predio);
 *  - condominio (varias cuentas) no puntúa; un solo dueño sí;
 *  - recalcular conserva estado y notas del broker;
 *  - las rutas viven dentro del grupo del CRM con rol.
 * Datos ficticios (repo público).
 */
class ProspeccionPrediosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('catastro_predios', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('fid')->nullable(); $t->unsignedBigInteger('fid_2')->nullable();
            $t->string('calle_numero')->nullable(); $t->string('calle')->nullable(); $t->string('numero', 20)->nullable();
            $t->string('codigo_postal', 10)->nullable(); $t->string('colonia')->nullable(); $t->string('alcaldia')->nullable();
            $t->decimal('sup_terreno', 12, 2)->nullable(); $t->decimal('sup_construccion', 12, 2)->nullable();
            $t->unsignedSmallInteger('anio_construccion')->nullable(); $t->string('instal_esp', 20)->nullable();
            $t->decimal('valor_unitario_suelo', 14, 2)->nullable(); $t->decimal('valor_suelo', 16, 2)->nullable();
            $t->string('cve_vus', 30)->nullable(); $t->string('subsidio', 50)->nullable(); $t->timestamps();
        });
        Schema::create('zonificacion_predios', function (Blueprint $t) {
            $t->id(); $t->string('alcaldia'); $t->string('calle')->nullable(); $t->string('no_externo')->nullable();
            $t->string('colonia')->nullable(); $t->string('codigo_postal', 10)->nullable(); $t->decimal('superficie', 12, 2)->nullable();
            $t->string('uso_descri')->nullable(); $t->string('densidad_d')->nullable(); $t->string('niveles', 20)->nullable();
            $t->string('altura', 20)->nullable(); $t->string('area_libre', 20)->nullable(); $t->string('minimo_viv', 20)->nullable();
            $t->text('liga_ciudadana')->nullable(); $t->string('cuenta_catastral')->nullable();
            $t->decimal('longitud', 12, 8)->nullable(); $t->decimal('latitud', 12, 8)->nullable(); $t->timestamps();
        });
        (require database_path('migrations/2026_11_28_130000_create_predio_prospectos_table.php'))->up();
        (require database_path('migrations/2026_11_28_160000_add_cruce_to_predio_prospectos.php'))->up();
        (require database_path('migrations/2026_12_09_110000_add_secuencia_cartas_to_predio_prospectos.php'))->up();
        (require database_path('migrations/2026_12_14_100000_cartas_residencia_y_departamentos.php'))->up();
        (require database_path('migrations/2026_12_30_130000_descarte_predio_prospectos.php'))->up();
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id(); $t->string('whatsapp_number')->nullable(); $t->string('contact_phone')->nullable();
            $t->string('logo_path')->nullable(); $t->string('logo_path_dark')->nullable(); $t->timestamps();
        });
    }

    private function zona(string $calle, string $num, string $col, float $sup = 330): void
    {
        ZonificacionPredio::create(['alcaldia' => 'BENITO JUAREZ', 'calle' => $calle, 'no_externo' => $num, 'colonia' => $col,
            'superficie' => $sup, 'uso_descri' => 'Habitacional', 'densidad_d' => '1 Viv c/50 m2 de terreno', 'niveles' => '4', 'area_libre' => '20']);
    }

    public function test_cruce_por_calle_numero_parseado(): void
    {
        $this->assertSame('OBRERO MUNDIAL|122', C::claveDeCatastro('Czda Obrero Mundial 122 Depto 3'));
        $this->assertSame('FICTICIA|100', C::claveDeCatastro('Calle Ficticia 0100'));
        $this->assertNull(C::claveDeCatastro('Sin numero'));

        $a = ['col' => 'DEL VALLE CENTRO', 'cuentas' => 1, 'cons' => 200, 'anio' => 1960];
        $b = ['col' => 'NARVARTE PONIENTE', 'cuentas' => 1, 'cons' => 900, 'anio' => 2010];
        $this->assertSame($a, C::elegirCatastro([$a, $b], 'DEL VALLE CENTRO'));
        $this->assertNull(C::elegirCatastro([$a, $b], 'PORTALES'));          // ambiguo
        $this->assertSame($a, C::elegirCatastro([$a], 'OTRA ESCRITURA'));   // único candidato
    }

    public function test_calcula_puntaje_y_conserva_estado_al_recalcular(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->zona('CALLE INVENTADA', '20', 'NARVARTE PONIENTE');
        foreach ([1, 2, 3] as $i) {
            CatastroPredio::create(['fid' => 2, 'calle_numero' => "Inventada 20 Depto {$i}", 'colonia' => 'NARVARTE PONIENTE', 'sup_construccion' => 90, 'anio_construccion' => 1995]);
        }

        $this->artisan('predios:prospectos')->assertSuccessful();

        $casa = PredioProspecto::where('calle', 'CALLE FICTICIA')->sole();
        $this->assertSame('H 4/20', $casa->clave);
        $this->assertSame(7, $casa->viviendas);          // 330 / 50 = 6.6 → 7 (Norma 11)
        $this->assertSame(1056, $casa->construible);
        $this->assertSame(1, $casa->cuentas);
        $this->assertEquals(5.3, $casa->multiplo);
        $this->assertSame('alto', $casa->nivel);
        $this->assertSame(14 + 25 + 15 + 20, $casa->puntaje);

        $condo = PredioProspecto::where('calle', 'CALLE INVENTADA')->sole();
        $this->assertSame('condominio', $condo->nivel);
        $this->assertSame(0, $condo->puntaje);

        $casa->update(['estado' => 'contactado', 'notas' => 'Carta enviada']);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $this->assertSame(2, PredioProspecto::count());
        $this->assertSame('contactado', $casa->fresh()->estado);
        $this->assertSame('Carta enviada', $casa->fresh()->notas);
    }

    public function test_rutas_dentro_del_crm_con_rol(): void
    {
        foreach (['prospeccion-predios.index', 'prospeccion-predios.export', 'prospeccion-predios.update'] as $name) {
            $mw = Route::getRoutes()->getByName($name)->gatherMiddleware();
            $this->assertContains('auth', $mw, $name);
            $this->assertContains('viewer', $mw, $name);
        }
    }

    /** 2026-12-09: «me escribo por el predio MSC-59740A» → se encuentra el predio (WhatsApp de la app y buscador). */
    public function test_referencia_de_la_carta_en_un_mensaje(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::sole();
        $ref = strtoupper($p->codigo());   // así viene impreso en la carta

        $this->assertSame($p->id, PredioProspecto::desdeCodigo($ref)?->id);
        $this->assertSame($p->id, PredioProspecto::enTexto("Buenas tardes, les escribo por el predio {$ref}, ¿qué me ofrecen?")?->id);
        $this->assertSame($p->id, PredioProspecto::enTexto('Ref. ' . strtolower($ref) . '.')?->id);
        $this->assertNull(PredioProspecto::enTexto('Hola, vi su carta, ref ABC-123456'));   // firma inválida: no se adivina
        $this->assertNull(PredioProspecto::enTexto('(ref: p32-K7Q)'));                     // la del blog no es de carta

        $a = $p->analisis();
        $this->assertSame('Calle Ficticia 100', $a['direccion']);
        $this->assertSame(7, (int) $a['viviendas']);
        $this->assertArrayHasKey('zonificacion', \App\Support\AnalisisPredio::payload($a));

        $p->respondio('WhatsApp, lead #5');
        $this->assertSame('interesado', $p->fresh()->estado);
        $this->assertStringContainsString('respondió la carta (WhatsApp, lead #5)', $p->fresh()->notas);
        $p->update(['estado' => 'captado']);
        $p->respondio('WhatsApp otra vez');
        $this->assertSame('captado', $p->fresh()->estado);   // nunca lo regresa
    }

    /** 2026-12-09: secuencia de 4 cartas — la N solo a quien recibió la N-1 hace 3+ semanas y no respondió. */
    public function test_secuencia_de_cartas(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::sole();

        $this->assertSame(1, $p->siguienteCarta());
        $this->assertSame(1, PredioProspecto::listosParaCarta(1)->count());
        $p->marcarCarta(1);
        $p->refresh();
        $this->assertSame('en_campana', $p->estado);
        $this->assertSame(0, PredioProspecto::listosParaCarta(1)->count());   // nunca la misma dos veces
        $this->assertSame(0, PredioProspecto::listosParaCarta(2)->count());   // todavía no pasan 3 semanas

        $this->travel(22)->days();
        $this->assertSame(1, PredioProspecto::listosParaCarta(2)->count());
        $this->assertSame(2, $p->siguienteCarta());
        $p->marcarCarta(2);
        $p->respondio('QR, lead #9');
        $p->refresh();
        $this->assertSame(2, $p->respondio_tras_carta);                       // el embudo sabe qué carta funcionó
        $this->assertNull($p->siguienteCarta());                               // ya respondió: no más cartas
        $this->travel(30)->days();
        $this->assertSame(0, PredioProspecto::listosParaCarta(3)->count());

        // Las 4 cartas caben su ángulo; mismo predio y misma referencia
        $svc = app(\App\Services\CartaProspeccionService::class);
        // v4 (2026-12-30): carta 2 = «¿Ya le hicieron una oferta?» + sus condiciones (contado o departamentos nuevos)
        $this->assertStringContainsString('Ya le hicieron una oferta', $svc->html(collect([$p]), null, 2));
        $this->assertStringContainsString('departamentos nuevos en el mismo edificio', $svc->html(collect([$p]), null, 2));
        $this->assertStringNotContainsString('Ficha de su predio', $svc->html(collect([$p]), null, 2));   // la ficha va solo con la 1
        $this->assertStringContainsString('está en sucesión', $svc->html(collect([$p]), null, 3));
        $this->assertStringContainsString('última carta', $svc->html(collect([$p]), null, 4));
        foreach ([2, 3, 4] as $n) {
            $this->assertStringContainsString(strtoupper($p->codigo()), $svc->html(collect([$p]), null, $n));
        }
    }

    public function test_carta_trae_los_numeros_sin_pesos_y_el_qr_con_codigo_firmado(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::sole();

        $this->assertTrue($p->apareceEnCarta());
        $this->assertSame($p->id, PredioProspecto::desdeCodigo($p->codigo())?->id);
        $this->assertNull(PredioProspecto::desdeCodigo(base_convert((string) $p->id, 10, 36) . '-000000'));   // no se puede adivinar
        $this->assertNull(PredioProspecto::desdeCodigo('cualquier-cosa'));
        $this->assertStringContainsString('c=' . $p->codigo(), $p->urlCarta());

        $html = app(\App\Services\CartaProspeccionService::class)->html(collect([$p]));
        // 2026-12-09: «su casa» (no «su predio»), confidencial, familias/sucesión, teléfono visible y aviso de privacidad
        $this->assertStringContainsString('Su casa en Calle Ficticia 100 podría valer más como terreno', $html);
        // v3 (2026-12-30): el dato en grande, por qué con nosotros, contacto principal y posdata
        $this->assertStringContainsString('hasta 7</b><span>departamentos se podrían construir', $html);
        $this->assertStringContainsString('Hacemos los números del lado de usted', $html);
        $this->assertStringContainsString('Presentamos su predio a varias constructoras de nuestra cartera', $html);
        $this->assertStringContainsString('Nunca le pediremos documentos ni dinero', $html);
        $this->assertStringContainsString('Ficha de su predio', $html);   // la carta 1 lleva su ficha aparte
        $this->assertStringContainsString('Escríbanos por WhatsApp o llámenos', $html);
        $this->assertStringContainsString('P.D.', $html);
        $this->assertStringContainsString('estimado preliminar', $html);
        $this->assertStringContainsString('Al propietario o a la familia propietaria', $html);
        $this->assertStringContainsString('Todo es confidencial', $html);
        $this->assertStringContainsString('está en sucesión', $html);
        $this->assertStringContainsString('aviso-de-privacidad', $html);
        $this->assertStringNotContainsString('no paga por la casa', $html);
        // 2026-12-14 (revisión externa): «en total», de dónde salen los deptos, casa vs terreno, liga corta junto al QR
        // v3 (2026-12-30): sin la tabla de m² construibles; el dato es «N departamentos en su terreno» (no m² adicionales)
        $this->assertStringContainsString('departamentos se podrían construir en su terreno', $html);
        $this->assertStringContainsString('densidad que permite su zonificación', $html);
        $this->assertStringContainsString('si le conviene más vender como casa o como terreno', $html);
        $this->assertStringContainsString('homedelvalle.mx/c/' . strtoupper($p->codigo()), $html);
        $this->assertStringNotContainsString('Col. del Valle', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);   // QR
        $this->assertStringNotContainsString('$', strip_tags(preg_replace('#<style.*?</style>#s', '', $html)));

        $mw = Route::getRoutes()->getByName('prospeccion-predios.cartas')->gatherMiddleware();
        $this->assertContains('viewer', $mw);
    }

    public function test_sin_numero_cruce_dudoso_y_busqueda_tolerante(): void
    {
        $this->zona('CONCEPCION FICTICIA', '1012', 'DEL VALLE NORTE', 290);
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Concepcion Ficticia 1012', 'colonia' => 'DEL VALLE NORTE', 'sup_terreno' => 290, 'sup_construccion' => 400, 'anio_construccion' => 1966]);
        $this->zona('CONCEPCION FICTICIA', '0', 'DEL VALLE NORTE', 150);      // lote "sin número" en SEDUVI
        $this->zona('AV GRANDE', '810', 'DEL VALLE SUR', 5000);               // catastro cubre solo una parte
        CatastroPredio::create(['fid' => 2, 'calle_numero' => 'Av Grande 810', 'colonia' => 'DEL VALLE SUR', 'sup_terreno' => 900, 'sup_construccion' => 200, 'anio_construccion' => 1960]);

        $this->artisan('predios:prospectos')->assertSuccessful();

        $sn = PredioProspecto::whereNull('numero')->sole();             // antes se saltaba y nunca aparecía
        $this->assertSame('CONCEPCION FICTICIA', $sn->calle);

        $grande = PredioProspecto::where('calle', 'AV GRANDE')->sole();
        $this->assertTrue($grande->cruce_dudoso);
        $this->assertEquals(0.18, $grande->cobertura);
        $this->assertSame(40 + 10, $grande->puntaje);                   // solo deptos + 10: sin ×, año ni un solo dueño

        $ctl = app(\App\Http\Controllers\ProspeccionPredioController::class);
        $filtrar = fn (array $q) => (new \ReflectionMethod($ctl, 'filtrar'))->invoke($ctl, \Illuminate\Http\Request::create('/', 'GET', $q));

        // "concepsion" con s: basta la palabra larga que sí coincide
        $this->assertSame(['1012'], $filtrar(['calle' => 'concepsion ficticia', 'numero' => '1012'])->pluck('numero')->all());
        // El 1008 no existe: vecinos registrados
        $this->assertSame(0, $filtrar(['calle' => 'concepsion ficticia', 'numero' => '1008'])->count());
        $vecinos = (new \ReflectionMethod($ctl, 'numerosVecinos'))->invoke($ctl, 'concepsion ficticia', '1008');
        $this->assertSame('1012', $vecinos[0]->numero);
        // Anotado a mano: la próxima vez sale buscando el número
        $sn->update(['notas' => 'es Concepcion Ficticia 1008']);
        $this->assertSame($sn->id, $filtrar(['calle' => 'concepsion ficticia', 'numero' => '1008'])->sole()->id);
        // "Un solo dueño" deja fuera el cruce dudoso
        $this->assertFalse($filtrar(['un_dueno' => 1])->pluck('id')->contains($grande->id));
    }

    public function test_busca_por_cuenta_catastral_y_por_manzana(): void
    {
        foreach ([['CALLE UNO', '12', '999_111_05'], ['AV ESQUINA', '30', '999_111_06'], ['AV ESQUINA', '26', '999_111_07'], ['OTRA', '5', '999_222_01']] as [$c, $n, $cta]) {
            ZonificacionPredio::create(['alcaldia' => 'BENITO JUAREZ', 'calle' => $c, 'no_externo' => $n, 'colonia' => 'DEL VALLE NORTE',
                'superficie' => 300, 'uso_descri' => 'Habitacional', 'densidad_d' => '1 Viv c/50 m2', 'niveles' => '4', 'area_libre' => '20', 'cuenta_catastral' => $cta]);
        }
        $this->artisan('predios:prospectos')->assertSuccessful();

        $ctl = app(\App\Http\Controllers\ProspeccionPredioController::class);
        $filtrar = fn (array $q) => (new \ReflectionMethod($ctl, 'filtrar'))->invoke($ctl, \Illuminate\Http\Request::create('/', 'GET', $q));

        $this->assertSame(['30'], $filtrar(['cuenta' => '999-111-06'])->pluck('numero')->all());                 // boleta predial
        $this->assertEqualsCanonicalizing(['12', '30', '26'], $filtrar(['cuenta' => '999-111'])->pluck('numero')->all());   // la manzana completa
    }

    /**
     * 2026-12-14: a una casa se le elige carta de constructora o de residencia; a un departamento, una carta dirigida a su
     * unidad. Nunca el valor de su inmueble; referencia firmada que no se confunde entre predio y departamento.
     */
    public function test_carta_de_casa_como_residencia_y_de_departamento(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::sole();
        $svc = app(\App\Services\CartaProspeccionService::class);

        // Casa: las dos opciones; la de residencia empieza su propia secuencia (3 cartas)
        $this->assertTrue($p->apareceEnCarta());
        $this->assertTrue($p->apareceEnCartaResidencia());
        $this->assertStringContainsString('cuanto-vale-mi-inmueble', $p->urlCarta('residencia'));
        $html = $svc->htmlPropietario(collect([$p]), 'residencia');
        $this->assertStringContainsString('¿Sabe cuánto vale hoy su casa en Calle Ficticia 100?', $html);
        $this->assertStringContainsString('Al propietario o a la familia propietaria', $html);
        $this->assertStringContainsString(strtoupper($p->codigo()), $html);
        $this->assertStringContainsString('no es el valor de su inmueble', $html);
        $p->marcarCarta(1, 'residencia');
        $p->refresh();
        $this->assertSame('residencia', $p->tipo_carta);
        $this->assertSame(2, $p->siguienteCarta('residencia'));
        $this->assertSame(1, $p->siguienteCarta('constructora'));            // cambiar de opinión empieza la otra
        $this->assertSame(0, PredioProspecto::listosParaCarta(2)->count());   // la de constructora no la cuenta
        $this->travel(22)->days();
        $this->assertSame(1, PredioProspecto::listosParaCarta(2, 'residencia')->count());
        $this->assertSame('residencia', \App\Support\CartasPropietario::desdeCodigo($p->codigo())['tipo']);
        $this->assertStringContainsString('sin abrirle la puerta a cualquiera', $svc->htmlPropietario(collect([$p]), 'residencia', null, 2));

        // Departamento: dirigido a su unidad, referencia con «d» que no abre un predio
        $d = \App\Models\DepartamentoProspecto::create(['edificio' => \App\Models\DepartamentoProspecto::claveEdificio('Calle Ficticia', '200', 'Del Valle Centro'),
            'calle' => 'CALLE FICTICIA', 'numero' => '200', 'interior' => 'DPTO 302', 'colonia' => 'DEL VALLE CENTRO', 'm2' => 95, 'anio' => 1999]);
        $this->assertSame('302', $d->interiorCorto());
        $this->assertStringStartsWith('d', $d->codigo());
        $this->assertSame($d->id, \App\Models\DepartamentoProspecto::enTexto('Les escribo por la carta ' . strtoupper($d->codigo()))?->id);
        $this->assertNull(PredioProspecto::desdeCodigo($d->codigo()));
        $this->assertNull(\App\Models\DepartamentoProspecto::desdeCodigo('d' . base_convert((string) $d->id, 10, 36) . '-000000'));
        $html = $svc->htmlPropietario(collect([$d]), 'departamento');
        $this->assertStringContainsString('Al propietario del departamento 302', $html);
        $this->assertStringContainsString('su departamento 302 en Calle Ficticia 200', $html);
        $this->assertStringContainsString('95 m²', $html);
        $this->assertStringContainsString('¿Y si renta su departamento', $svc->htmlPropietario(collect([$d]), 'departamento', null, 2));
        $this->assertStringContainsString('última carta', $svc->htmlPropietario(collect([$d]), 'departamento', null, 3));
        $this->assertSame(1, $d->siguienteCarta());
        $d->marcarCarta(1);
        $d->respondio('QR, lead #3');
        $this->assertNull($d->fresh()->siguienteCarta());
        $this->assertSame('interesado', $d->fresh()->estado);
    }

    /** 2026-12-14: te llaman con la referencia → ficha para la llamada; registrar la llamada = lead caliente + Interesado. */
    public function test_ficha_para_la_llamada_con_la_referencia(): void
    {
        $this->zona('CALLE FICTICIA', '100', 'DEL VALLE CENTRO');
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Ficticia 100', 'colonia' => 'DEL VALLE CENTRO', 'sup_construccion' => 200, 'anio_construccion' => 1962]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::sole();
        $d = \App\Models\DepartamentoProspecto::create(['edificio' => 'X', 'calle' => 'CALLE FICTICIA', 'numero' => '200', 'interior' => 'DPTO 302', 'colonia' => 'DEL VALLE CENTRO', 'm2' => 95]);

        // Cualquier referencia (mayúsculas, minúsculas, dentro de un texto) llega a su inmueble y a su tipo
        $this->assertSame('constructora', \App\Support\RespuestaCarta::resolver(strtolower($p->codigo()))['tipo']);
        $this->assertSame('departamento', \App\Support\RespuestaCarta::resolver('me llegó la carta ' . strtoupper($d->codigo()))['tipo']);
        $p->update(['tipo_carta' => 'residencia']);
        $this->assertSame('residencia', \App\Support\RespuestaCarta::resolver($p->codigo())['tipo']);
        $this->assertNull(\App\Support\RespuestaCarta::resolver('ABC-123456'));

        // El guion nunca da el valor por teléfono
        foreach (['constructora', 'residencia', 'departamento'] as $t) {
            $this->assertStringContainsString('por teléfono', implode(' ', \App\Support\FichaCarta::guion($t)['nunca']));
        }
        $this->assertSame('Calle Ficticia 200, depto. 302', \App\Support\FichaCarta::datos(['tipo' => 'departamento', 'item' => $d])['direccion']);

        foreach (['prospeccion-predios.ficha', 'prospeccion-predios.ficha-buscar', 'prospeccion-predios.ficha-llamada'] as $n) {
            $this->assertContains('viewer', (array) Route::getRoutes()->getByName($n)->gatherMiddleware(), $n);   // CRM con rol
        }
    }

    /** 2026-12-30: Nápoles (Programa Parcial) no trae densidad oficial: entra a carta con m² de construcción, nunca inventa deptos. */
    public function test_napoles_sin_densidad_habla_de_m2_y_no_de_departamentos(): void
    {
        ZonificacionPredio::create(['alcaldia' => 'BENITO JUAREZ', 'calle' => 'CALLE FICTICIA', 'no_externo' => '20', 'colonia' => 'NAPOLES',
            'superficie' => 400, 'uso_descri' => 'Habitacional', 'densidad_d' => null, 'niveles' => '6', 'area_libre' => '20']);
        CatastroPredio::create(['fid' => 9, 'calle_numero' => 'Calle Ficticia 20', 'colonia' => 'NAPOLES', 'sup_terreno' => 400, 'sup_construccion' => 300, 'anio_construccion' => 1960]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::where('colonia', 'NAPOLES')->sole();
        $this->assertNull($p->viviendas);
        $this->assertSame(1920, (int) $p->construible);
        $this->assertTrue($p->apareceEnCarta());
        $this->assertGreaterThan(40, $p->puntaje);   // se ordena con un estimado interno, aunque no se imprima
        $html = app(\App\Services\CartaProspeccionService::class)->html(collect([$p]));
        $this->assertStringContainsString('1,920 m²</b><span>de construcción se podrían hacer', $html);
        $this->assertStringContainsString('por confirmar', $html);
        $this->assertStringNotContainsString('hasta  departamentos', $html);
        $this->assertDoesNotMatchRegularExpression('/hasta\s+departamentos/', $html);
    }

    /** 2026-12-30: campaña piloto — colonias, carta sugerida (con y sin criterios de constructoras) y lote. */
    public function test_campana_piloto_sugiere_la_carta_y_arma_el_lote(): void
    {
        $C = \App\Support\CampanaPiloto::class;
        $this->zona('CALLE GRANDE', '1', 'DEL VALLE CENTRO', 600);     // 12 deptos: constructora
        $this->zona('CALLE CHICA', '2', 'DEL VALLE CENTRO', 150);      // 3 deptos: casa
        $this->zona('CALLE LEJOS', '3', 'PORTALES NORTE', 600);        // fuera de la campaña
        CatastroPredio::create(['fid' => 1, 'calle_numero' => 'Calle Grande 1', 'colonia' => 'DEL VALLE CENTRO', 'sup_terreno' => 600, 'sup_construccion' => 250, 'anio_construccion' => 1960]);
        CatastroPredio::create(['fid' => 2, 'calle_numero' => 'Calle Chica 2', 'colonia' => 'DEL VALLE CENTRO', 'sup_terreno' => 150, 'sup_construccion' => 200, 'anio_construccion' => 1970]);
        CatastroPredio::create(['fid' => 3, 'calle_numero' => 'Calle Lejos 3', 'colonia' => 'PORTALES NORTE', 'sup_terreno' => 600, 'sup_construccion' => 250, 'anio_construccion' => 1960]);
        $this->artisan('predios:prospectos')->assertSuccessful();
        Schema::table('site_settings', fn (Blueprint $t) => $t->text('prospeccion_colonias')->nullable());
        $C::olvidar();

        $grande = PredioProspecto::where('calle', 'CALLE GRANDE')->sole();
        $chica = PredioProspecto::where('calle', 'CALLE CHICA')->sole();
        $this->assertSame('constructora', $C::tipoSugerido($grande));   // sin criterios capturados: regla general
        $this->assertSame('residencia', $C::tipoSugerido($chica));
        $this->assertSame([$grande->id], $C::lote('constructora')->pluck('id')->all());   // Portales queda fuera
        $this->assertSame([$chica->id], $C::lote('residencia')->pluck('id')->all());

        // Con criterios por escrito: solo si alguna constructora lo compraría
        Schema::create('developer_contacts', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('status')->default('active'); $t->text('interest_zones')->nullable();
            $t->unsignedInteger('terreno_min_m2')->nullable(); $t->unsignedInteger('terreno_max_m2')->nullable();
            $t->unsignedTinyInteger('niveles_min')->nullable(); $t->unsignedSmallInteger('viviendas_min')->nullable(); $t->timestamps();
        });
        \App\Models\DeveloperContact::unguard();
        \App\Models\DeveloperContact::create(['name' => 'Constructora Ficticia', 'terreno_min_m2' => 700, 'interest_zones' => ['Del Valle']]);
        $C::olvidar();
        $this->assertSame('residencia', $C::tipoSugerido($grande->fresh()));   // 600 m² < 700: ninguna lo compraría → casa
        \App\Models\DeveloperContact::create(['name' => 'Otra Ficticia', 'terreno_min_m2' => 400, 'interest_zones' => ['Del Valle Centro']]);
        $C::olvidar();
        $this->assertSame('constructora', $C::tipoSugerido($grande->fresh()));
        $this->assertSame(['Otra Ficticia'], $C::compradores($grande->fresh())->pluck('name')->all());

        $C::guardarColonias(['PORTALES NORTE']);
        $this->assertSame(['PORTALES NORTE'], $C::colonias());
        // En Portales ninguna constructora de prueba compra (buscan en Del Valle): ese predio grande va como casa
        $lejos = PredioProspecto::where('calle', 'CALLE LEJOS')->sole();
        $this->assertSame([$lejos->id], $C::lote('residencia')->pluck('id')->all());
        $this->assertSame([], $C::lote('constructora')->pluck('id')->all());
        \App\Models\DeveloperContact::reguard();
    }

    /** 2026-12-30: 🚫 descartar con motivo (plazas, edificios ya construidos…): no vuelve a la lista, ni a lotes, ni al recalcular. */
    public function test_descartar_con_motivo_y_recuperar(): void
    {
        $this->zona('CALLE PLAZA', '5', 'DEL VALLE CENTRO', 3000);
        $this->artisan('predios:prospectos')->assertSuccessful();
        $p = PredioProspecto::where('calle', 'CALLE PLAZA')->sole();
        $p->descartar('comercial', 7);
        $this->artisan('predios:prospectos')->assertSuccessful();          // recalcular no lo regresa
        $p->refresh();
        $this->assertSame(['descartado', 'comercial', 7], [$p->estado, $p->descarte_motivo, $p->descartado_por]);
        $this->assertSame([], \App\Support\CampanaPiloto::lote('constructora')->pluck('id')->all());
        $this->assertSame([], \App\Support\CampanaPiloto::lote('residencia')->pluck('id')->all());
        $p->recuperar();
        $this->assertSame(['nuevo', null], [$p->estado, $p->descarte_motivo]);
        $this->assertContains('viewer', Route::getRoutes()->getByName('prospeccion-predios.descartar')->gatherMiddleware());
    }

    /** 2026-12-30: filtros de la campaña (niveles exactos, uso, sugerida, cartas), orden, y equipamiento sin carta sugerida. */
    public function test_filtros_orden_y_equipamiento(): void
    {
        $this->zona('CALLE H4', '1', 'DEL VALLE CENTRO', 600);
        ZonificacionPredio::create(['alcaldia' => 'BENITO JUAREZ', 'calle' => 'CALLE H6', 'no_externo' => '2', 'colonia' => 'NAPOLES',
            'superficie' => 900, 'uso_descri' => 'Habitacional', 'densidad_d' => '1 Viv c/50 m2 de terreno', 'niveles' => '6', 'area_libre' => '20']);
        ZonificacionPredio::create(['alcaldia' => 'BENITO JUAREZ', 'calle' => 'CALLE ESCUELA', 'no_externo' => '3', 'colonia' => 'DEL VALLE CENTRO',
            'superficie' => 5000, 'uso_descri' => 'Equipamiento', 'densidad_d' => '1 Viv c/50 m2 de terreno', 'niveles' => '4', 'area_libre' => '20']);
        foreach ([['Calle H4 1', 'DEL VALLE CENTRO', 600], ['Calle H6 2', 'NAPOLES', 900], ['Calle Escuela 3', 'DEL VALLE CENTRO', 5000]] as $k => [$cn, $col, $t]) {
            CatastroPredio::create(['fid' => 20 + $k, 'calle_numero' => $cn, 'colonia' => $col, 'sup_terreno' => $t, 'sup_construccion' => 200, 'anio_construccion' => 1960]);
        }
        $this->artisan('predios:prospectos')->assertSuccessful();
        Schema::table('site_settings', fn (Blueprint $t) => $t->text('prospeccion_colonias')->nullable());
        \App\Support\CampanaPiloto::olvidar();

        $escuela = PredioProspecto::where('calle', 'CALLE ESCUELA')->sole();
        $this->assertStringStartsWith('E ', $escuela->clave);
        $this->assertNull(\App\Support\CampanaPiloto::tipoSugerido($escuela));   // equipamiento: se revisa a mano
        $this->assertNotContains($escuela->id, \App\Support\CampanaPiloto::lote('constructora')->pluck('id')->all());

        $ctl = app(\App\Http\Controllers\ProspeccionPredioController::class);
        $filtrar = fn (array $q) => (fn () => $this->filtrar(\Illuminate\Http\Request::create('/', 'GET', $q)))->call($ctl)->pluck('calle')->sort()->values()->all();
        $this->assertSame(['CALLE H6'], $filtrar(['niveles' => ['6']]));
        $this->assertSame(['CALLE ESCUELA', 'CALLE H4', 'CALLE H6'], $filtrar(['niveles' => ['4', '6']]));
        $this->assertSame(['CALLE H4', 'CALLE H6'], $filtrar(['uso' => ['H']]));
        $this->assertSame(['CALLE H6'], $filtrar(['colonia' => ['NAPOLES']]));
        $this->assertSame(['CALLE H4', 'CALLE H6'], $filtrar(['campana' => 1, 'sugerida' => 'constructora', 'cartas' => 'sin']));
        $this->assertSame([], $filtrar(['cartas' => 'respondio']));
        $orden = \App\Http\Controllers\ProspeccionPredioController::ordenar(PredioProspecto::query(), 'terreno')->pluck('calle')->all();
        $this->assertSame('CALLE ESCUELA', $orden[0]);
    }
}
