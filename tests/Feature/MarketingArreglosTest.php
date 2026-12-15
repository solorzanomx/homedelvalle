<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Revisión de Marketing 2026-12-15: clics repetidos a WhatsApp desde el blog cuentan una vez, mensajes detenidos
 * por el modo prueba no se ven como fallidos, automatizaciones con nombre de pila.
 */
class MarketingArreglosTest extends TestCase
{
    public function test_clics_repetidos_del_mismo_visitante_cuentan_una_vez(): void
    {
        foreach (['blog_wa_clics', 'posts', 'site_settings'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('posts', fn (Blueprint $t) => [$t->id(), $t->string('title')->nullable(), $t->string('slug')->nullable(), $t->timestamps()]);
        Schema::create('site_settings', fn (Blueprint $t) => [$t->id(), $t->string('whatsapp_number')->nullable(), $t->string('contact_phone')->nullable(), $t->timestamps()]);
        Schema::create('blog_wa_clics', function (Blueprint $t) {
            $t->id(); $t->string('code', 8)->unique(); $t->unsignedBigInteger('post_id')->nullable(); $t->string('location', 40)->nullable();
            $t->string('variant', 40)->nullable(); $t->string('referrer')->nullable(); $t->string('utm_source')->nullable(); $t->string('utm_campaign')->nullable();
            $t->unsignedBigInteger('form_submission_id')->nullable(); $t->timestamp('created_at')->nullable();
        });
        (require database_path('migrations/2026_12_15_100000_marketing_arreglos.php'))->up();
        DB::table('posts')->insert(['id' => 32, 'title' => 'Artículo ficticio', 'slug' => 'articulo-ficticio']);
        DB::table('site_settings')->insert(['whatsapp_number' => '5500000000']);

        $ua = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Safari', 'HTTP_CF_CONNECTING_IP' => '201.1.1.1'];
        $a = $this->get('/wa/32', $ua);
        $b = $this->get('/wa/32', $ua);
        $this->assertSame(1, DB::table('blog_wa_clics')->count());
        $this->assertSame($a->headers->get('Location'), $b->headers->get('Location'));   // mismo código en el mensaje

        $this->get('/wa/32', ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Safari', 'HTTP_CF_CONNECTING_IP' => '201.2.2.2']);
        $this->assertSame(2, DB::table('blog_wa_clics')->count());                       // otra persona sí cuenta
        $this->assertStringNotContainsString('201.', (string) DB::table('blog_wa_clics')->value('ip_hash'));   // nunca la IP
    }

    public function test_automatizaciones_y_cumpleanos_usan_el_nombre_de_pila(): void
    {
        $this->assertSame('Carla', \App\Support\EstiloMensajes::pila('CARLA VALERIE SMALLWOOD MUÑOZ'));
        $this->assertSame('', \App\Support\EstiloMensajes::pila('  '));
        $this->assertStringContainsString('EstiloMensajes::pila', file_get_contents(app_path('Services/AutomationEngine.php')));
        $this->assertStringContainsString('EstiloMensajes::pila', file_get_contents(app_path('Console/Commands/SendBirthdayGreetings.php')));
    }

    public function test_correo_detenido_por_modo_prueba_queda_detenido_y_no_fallido(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('site_settings');
        Schema::create('site_settings', fn (Blueprint $t) => [$t->id(), $t->boolean('envios_externos_activos')->default(false), $t->timestamps()]);
        DB::table('site_settings')->insert(['envios_externos_activos' => false]);
        Schema::create('messages', function (Blueprint $t) {
            $t->id(); $t->string('channel')->nullable(); $t->string('subject')->nullable(); $t->text('body')->nullable();
            $t->string('status')->nullable(); $t->text('metadata')->nullable(); $t->timestamps();
        });
        \App\Support\ModoPrueba::olvidar();
        $m = \App\Models\Message::create(['channel' => 'email', 'subject' => 'x', 'body' => 'x', 'status' => 'queued']);

        $ok = app(\App\Services\EmailService::class)->send('cliente@example.com', 'Hola', '<p>x</p>', null, null, null, [], $m->id);

        $this->assertFalse($ok);
        $this->assertSame('detenido', $m->fresh()->status);
        $this->assertSame('Modo prueba', $m->fresh()->metadata['detenido']);

        // Mismo candado por el Mailer de Laravel (cumpleaños, plantillas): la fila deja de quedar «En cola»
        $m2 = \App\Models\Message::create(['channel' => 'email', 'subject' => 'x', 'body' => 'x', 'status' => 'queued']);
        \Illuminate\Support\Facades\Mail::html('<p>x</p>', fn ($mail) => $mail->to('cliente@example.com')->subject('Feliz cumpleaños')
            ->getSymfonyMessage()->getHeaders()->addTextHeader('X-Message-Row-Id', (string) $m2->id));
        $this->assertSame('detenido', $m2->fresh()->status);
    }
}
