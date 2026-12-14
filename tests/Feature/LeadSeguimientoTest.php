<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\User;
use App\Support\LeadResumen;
use App\Support\LeadSeguimiento;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Seguimiento de leads (2026-11-28). docs/funcionalidades/leads-seguimiento.md
 * Protege:
 *  - cada intento queda como Interaction (form_submission_id) con outcome → pasa al cliente al convertir;
 *  - plazos 1 → 3 → 7 días; al 4.º intento sin respuesta no se programa y se sugiere cerrar/correo;
 *  - "Contestó" reinicia el contador; "No le interesa"/"Número equivocado" cierran con motivo;
 *  - la ficha muestra lo que pidió en español y esconde lo técnico (ip, ai_*, ids).
 */
class LeadSeguimientoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id(); $t->string('form_type'); $t->string('source_page')->nullable(); $t->string('full_name');
            $t->string('email')->nullable(); $t->string('phone')->nullable(); $t->json('payload')->nullable(); $t->string('lead_tag')->nullable();
            $t->string('client_type')->nullable(); $t->string('lead_temperature')->nullable(); $t->string('status')->default('new');
            $t->decimal('budget_min', 14, 2)->nullable(); $t->decimal('budget_max', 14, 2)->nullable();
            $t->unsignedBigInteger('landing_post_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable();
            $t->string('utm_source')->nullable(); $t->string('utm_medium')->nullable(); $t->string('utm_campaign')->nullable();
            $t->string('referrer')->nullable(); $t->string('ip')->nullable(); $t->text('notes')->nullable(); $t->unsignedBigInteger('assigned_to')->nullable(); $t->unsignedBigInteger('duplicate_of_id')->nullable();
            $t->dateTime('contacted_at')->nullable(); $t->dateTime('seen_at')->nullable(); $t->timestamps();
        });
        Schema::create('interactions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('form_submission_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('property_id')->nullable();
            $t->string('type'); $t->text('description')->nullable(); $t->dateTime('scheduled_at')->nullable(); $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); $t->timestamps(); });
        (require database_path('migrations/2026_11_28_230000_add_seguimiento_to_form_submissions.php'))->up();
        (require database_path('migrations/2026_12_02_130000_add_nutricion_to_form_submissions.php'))->up();
        (require database_path('migrations/2026_12_14_150000_leads_sin_whatsapp.php'))->up();
        Carbon::setTestNow('2026-11-28 12:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function lead(array $attrs = []): FormSubmission
    {
        return FormSubmission::withoutEvents(fn () => FormSubmission::create($attrs + [
            'form_type' => 'vendedor', 'full_name' => 'Lead Ficticio', 'phone' => '5500000000', 'source_page' => '/vende',
            'payload' => ['colonia' => 'Colonia Ficticia', 'tipo_inmueble' => 'casa'],
        ]));
    }

    public function test_plazos_y_cierre_por_intentos_sin_respuesta(): void
    {
        $u = new User(); $u->id = 7;
        $l = $this->lead();

        LeadSeguimiento::registrar($l, 'whatsapp_enviado', null, $u);
        $l->refresh();
        $this->assertSame('contacted', $l->status);
        $this->assertNotNull($l->contacted_at);
        $this->assertSame(1, $l->unanswered_attempts);
        $this->assertSame('2026-12-01', $l->next_follow_up_at->toDateString());   // día 3

        LeadSeguimiento::registrar($l, 'llamada_sin_respuesta', 'Buzón', $u);
        $this->assertSame('2026-12-02', $l->fresh()->next_follow_up_at->toDateString());   // +4 (día 7 si se hizo a tiempo)
        $this->assertNull(LeadSeguimiento::sugerencia($l->fresh())[1]);                      // avisa: el siguiente es el último
        LeadSeguimiento::registrar($l->fresh(), 'llamada_sin_respuesta', null, $u);
        $this->assertSame('2026-12-05', $l->fresh()->next_follow_up_at->toDateString());   // +7 (día 14: decidir)
        $this->assertSame('nutrir', LeadSeguimiento::sugerencia($l->fresh())[1]);           // día 14: nutrir (antes cerrar; cerrar sigue en el aviso)

        LeadSeguimiento::registrar($l->fresh(), 'llamada_sin_respuesta', null, $u);
        $l->refresh();
        $this->assertSame(4, $l->unanswered_attempts);
        $this->assertNull($l->next_follow_up_at);                                            // ya no se programa

        $l->update(['email' => 'persona@correo-real.mx']);
        $this->assertSame('nutrir', LeadSeguimiento::sugerencia($l->fresh())[1]);           // con correo: la nutrición le llega por correo

        // Los intentos quedan como interacciones del lead (pasan al cliente al convertir)
        $this->assertSame(4, \App\Models\Interaction::where('form_submission_id', $l->id)->whereNotNull('outcome')->count());
        // La nota del intento sale en el historial sin repetir la etiqueta
        $tl = LeadResumen::timeline($l, \App\Models\Interaction::where('form_submission_id', $l->id)->get(), collect());
        $this->assertTrue($tl->contains(fn ($x) => $x['titulo'] === 'Llamé, no contestó' && $x['detalle'] === 'Buzón'));
        $this->assertSame(1, $tl->where('tipo', 'Llegó')->count());
    }

    public function test_contesto_reinicia_y_no_interesa_cierra(): void
    {
        $u = new User(); $u->id = 7;
        $l = $this->lead();
        LeadSeguimiento::registrar($l, 'llamada_sin_respuesta', null, $u);
        LeadSeguimiento::registrar($l->fresh(), 'contesto', null, $u);
        $l->refresh();
        $this->assertSame(0, $l->unanswered_attempts);
        $this->assertNotNull($l->responded_at);
        $this->assertSame('2026-11-30', $l->next_follow_up_at->toDateString());

        LeadSeguimiento::registrar($l, 'no_interesa', null, $u);
        $l->refresh();
        $this->assertSame('lost', $l->status);
        $this->assertSame('no_interesa', $l->lost_reason);
        $this->assertNull($l->next_follow_up_at);
        $this->assertNull(LeadSeguimiento::sugerencia($l));

        $otro = $this->lead();
        LeadSeguimiento::cerrar($otro, 'no_responde', $u);
        $this->assertSame(['lost', 'no_responde'], [$otro->fresh()->status, $otro->fresh()->lost_reason]);
    }

    public function test_ficha_legible_sin_datos_tecnicos(): void
    {
        $l = $this->lead(['payload' => [
            'colonia' => 'Colonia Ficticia', 'tipo_inmueble' => 'casa', 'timing' => '1_3_meses',
            'ai_resumen' => 'x', 'ip' => '1.2.3.4', 'propiedad_local_id' => 9, 'mensaje' => 'Hola',
        ]]);

        $this->assertSame('Vender casa en Colonia Ficticia', LeadResumen::queQuiere($l));
        $pedido = collect(LeadResumen::pedido($l))->pluck(1, 0);
        $this->assertSame('1–3 meses', $pedido['Cuándo']);
        $this->assertSame('Hola', $pedido['Mensaje']);
        $this->assertFalse($pedido->has('Ai resumen'));
        $this->assertFalse($pedido->has('Ip'));
        $this->assertFalse($pedido->has('Propiedad local id'));
        $this->assertArrayHasKey('propiedad_local_id', LeadResumen::tecnico($l));

        // 2026-12-09: cantidades con comas (dinero con $), nunca teléfonos, CP ni conteos
        $n = new \App\Models\FormSubmission(['payload' => ['valor_inmueble' => '2000000', 'estimado_min' => 135000, 'num_herederos' => 3, 'cp' => '03100', 'superficie' => '12500']]);
        $p = collect(LeadResumen::pedido($n))->pluck(1, 0);
        $this->assertSame('$2,000,000', $p['Valor inmueble']);
        $this->assertSame('$135,000', $p['Estimado min']);
        $this->assertSame('3', $p['Num herederos']);
        $this->assertSame('03100', $p['C.P.']);
        $this->assertSame('12,500', $p['Superficie']);

        $this->assertSame('5512345678', LeadResumen::tel10('+52 1 55 1234 5678'));
        $this->assertNull(LeadResumen::correoReal('alguien@example.com'));
    }

    public function test_bandejas_origen_y_duplicados(): void
    {
        $u = new User(); $u->id = 7;
        $nuevo = $this->lead(['phone' => '55 0000 2222']);
        $dup = $this->lead(['phone' => '+52 1 55 0000 2222', 'form_type' => 'contacto']);
        $sinResp = $this->lead(['phone' => '5500003333']);
        LeadSeguimiento::registrar($sinResp, 'llamada_sin_respuesta', null, $u, now()->subDays(3));   // seguimiento vencido
        $perdido = $this->lead(['phone' => '5500004444']);
        LeadSeguimiento::cerrar($perdido, 'no_responde', $u);
        $carta = $this->lead(['phone' => '5500005555', 'payload' => ['origen' => 'Carta de prospección (predio #1)']]);
        $manual = $this->lead(['phone' => '5500006666', 'payload' => ['alta_manual' => true]]);
        $portal = $this->lead(['phone' => '5500007777', 'form_type' => 'easybroker']);

        $ids = fn (string $b) => LeadResumen::aplicarBandeja(FormSubmission::query(), $b)->pluck('id')->sort()->values()->all();
        $this->assertSame([$nuevo->id, $dup->id, $carta->id, $manual->id, $portal->id], $ids('por_contactar'));
        $this->assertSame([$sinResp->id], $ids('hoy'));
        $this->assertSame([$sinResp->id], $ids('sin_respuesta'));
        $this->assertSame([$perdido->id], $ids('perdidos'));

        $orig = fn (string $o) => LeadResumen::aplicarOrigen(FormSubmission::query(), $o)->pluck('id')->all();
        $this->assertSame([$carta->id], $orig('cartas'));
        $this->assertSame([$manual->id], $orig('manual'));
        $this->assertSame([$portal->id], $orig('portales'));
        $this->assertNotContains($carta->id, $orig('sitio'));
        $this->assertContains($nuevo->id, $orig('sitio'));

        $d = LeadResumen::duplicadosDe(FormSubmission::whereIn('id', [$nuevo->id, $sinResp->id])->get());
        $this->assertSame(1, $d[$nuevo->id]);    // mismo número con otro formato
        $this->assertSame(0, $d[$sinResp->id]);
    }

    public function test_notas_temperatura_y_contacto(): void
    {
        $u = new User(); $u->id = 7;
        $l = $this->lead();
        LeadSeguimiento::nota($l, 'Llamó en la mañana', $u);
        LeadSeguimiento::nota($l->fresh(), 'Quiere visitar el sábado', $u);
        $l->refresh();
        $this->assertSame(2, substr_count($l->notes, "\n") + 1);                // las dos van al texto de la IA
        $this->assertStringContainsString('Quiere visitar el sábado', $l->notes);

        // Una nota interna no cuenta como "último contacto"
        $int = \App\Models\Interaction::where('form_submission_id', $l->id)->get();
        $this->assertNull(LeadResumen::ultimoContacto($l, $int, collect()));
        LeadSeguimiento::registrar($l, 'llamada_sin_respuesta', null, $u);
        $int = \App\Models\Interaction::where('form_submission_id', $l->id)->get();
        $this->assertSame('Llamé, no contestó', LeadResumen::ultimoContacto($l->fresh(), $int, collect())['canal']);

        // Temperatura del lead → la del cliente al convertir (antes se copiaba "warm" y Clientes no la mostraba)
        $this->assertSame('caliente', LeadSeguimiento::temperaturaCliente('hot'));
        $this->assertSame('tibio', LeadSeguimiento::temperaturaCliente('warm'));
        $this->assertSame('frio', LeadSeguimiento::temperaturaCliente('frio'));
        $this->assertNull(LeadSeguimiento::temperaturaCliente(null));
    }

    public function test_mensaje_de_whatsapp_cambia_con_cada_toque(): void
    {
        $asesor = new User(['name' => 'Alejandro Prueba']);
        $u = new User(); $u->id = 7;
        $l = $this->lead(['full_name' => 'Persona Ficticia', 'form_type' => 'comprador', 'payload' => ['colonia' => 'Colonia Ficticia']]);
        $msg = fn () => \App\Support\LeadWhatsAppMessage::build($l->fresh(), $asesor);

        $m1 = $msg();
        // 2026-12-14 (EstiloMensajes): saludo según la hora y «Te saluda {nombre completo}», nunca «Hola, soy… vi que…»
        $this->assertMatchesRegularExpression('/^Buen(os días|as tardes|as noches), Persona\. Te saluda Alejandro, de Home del Valle\./u', $m1);
        $this->assertNull(\App\Support\EstiloMensajes::prohibida($m1));
        $this->assertStringNotContainsString('somos', $m1);

        LeadSeguimiento::registrar($l, 'whatsapp_enviado', null, $u);
        $m2 = $msg();
        $this->assertNotSame($m1, $m2);
        $this->assertStringContainsString('3 opciones', $m2);                                     // otro ángulo (día 3)

        LeadSeguimiento::registrar($l->fresh(), 'llamada_sin_respuesta', null, $u);
        $this->assertStringContainsString('¿Sigues buscando o pauso tu búsqueda?', $msg());          // día 7

        LeadSeguimiento::registrar($l->fresh(), 'llamada_sin_respuesta', null, $u);
        $this->assertStringContainsString('en pausa', $msg());                                     // día 14: cierre amable
        $this->assertSame(4, \App\Support\LeadWhatsAppMessage::toque($l->fresh()));

        LeadSeguimiento::registrar($l->fresh(), 'contesto', null, $u);
        $this->assertSame(0, \App\Support\LeadWhatsAppMessage::toque($l->fresh()));
        $this->assertStringContainsString('seguimiento', $msg());

        // Predio: nunca pesos
        $p = $this->lead(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'payload' => ['predio_colonia' => 'Colonia Ficticia']]);
        foreach ([0, 1] as $n) {
            $p->forceFill(['unanswered_attempts' => $n])->save();
            $this->assertStringNotContainsString('$', \App\Support\LeadWhatsAppMessage::build($p->fresh(), $asesor));
        }
    }

    /** 2026-12-14: «No tiene WhatsApp» → bandeja «Por llamar» hoy; sale al contestar o al cerrarse como número equivocado. */
    public function test_sin_whatsapp_va_a_por_llamar(): void
    {
        $u = new User(); $u->id = 7;
        $l = $this->lead();
        $en = fn (string $b) => \App\Support\LeadResumen::aplicarBandeja(FormSubmission::query(), $b)->whereKey($l->id)->exists();
        $this->assertTrue($en('por_contactar'));

        LeadSeguimiento::registrar($l, 'sin_whatsapp', null, $u);
        $l->refresh();
        $this->assertNotNull($l->sin_whatsapp_at);
        $this->assertTrue($en('por_llamar'));
        $this->assertFalse($en('por_contactar'));
        $this->assertSame(0, (int) $l->unanswered_attempts);                       // no cuenta como intento sin respuesta
        $this->assertTrue($l->next_follow_up_at->isToday());                       // hoy toca llamarle
        $this->assertStringContainsString('sms:+525500000000?&body=', \App\Support\SinWhatsApp::sms($l, $u));

        LeadSeguimiento::registrar($l, 'llamada_sin_respuesta', null, $u);
        $this->assertTrue($en('por_llamar'));                                       // sigue hasta que conteste
        LeadSeguimiento::registrar($l->fresh(), 'numero_equivocado', null, $u);
        $this->assertFalse($en('por_llamar'));
        $this->assertSame('numero_equivocado', $l->fresh()->lost_reason);
    }
}
