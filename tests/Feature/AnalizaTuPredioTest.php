<?php

namespace Tests\Feature;

use App\Events\FormSubmitted;
use App\Livewire\Forms\PredioAnalyzer;
use App\Models\CatastroPredio;
use App\Models\FormSubmission;
use App\Models\ZonificacionPredio;
use App\Services\AutomationEngine;
use App\Services\EmailService;
use App\Services\SpamProtectionService;
use App\Support\AnalisisPredio;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Analiza tu predio" (docs/funcionalidades/analiza-tu-predio.md). Protege:
 *  - adelanto gratis (zonificación, terreno, nivel) y lo demás bloqueado hasta dejar datos;
 *  - el lead llega con el análisis en el payload y su temperatura (caliente solo dueño/heredero + pronto + potencial);
 *  - NUNCA pesos en pantalla ni en el correo;
 *  - dirección no encontrada también captura (revisión a mano);
 *  - límite de búsquedas por IP (la base de SEDUVI/catastro no se deja raspar).
 * Datos ficticios (repo público): "Calle Ficticia 100".
 */
class AnalizaTuPredioTest extends TestCase
{
    public array $correos = [];

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([FormSubmitted::class]);
        RateLimiter::clear('predio-lookup:127.0.0.1');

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
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id(); $t->string('form_type'); $t->string('source_page')->nullable(); $t->string('full_name');
            $t->string('email')->nullable(); $t->string('phone'); $t->json('payload')->nullable(); $t->string('lead_tag')->nullable();
            $t->string('client_type')->nullable(); $t->string('lead_temperature')->default('warm'); $t->string('property_type')->nullable();
            $t->string('status')->default('new'); $t->string('utm_source')->nullable(); $t->string('utm_medium')->nullable();
            $t->string('utm_campaign')->nullable(); $t->string('referrer')->nullable(); $t->unsignedBigInteger('landing_post_id')->nullable();
            $t->string('landing_label')->nullable(); $t->string('ip')->nullable(); $t->string('user_agent')->nullable(); $t->timestamps();
        });
        Schema::create('legal_documents', function (Blueprint $t) {
            $t->id(); $t->string('type')->nullable(); $t->string('status')->nullable(); $t->unsignedBigInteger('current_version_id')->nullable();
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id(); $t->string('whatsapp_number')->nullable(); $t->string('contact_phone')->nullable(); $t->timestamps();
        });
        \DB::table('site_settings')->insert(['whatsapp_number' => '55 1234 5678']);
        (require database_path('migrations/2026_11_28_130000_create_predio_prospectos_table.php'))->up();
        (require database_path('migrations/2026_11_28_160000_add_cruce_to_predio_prospectos.php'))->up();
        (require database_path('migrations/2026_12_09_110000_add_secuencia_cartas_to_predio_prospectos.php'))->up();

        $this->app->instance(SpamProtectionService::class, new class extends SpamProtectionService {
            public function __construct() {}
            public function check(array $data, ?string $recaptchaToken, string $ip, string $action = 'contact'): array { return ['pass' => true]; }
        });
        $this->app->instance(AutomationEngine::class, \Mockery::mock(AutomationEngine::class)->shouldIgnoreMissing());
        $test = $this;
        $this->app->instance(EmailService::class, new class($test) extends EmailService {
            public function __construct(private $test) {}
            public function send(string $to, string $subject, string $htmlBody, ?string $toName = null, ?string $textBody = null, ?\App\Models\User $sender = null, array $attachments = [], ?int $messageRowId = null): bool
            {
                $this->test->correos[] = compact('to', 'subject', 'htmlBody');
                return true;
            }
        });
    }

    private function sembrarPredio(): void
    {
        ZonificacionPredio::create([
            'alcaldia' => 'BENITO JUAREZ', 'calle' => 'CALLE FICTICIA', 'no_externo' => '100', 'colonia' => 'DEL VALLE CENTRO',
            'codigo_postal' => '3100', 'superficie' => 330, 'uso_descri' => 'Habitacional', 'densidad_d' => 'M (1 viv c/50 m2)',
            'niveles' => '4', 'area_libre' => '20',
        ]);
        CatastroPredio::create([
            'fid' => 9001, 'fid_2' => 1, 'calle_numero' => 'CALLE FICTICIA 100', 'colonia' => 'DEL VALLE CENTRO',
            'sup_terreno' => 330, 'sup_construccion' => 200, 'anio_construccion' => 1962,
        ]);
    }

    public function test_analisis_usa_los_numeros_de_la_ficha_tecnica_y_nunca_pesos(): void
    {
        $a = AnalisisPredio::desdeFicha([
            'direccion' => 'CALLE FICTICIA 100', 'colonia' => 'DEL VALLE CENTRO', 'uso' => 'Habitacional',
            'terreno' => 330, 'niveles' => 4, 'area_libre' => 20, 'construible' => 1056, 'viviendas' => 7,
            'construccion_total' => 200, 'anio' => 1962, 'es_condominio' => false, 'valor_unitario_suelo' => 9999,
        ]);
        $this->assertSame('H 4/20', $a['clave']);
        $this->assertSame('alto', $a['nivel']);
        $this->assertEquals(845, $a['vendibles']);          // 1,056 × 80%
        $this->assertEquals(5.3, $a['multiplo']);
        $this->assertArrayNotHasKey('valor_unitario_suelo', $a);
        $this->assertArrayNotHasKey('precio_m2_terreno', $a);

        $cond = AnalisisPredio::desdeFicha(['uso' => 'Habitacional', 'terreno' => 330, 'niveles' => 4, 'area_libre' => 20, 'es_condominio' => true, 'cuentas' => 6]);
        $this->assertSame('condominio', $cond['nivel']);
    }

    /**
     * 2026-12-09: /vende-a-desarrolladora usa el mismo motor (modo «vende»): calle y número → ve cuántos departamentos
     * SIN candado → nombre + WhatsApp (correo e interés opcionales) → análisis completo y «hoy te escribimos». Nunca pesos.
     */
    public function test_modo_vende_a_desarrolladora(): void
    {
        $this->sembrarPredio();

        $lw = Livewire::test(PredioAnalyzer::class, ['modo' => 'vende'])
            ->assertSet('vende', true)
            ->assertSee('Descubre cuánto vale tu predio')
            ->set('calle', 'Ficticia')->set('numero', '100')
            ->call('buscar')
            ->assertSet('paso', 'adelanto')
            ->assertSee('hasta 7 departamentos')            // se da primero, sin pedir datos
            ->assertSee('Quiero saber cuánto vale mi predio')
            ->assertDontSee('Superficie de terreno aprox');

        $lw->set('nombre', 'Persona Prueba')->set('whatsapp', '5512345678')->set('interes', 'oferta')
            ->call('desbloquear')
            ->assertHasNoErrors()
            ->assertSet('paso', 'resultado')
            ->assertSee('Hoy te escribimos por WhatsApp')
            ->assertSee('1,056 m²');

        $lead = FormSubmission::sole();
        $this->assertSame('/vende-a-desarrolladora', $lead->source_page);
        $this->assertSame('hot', $lead->lead_temperature);        // ya le ofrecieron comprarla
        $this->assertNull($lead->email);
        $this->assertSame('Vende a desarrolladora', $lead->payload['origen']);
        $this->assertSame('Me ofrecieron comprarla', $lead->payload['le_interesa']);
        $this->assertCount(0, $this->correos);                   // sin correo no se manda resumen
        $this->assertStringNotContainsString('$', strip_tags($lw->html()));
    }

    public function test_adelanto_gratis_y_datos_desbloquean_el_analisis_y_crean_el_lead(): void
    {
        $this->sembrarPredio();

        $lw = Livewire::test(PredioAnalyzer::class)
            ->set('calle', 'Ficticia')->set('numero', '100')
            ->call('buscar')
            ->assertSet('paso', 'adelanto')
            ->assertSee('H 4/20')
            ->assertSee('Potencial alto para desarrollo')
            ->assertDontSee('7 viviendas');   // bloqueado hasta dejar datos

        $lw->set('nombre', 'Persona Prueba')->set('email', 'prueba@example.com')->set('whatsapp', '5512345678')
            ->set('relacion', 'heredero')->set('intencion', 'pronto')->set('aviso', true)
            ->call('desbloquear')
            ->assertSet('paso', 'resultado')
            ->assertSee('hasta 7 viviendas')
            ->assertSee('1,056 m²')                 // en pantalla sí va el análisis completo
            ->assertSee('Estimado preliminar');

        $lead = FormSubmission::sole();
        $this->assertSame('vendedor_predio', $lead->form_type);
        $this->assertSame('LEAD_ANALIZA_PREDIO', $lead->lead_tag);
        $this->assertSame('hot', $lead->lead_temperature);
        $this->assertSame('H 4/20', $lead->payload['zonificacion']);
        $this->assertSame(7, $lead->payload['viviendas_permitidas']);
        $this->assertSame('Soy heredero / está en sucesión', $lead->payload['relacion']);

        // El WhatsApp lo abre el cliente, con su folio
        $this->assertStringContainsString('wa.me/525512345678', $lw->get('waUrl'));
        $this->assertStringContainsString(rawurlencode($lw->get('folio')), $lw->get('waUrl'));

        // Correo con el análisis y la liga firmada; nunca pesos
        $this->assertCount(1, $this->correos);
        $html = $this->correos[0]['htmlBody'];
        // Correo (2026-12-21, lead 386: «no contiene mucha información»): zonificación, deptos, m² construibles y veces
        // lo construido, marcado como preliminar. Nunca la dirección exacta ni la construcción actual.
        $this->assertStringContainsString('hasta 7', $html);
        $this->assertStringContainsString('estimado preliminar', $html);
        $this->assertStringContainsString('1,056 m²', $html);
        $this->assertStringNotContainsString('200 m', $html);
        $this->assertStringContainsString('Te contactamos', $html);
        $this->assertStringNotContainsString('FICTICIA', strtoupper($html));
        $this->assertStringContainsString('signature=', $html);
        $this->assertStringNotContainsString('$', strip_tags($html));
        $this->assertStringNotContainsString('$', strip_tags($lw->html()));
    }

    public function test_direccion_no_encontrada_tambien_captura_para_revision_a_mano(): void
    {
        Livewire::test(PredioAnalyzer::class)
            ->set('calle', 'Inexistente')->set('numero', '1')
            ->call('buscar')
            ->assertSet('noEncontrado', true)
            ->set('nombre', 'Persona Prueba')->set('email', 'prueba@example.com')->set('whatsapp', '5512345678')
            ->set('relacion', 'dueno')->set('intencion', 'despues')->set('aviso', true)
            ->call('desbloquear')
            ->assertSet('paso', 'resultado');

        $lead = FormSubmission::sole();
        $this->assertSame('no — revisar a mano', $lead->payload['encontrado_en_seduvi']);
        $this->assertSame('Inexistente 1', $lead->payload['direccion_escrita']);
    }

    public function test_temperatura_del_lead(): void
    {
        $this->assertSame('hot', PredioAnalyzer::temperatura('dueno', 'pronto', 'alto'));
        $this->assertSame('hot', PredioAnalyzer::temperatura('familiar', 'pronto', 'medio'));
        $this->assertSame('warm', PredioAnalyzer::temperatura('dueno', 'despues', 'alto'));
        $this->assertSame('cold', PredioAnalyzer::temperatura('broker', 'pronto', 'alto'));
        $this->assertSame('cold', PredioAnalyzer::temperatura('curiosidad', 'pronto', 'alto'));
        $this->assertSame('cold', PredioAnalyzer::temperatura('dueno', 'solo_saber', 'bajo'));
    }

    public function test_limite_de_busquedas_por_ip(): void
    {
        $this->sembrarPredio();
        $lw = Livewire::test(PredioAnalyzer::class)->set('calle', 'Ficticia')->set('numero', '100');
        for ($i = 0; $i < PredioAnalyzer::BUSQUEDAS_POR_HORA; $i++) {
            $lw->call('buscar')->call('otraDireccion')->set('calle', 'Ficticia')->set('numero', '100');
        }
        $lw->call('buscar')->assertSet('paso', 'buscar')->assertSee('muchas búsquedas');
    }

    public function test_reporte_solo_con_liga_firmada(): void
    {
        $route = Route::getRoutes()->getByName('landing.analiza-predio.reporte');
        $this->assertContains('signed', $route->gatherMiddleware());
        $this->assertNotNull(Route::getRoutes()->getByName('landing.analiza-predio'));
    }

    public function test_qr_de_la_carta_abre_el_predio_y_al_dejar_datos_lo_marca_interesado(): void
    {
        $this->sembrarPredio();
        \App\Models\PredioProspecto::forceCreate(['clave_predio' => 'FICTICIA|100|DEL VALLE CENTRO', 'calle' => 'CALLE FICTICIA', 'numero' => '100',
            'colonia' => 'DEL VALLE CENTRO', 'nivel' => 'alto', 'viviendas' => 7, 'estado' => 'en_campana']);
        $p = \App\Models\PredioProspecto::sole();

        Livewire::withQueryParams(['c' => $p->codigo()])->test(PredioAnalyzer::class)
            ->assertSet('paso', 'adelanto')
            ->assertSee('H 4/20')
            ->set('nombre', 'Persona Prueba')->set('email', 'prueba@example.com')->set('whatsapp', '5512345678')
            ->set('relacion', 'dueno')->set('intencion', 'despues')->set('aviso', true)
            ->call('desbloquear')
            ->assertSet('paso', 'resultado');

        $this->assertStringContainsString('Carta de prospección', FormSubmission::sole()->payload['origen']);
        $this->assertSame('interesado', $p->fresh()->estado);
        $this->assertStringContainsString('respondió la carta', $p->fresh()->notas);

        // 2026-12-09: quien llega por la carta ve sus números sin candado, de «usted», y solo deja nombre + WhatsApp
        $p->update(['estado' => 'en_campana']);
        FormSubmission::query()->delete();
        Livewire::withQueryParams(['c' => strtoupper($p->codigo())])->test(PredioAnalyzer::class)
            ->assertSet('deCarta', true)
            ->assertSee('Los datos de su predio')
            ->assertSee('¿Cuánto vale su casa como terreno?')
            ->assertSee('hasta 7 viviendas')          // ya lo tiene en papel: sin candado
            ->assertDontSee('Ver mi análisis completo')
            ->set('nombre', 'Persona Prueba')->set('whatsapp', '5512345678')->set('interes', 'permuta')->set('aviso', true)
            ->call('desbloquear')
            ->assertHasNoErrors()
            ->assertSet('paso', 'resultado')
            ->assertSee('para acordar el día de la visita');
        $lead = FormSubmission::sole();
        $this->assertNull($lead->email);
        $this->assertSame('hot', $lead->lead_temperature);
        $this->assertSame('Cambiarla por departamentos (permuta)', $lead->payload['le_interesa']);
        $this->assertStringContainsString('ref. ' . strtoupper($p->codigo()), $lead->payload['origen']);

        // Código alterado: no precarga nada
        Livewire::withQueryParams(['c' => 'abc-123456'])->test(PredioAnalyzer::class)->assertSet('paso', 'buscar');
    }
}
