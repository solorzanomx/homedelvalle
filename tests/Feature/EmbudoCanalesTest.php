<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Http\Controllers\DeveloperContactController;
use App\Models\DeveloperContact;
use App\Support\EmbudoCanales;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Embudo por canal (2026-12-09): cada lead cae en su canal (la prioridad importa: redes y cartas ganan). */
class EmbudoCanalesTest extends TestCase
{
    private function lead(array $a): FormSubmission
    {
        return (new FormSubmission())->forceFill($a + ['payload' => []]);
    }

    public function test_canal_de_cada_lead(): void
    {
        $c = fn (array $a) => EmbudoCanales::canal($this->lead($a));
        $this->assertSame('redes', $c(['form_type' => 'contacto', 'utm_campaign' => 'redes-42', 'source_page' => '/blog/x']));
        $this->assertSame('cartas', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'payload' => ['origen' => 'Carta de prospección (predio #2)']]));
        $this->assertSame('portales', $c(['form_type' => 'inmuebles24']));
        $this->assertSame('portales', $c(['form_type' => 'easybroker']));
        $this->assertSame('ficha_sitio', $c(['form_type' => 'interes_inmueble']));
        $this->assertSame('vende_desarrolladora', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/vende-a-desarrolladora']));
        $this->assertSame('blog', $c(['form_type' => 'vendedor_predio', 'payload' => ['origen' => 'blog_calculadora_sucesion']]));
        $this->assertSame('blog', $c(['form_type' => 'vendedor', 'source_page' => '/blog/cuanto-vale']));
        $this->assertSame('analiza_predio', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/analiza-tu-predio']));
        $this->assertSame('calculadora_valor', $c(['form_type' => 'vendedor', 'payload' => ['origen' => 'calculadora_valor']]));
        $this->assertSame('manual', $c(['form_type' => 'contacto', 'payload' => ['alta_desde' => 'whatsapp_app']]));
        $this->assertSame('sitio', $c(['form_type' => 'contacto', 'source_page' => '/contacto']));
        $this->assertSame(50.0, EmbudoCanales::pct(1, 2));
        $this->assertNull(EmbudoCanales::pct(1, 0));
    }

    /** 2026-12-23: cita, opinión de valor entregada y exclusiva firmada se cuentan por separado (antes revueltas). */
    private function tablas(): void
    {
        $t = fn (string $n, callable $f) => [Schema::dropIfExists($n), Schema::create($n, function (Blueprint $b) use ($f) { $b->id(); $f($b); $b->timestamps(); })];
        $t('form_submissions', fn ($b) => [$b->string('form_type')->nullable(), $b->string('source_page')->nullable(), $b->text('payload')->nullable(),
            $b->string('lead_tag')->nullable(), $b->string('utm_source')->nullable(), $b->string('utm_campaign')->nullable(), $b->unsignedBigInteger('landing_post_id')->nullable(),
            $b->unsignedBigInteger('client_id')->nullable(), $b->unsignedBigInteger('duplicate_of_id')->nullable(), $b->timestamp('responded_at')->nullable(),
            $b->timestamp('contacted_at')->nullable()]);
        $t('interactions', fn ($b) => [$b->string('type'), $b->unsignedBigInteger('form_submission_id')->nullable(), $b->unsignedBigInteger('client_id')->nullable(),
            $b->string('outcome')->nullable(), $b->timestamp('completed_at')->nullable(), $b->timestamp('feedback_submitted_at')->nullable()]);
        $t('properties', fn ($b) => [$b->unsignedBigInteger('client_id')->nullable()]);
        $t('property_valuations', fn ($b) => [$b->unsignedBigInteger('property_id')->nullable(), $b->string('status')->default('draft'), $b->timestamp('delivered_at')->nullable()]);
        $t('captaciones', fn ($b) => [$b->unsignedBigInteger('client_id'), $b->timestamp('etapa4_completed_at')->nullable()]);
        $t('operations', fn ($b) => [$b->string('type'), $b->string('stage')->nullable(), $b->string('status')->nullable(), $b->unsignedBigInteger('client_id')->nullable(),
            $b->unsignedBigInteger('secondary_client_id')->nullable(), $b->unsignedBigInteger('form_submission_id')->nullable(), $b->decimal('commission_amount', 14, 2)->nullable(),
            $b->timestamp('closed_at')->nullable(), $b->timestamp('completed_at')->nullable(), $b->timestamp('cancelled_at')->nullable()]);
        $t('purchase_offers', fn ($b) => [$b->unsignedBigInteger('client_id')->nullable()]);
        $t('rental_processes', fn ($b) => [$b->string('stage')->nullable(), $b->string('status')->nullable(), $b->unsignedBigInteger('owner_client_id')->nullable(),
            $b->unsignedBigInteger('tenant_client_id')->nullable(), $b->decimal('commission_amount', 14, 2)->nullable(), $b->unsignedBigInteger('operation_id')->nullable(),
            $b->timestamp('completed_at')->nullable(), $b->timestamp('cancelled_at')->nullable()]);
        $t('clients', fn ($b) => [$b->text('interest_types')->nullable()]);
    }

    public function test_etapas_del_dueno_por_separado_y_rango_de_fechas(): void
    {
        $this->tablas();
        $lead = fn (int $cliente, string $cuando) => DB::table('form_submissions')->insertGetId(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO',
            'source_page' => '/analiza-tu-predio', 'payload' => '[]', 'client_id' => $cliente ?: null, 'responded_at' => $cliente ? now() : null, 'created_at' => $cuando]);
        $lead(1, '2026-12-24 10:00');   // cita + opinión entregada + Acuerdo firmado
        $lead(2, '2026-12-26 10:00');   // solo cita
        $lead(3, '2026-12-27 10:00');   // opinión en borrador: no cuenta como entregada
        $lead(0, '2026-12-28 10:00');   // no contestó
        $lead(4, '2026-11-01 10:00');   // fuera del rango
        DB::table('interactions')->insert([['type' => 'visit', 'client_id' => 1], ['type' => 'visit', 'client_id' => 2]]);
        DB::table('properties')->insert([['id' => 10, 'client_id' => 1], ['id' => 30, 'client_id' => 3]]);
        DB::table('property_valuations')->insert([['property_id' => 10, 'status' => 'delivered', 'delivered_at' => now()], ['property_id' => 30, 'status' => 'draft', 'delivered_at' => null]]);
        DB::table('captaciones')->insert(['client_id' => 1, 'etapa4_completed_at' => now()]);

        $r = EmbudoCanales::calcular(\Carbon\Carbon::parse('2026-12-24'), \Carbon\Carbon::parse('2026-12-31 23:59'));
        $tot = $r['total'];
        $this->assertSame([4, 3, 2, 1, 1, 1, 0], [$tot['leads'], $tot['contesto'], $tot['cita'], $tot['opinion'], $tot['exclusiva'], $tot['trato'], $tot['cierre']]);
        $this->assertSame('analiza_predio', $r['filas'][0]['canal']);
    }

    /**
     * Tres embudos (2026-12-23): el comprador que visita un depa ya no es «Cita» de un dueño; lo legal tiene sus pasos;
     * el lead sin tipo que ya es cliente se ubica por lo marcado en su ficha; una visita cancelada no cuenta.
     */
    public function test_tres_embudos_separados(): void
    {
        $this->tablas();
        $ins = fn (array $a) => DB::table('form_submissions')->insertGetId($a + ['payload' => '[]', 'created_at' => '2026-12-20 10:00']);
        // Comprador de portal con visita hecha y oferta
        $ins(['form_type' => 'inmuebles24', 'client_id' => 1, 'responded_at' => now(), 'contacted_at' => '2026-12-21 10:00']);
        DB::table('interactions')->insert(['type' => 'visit', 'client_id' => 1, 'completed_at' => now()]);
        DB::table('purchase_offers')->insert(['client_id' => 1]);
        // Inquilino de portal con visita CANCELADA: no cuenta
        $ins(['form_type' => 'easybroker', 'client_id' => 2, 'responded_at' => now()]);
        DB::table('interactions')->insert(['type' => 'visit', 'client_id' => 2, 'outcome' => 'cancelada']);
        // Dueño que renta: exclusiva (trato de renta como propietario) cuenta como precio acordado
        $ins(['form_type' => 'propietario_renta', 'client_id' => 3, 'responded_at' => now()]);
        DB::table('rental_processes')->insert(['stage' => 'publicacion', 'owner_client_id' => 3]);
        // Herencia con Panorama enviado y honorarios aceptados
        $ins(['form_type' => 'contacto', 'client_id' => 4, 'responded_at' => now(),
            'payload' => json_encode(['panorama' => ['enviado_at' => '2026-12-22 10:00', 'cotizacion_estado' => 'acepto', 'cotizado' => 10000]])]);
        // Contacto general que ya es cliente y quiere vender → dueños; otro sin nada → sin tipo
        DB::table('clients')->insert([['id' => 5, 'interest_types' => '["venta"]'], ['id' => 6, 'interest_types' => null]]);
        $ins(['form_type' => 'contacto', 'source_page' => '/contacto', 'client_id' => 5]);
        $ins(['form_type' => 'contacto', 'source_page' => '/contacto', 'client_id' => 6]);

        $r = EmbudoCanales::calcular(\Carbon\Carbon::parse('2026-12-01'), \Carbon\Carbon::parse('2026-12-31'));
        $s = $r['segmentos'];

        $c = $s['compradores']['total'];
        $this->assertSame([2, 2, 1, 1, 1, 0], [$c['leads'], $c['contesto'], $c['visita'], $c['visita_hecha'], $c['oferta'], $c['cierre']]);
        $this->assertSame(50.0, $s['compradores']['contactados_pct']);
        $this->assertSame(1.0, $s['compradores']['mediana_horas']);   // llegó en domingo, se contactó el lunes 10:00 = 1 h hábil (no 24)

        $d = $s['duenos']['total'];
        $this->assertSame([2, 1, 1, 1, 0], [$d['leads'], $d['cita'], $d['opinion'], $d['exclusiva'], $d['cierre']]);

        $l = $s['legal']['total'];
        $this->assertSame([1, 1, 1, 1, 0], [$l['leads'], $l['llamada'], $l['panorama'], $l['acepto'], $l['exclusiva']]);
        $this->assertSame(10000.0, $l['honorarios']);

        $this->assertSame(1, $s['otros']['total']['leads']);
        // El embudo de siempre sigue sumando a todos (6 personas)
        $this->assertSame(6, $r['total']['leads']);
    }

    public function test_segmento_de_cada_lead(): void
    {
        $seg = fn (array $a) => EmbudoCanales::segmento($this->lead($a));
        $this->assertSame('compradores', $seg(['form_type' => 'inmuebles24']));
        $this->assertSame('compradores', $seg(['form_type' => 'interes_inmueble']));
        $this->assertSame('compradores', $seg(['form_type' => 'arrendatario']));
        $this->assertSame('duenos', $seg(['form_type' => 'vendedor']));
        $this->assertSame('duenos', $seg(['form_type' => 'propietario_renta']));
        $this->assertSame('duenos', $seg(['form_type' => 'vendedor', 'payload' => ['origen' => 'calculadora_valor']]));
        $this->assertSame('legal', $seg(['form_type' => 'vendedor_predio', 'payload' => ['origen' => 'blog_calculadora_sucesion']]));
        $this->assertSame('legal', $seg(['form_type' => 'contacto', 'payload' => ['panorama' => ['tipo' => 'juicio']]]));
        $this->assertSame('otros', $seg(['form_type' => 'contacto', 'source_page' => '/contacto']));
        $this->assertSame('duenos', EmbudoCanales::segmentoPorInteres(['renta_propietario']));
        $this->assertSame('compradores', EmbudoCanales::segmentoPorInteres(['compra']));
        $this->assertNull(EmbudoCanales::segmentoPorInteres([]));
        // Cada embudo tiene sus pasos y todos empiezan en Leads
        foreach (EmbudoCanales::ETAPAS_SEGMENTO as $k => $etapas) {
            $this->assertArrayHasKey($k, EmbudoCanales::SEGMENTOS);
            $this->assertSame('leads', array_key_first($etapas));
        }
        $this->assertArrayNotHasKey('opinion', EmbudoCanales::ETAPAS_SEGMENTO['compradores']);   // al comprador no se le entrega opinión
        // La pantalla muestra el embudo elegido: sus filas/total van antes que los de todo junto (con «+» gana la izquierda)
        $this->assertStringContainsString("'total' => \$sg['total']] + \$r", file_get_contents(app_path('Http/Controllers/Admin/EmbudoController.php')));
    }

    /** Criterios de constructora por escrito (2026-12-23): la zonificación de SEDUVI lleva diagonales y no se parte. */
    public function test_criterios_de_constructora(): void
    {
        $req = Request::create('/', 'POST', ['name' => 'Adquisiciones', 'status' => 'active', 'zonificacion' => 'h/5/20, H/6/Z; H/6/Z',
            'terreno_min_m2' => 280, 'niveles_min' => 5, 'frente_min_m' => '10', 'budget_min' => 15000000, 'budget_max' => 30000000,
            'forma_pago' => 'contado', 'criterios_confirmados_at' => '2026-12-23']);
        $m = new \ReflectionMethod(DeveloperContactController::class, 'validated');
        $datos = $m->invoke(new DeveloperContactController(), $req);
        $this->assertSame(['H/5/20', 'H/6/Z'], $datos['zonificacion']);

        $c = (new DeveloperContact())->forceFill($datos);
        $this->assertSame('280+ m² · H/5/20, H/6/Z · 5+ niveles · frente 10+ m · $15–30 M · contado', $c->criterios());
        $this->assertTrue($c->tieneCriterios());
        $this->assertFalse((new DeveloperContact())->forceFill(['terreno_min_m2' => 280])->tieneCriterios());   // sin fecha = no por escrito
    }
}
