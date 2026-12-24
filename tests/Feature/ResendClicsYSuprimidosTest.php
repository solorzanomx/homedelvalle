<?php

namespace Tests\Feature;

use App\Listeners\HandleResendWebhook;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Resend\Laravel\Events\EmailClicked;
use Resend\Laravel\Events\EmailSuppressed;
use Tests\TestCase;

/**
 * Webhook de Resend (2026-12-23, Navidad): un clic en «Darme de baja» o en una felicitación masiva no calienta al lead;
 * se guarda en qué liga dio clic; «suppressed» = correo inválido en el CRM.
 */
class ResendClicsYSuprimidosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $t = fn (string $n, callable $f) => [Schema::dropIfExists($n), Schema::create($n, function (Blueprint $b) use ($f) { $b->id(); $f($b); $b->timestamps(); })];
        $t('users', fn ($b) => [$b->string('name')->nullable(), $b->string('email')->nullable(), $b->string('role')->nullable()]);
        $t('messages', fn ($b) => [$b->unsignedBigInteger('client_id')->nullable(), $b->string('trackable_type')->nullable(), $b->unsignedBigInteger('trackable_id')->nullable(),
            $b->string('channel')->nullable(), $b->string('subject')->nullable(), $b->text('body')->nullable(), $b->string('status', 20)->nullable(), $b->string('external_id')->nullable(),
            $b->text('metadata')->nullable(), $b->unsignedInteger('open_count')->default(0), $b->unsignedInteger('click_count')->default(0),
            $b->timestamp('sent_at')->nullable(), $b->timestamp('opened_at')->nullable(), $b->timestamp('clicked_at')->nullable()]);
        $t('form_submissions', fn ($b) => [$b->string('full_name')->nullable(), $b->string('email')->nullable(), $b->unsignedBigInteger('client_id')->nullable(),
            $b->unsignedBigInteger('assigned_to')->nullable(), $b->string('lead_temperature')->nullable(), $b->string('status')->nullable(), $b->text('payload')->nullable(), $b->timestamp('responded_at')->nullable()]);
        $t('interactions', fn ($b) => [$b->unsignedBigInteger('form_submission_id')->nullable(), $b->unsignedBigInteger('client_id')->nullable(), $b->unsignedBigInteger('user_id')->nullable(),
            $b->string('type')->nullable(), $b->text('description')->nullable(), $b->string('outcome')->nullable()]);
        $t('contact_consents', fn ($b) => [$b->string('email')->nullable(), $b->string('phone')->nullable(), $b->string('channel'), $b->string('status'), $b->string('source')->nullable(), $b->unsignedBigInteger('user_id')->nullable()]);
        $t('envios_temporada', fn ($b) => [$b->string('campana'), $b->string('email'), $b->string('tipo'), $b->string('estado'), $b->string('error')->nullable()]);
    }

    private function correo(int $lead, string $asunto, string $id): void
    {
        DB::table('messages')->insert(['trackable_type' => \App\Models\FormSubmission::class, 'trackable_id' => $lead, 'channel' => 'email',
            'subject' => $asunto, 'status' => 'sent', 'external_id' => $id, 'metadata' => json_encode(['to' => "l{$lead}@dominio.mx"])]);
    }

    private function clic(string $id, string $liga): void
    {
        (new HandleResendWebhook())->handleClicked(new EmailClicked(['type' => 'email.clicked', 'data' => ['email_id' => $id, 'click' => ['link' => $liga]]]));
    }

    public function test_clics_que_no_calientan_y_el_que_si(): void
    {
        foreach ([1, 2, 3] as $i) {
            DB::table('form_submissions')->insert(['id' => $i, 'full_name' => "Lead {$i}", 'lead_temperature' => 'cold', 'status' => 'new', 'payload' => '[]']);
        }
        $this->correo(1, 'Felices fiestas de parte de Home del Valle', 'a');   // felicitación, clic al sitio
        $this->correo(2, 'Tu opinión de valor', 'b');                          // seguimiento, clic en la baja
        $this->correo(3, 'Tu opinión de valor', 'c');                          // seguimiento, clic real
        $this->clic('a', 'https://homedelvalle.mx');
        $this->clic('b', 'https://homedelvalle.mx/correo/baja/xyz');
        $this->clic('c', 'https://homedelvalle.mx/precios');

        $temp = DB::table('form_submissions')->orderBy('id')->pluck('lead_temperature')->all();
        $this->assertSame(['cold', 'cold', 'hot'], $temp);
        $this->assertStringContainsString('🎄', DB::table('interactions')->where('form_submission_id', 1)->value('description'));
        $this->assertSame(0, DB::table('interactions')->where('form_submission_id', 2)->count());   // la baja no deja nota
        $meta = json_decode(DB::table('messages')->where('external_id', 'b')->value('metadata'), true);
        $this->assertSame('https://homedelvalle.mx/correo/baja/xyz', $meta['clics'][0]['liga']);
    }

    public function test_suprimido_es_correo_invalido(): void
    {
        DB::table('form_submissions')->insert(['id' => 1, 'full_name' => 'X', 'payload' => '[]']);
        $this->correo(1, 'Felices fiestas de parte de Home del Valle', 'z');
        DB::table('envios_temporada')->insert(['campana' => 'navidad-2026', 'email' => 'l1@dominio.mx', 'tipo' => 'lead', 'estado' => 'enviado']);
        (new HandleResendWebhook())->handleSuppressed(new EmailSuppressed(['type' => 'email.suppressed', 'data' => ['email_id' => 'z']]));

        $this->assertSame('suppressed', DB::table('messages')->where('external_id', 'z')->value('status'));
        $this->assertSame('bounced', \App\Models\ContactConsent::estado('l1@dominio.mx', null)['email']);
        $this->assertSame('suprimido', DB::table('envios_temporada')->value('estado'));
        $this->assertTrue(\App\Support\FelicitacionTemporada::esAsunto('[Muestra] Felices fiestas de parte de Home del Valle'));
    }

    /** Los que ya se calentaron hoy por la felicitación: primero se listan; con --aplicar vuelven a tibio si no hay otra señal. */
    public function test_limpiar_los_que_ya_se_calentaron(): void
    {
        DB::table('form_submissions')->insert([['id' => 1, 'full_name' => 'Solo clic', 'lead_temperature' => 'hot', 'payload' => '[]', 'responded_at' => null],
            ['id' => 2, 'full_name' => 'Contestó', 'lead_temperature' => 'hot', 'payload' => '[]', 'responded_at' => now()]]);
        $nota = '🖱 Abrió el correo «Felices fiestas de parte de Home del Valle» y dio clic (buen momento para escribirle).';
        DB::table('interactions')->insert([['form_submission_id' => 1, 'type' => 'note', 'description' => $nota, 'created_at' => now()],
            ['form_submission_id' => 2, 'type' => 'note', 'description' => $nota, 'created_at' => now()]]);

        $this->artisan('correo:temporada-clics')->expectsOutputToContain('Nada cambió')->assertSuccessful();
        $this->assertSame(['hot', 'hot'], DB::table('form_submissions')->orderBy('id')->pluck('lead_temperature')->all());

        $this->artisan('correo:temporada-clics --aplicar')->assertSuccessful();
        $this->assertSame(['warm', 'hot'], DB::table('form_submissions')->orderBy('id')->pluck('lead_temperature')->all());
        $this->assertSame(0, DB::table('interactions')->where('description', 'like', '🖱%')->count());
    }

    /** 2026-12-23 (Héctor, Erick): solo un rebote permanente que no sea buzón lleno vuelve inválido el correo. */
    public function test_rebote_temporal_o_buzon_lleno_no_invalida(): void
    {
        $this->correo(1, 'Felices fiestas de parte de Home del Valle', 't');
        $this->correo(2, 'Felices fiestas de parte de Home del Valle', 'p');
        $this->correo(3, 'Felices fiestas de parte de Home del Valle', 's');
        $w = new HandleResendWebhook();
        $w->handleBounced(new \Resend\Laravel\Events\EmailBounced(['data' => ['email_id' => 't', 'bounce' => ['type' => 'Temporary', 'subType' => 'General', 'message' => 'try again later']]]));
        $w->handleBounced(new \Resend\Laravel\Events\EmailBounced(['data' => ['email_id' => 'p', 'bounce' => ['type' => 'Permanent', 'subType' => 'General', 'message' => '550 user unknown']]]));
        $w->handleSuppressed(new EmailSuppressed(['data' => ['email_id' => 's', 'suppressed' => ['type' => 'OnAccountSuppressionList',
            'message' => 'Recipient’s inbox is full: The message couldn’t be delivered because the recipient’s inbox has no available space.']]]));

        $this->assertNull(\App\Models\ContactConsent::estado('l1@dominio.mx', null)['email']);
        $this->assertSame('bounced', \App\Models\ContactConsent::estado('l2@dominio.mx', null)['email']);
        $this->assertNull(\App\Models\ContactConsent::estado('l3@dominio.mx', null)['email']);
        $this->assertSame('Temporary', json_decode(DB::table('messages')->where('external_id', 't')->value('metadata'), true)['rebote']['type']);
        $this->assertFalse(HandleResendWebhook::esInvalido('Permanent', 'MailboxFull', null));
    }
}
