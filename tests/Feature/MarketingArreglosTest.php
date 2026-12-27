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

        $origen = 'https://homedelvalle.mx/blog/articulo-ficticio';
        $ua = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Safari', 'HTTP_CF_CONNECTING_IP' => '201.1.1.1', 'HTTP_REFERER' => $origen];
        $a = $this->get('/wa/32', $ua);
        $b = $this->get('/wa/32', $ua);
        $this->assertSame(1, DB::table('blog_wa_clics')->count());
        $this->assertSame($a->headers->get('Location'), $b->headers->get('Location'));   // mismo código en el mensaje

        $this->get('/wa/32', ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Safari', 'HTTP_CF_CONNECTING_IP' => '201.2.2.2', 'HTTP_REFERER' => $origen]);
        $this->assertSame(2, DB::table('blog_wa_clics')->count());                       // otra persona sí cuenta

        // 2026-12-27: sin origen en el sitio (robot que sigue la liga) no cuenta, pero igual se le redirige
        $robot = $this->get('/wa/32', ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows) Chrome', 'HTTP_CF_CONNECTING_IP' => '201.3.3.3']);
        $robot->assertRedirect();
        $this->get('/wa/32', ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows) Chrome', 'HTTP_CF_CONNECTING_IP' => '201.4.4.4', 'HTTP_REFERER' => 'https://otro-sitio.com/x']);
        $this->assertSame(2, DB::table('blog_wa_clics')->count());
        DB::table('blog_wa_clics')->insert(['code' => 'VIEJO1', 'post_id' => 32, 'referrer' => null, 'created_at' => now()]);   // histórico de robot
        $this->assertSame(2, \App\Models\BlogWaClic::humanos()->count());
        $this->assertStringContainsString('Disallow: /wa/', file_get_contents(public_path('robots.txt')));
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

    public function test_aviso_de_etapa_sin_whatsapp_manda_correo_y_deja_tarea_con_whatsapp_listo(): void
    {
        foreach (['clients', 'users', 'tasks', 'automations', 'automation_enrollments', 'site_settings'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('role')->nullable(), $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('clients', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('first_name')->nullable(), $t->string('email')->nullable(), $t->string('phone')->nullable(),
            $t->unsignedBigInteger('user_id')->nullable(), $t->unsignedBigInteger('assigned_user_id')->nullable(), $t->timestamps()]);
        Schema::create('tasks', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id'), $t->unsignedBigInteger('client_id')->nullable(), $t->string('title'), $t->text('description')->nullable(),
            $t->string('priority')->nullable(), $t->string('status')->nullable(), $t->date('due_date')->nullable(), $t->string('source')->nullable(), $t->timestamp('completed_at')->nullable(), $t->timestamps()]);
        Schema::create('automations', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->text('trigger_config')->nullable(), $t->unsignedBigInteger('created_by')->nullable(), $t->timestamps()]);
        Schema::create('automation_enrollments', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('automation_id'), $t->unsignedBigInteger('client_id'), $t->timestamps()]);
        if (! Schema::hasTable('contact_consents')) {
            Schema::create('properties', fn (Blueprint $t) => [$t->id(), $t->timestamps()]);
            Schema::create('form_submissions', fn (Blueprint $t) => [$t->id(), $t->timestamps()]);
            (require database_path('migrations/2026_11_30_100000_interesados_y_permisos_contacto.php'))->up();
        }
        \Illuminate\Support\Facades\Mail::fake();

        DB::table('users')->insert(['id' => 7, 'name' => 'Asesora Ficticia', 'role' => 'broker']);
        $c = \App\Models\Client::withoutEvents(fn () => \App\Models\Client::create(['name' => 'CARLA VALERIE FICTICIA', 'email' => 'carla@example.com', 'phone' => '55 1234 5678', 'assigned_user_id' => 7]));
        $a = \App\Models\Automation::withoutEvents(fn () => \App\Models\Automation::create(['name' => 'Venta — inmueble publicado', 'trigger_config' => ['operation_type' => 'venta', 'to_stage' => 'publicacion']]));
        $e = new \App\Models\AutomationEnrollment(['automation_id' => $a->id, 'client_id' => $c->id]);
        $e->setRelation('automation', $a);

        $r = \App\Support\AvisoDeEtapa::sinWhatsApp($e, $c, 'Hola Carla, tu inmueble ya está publicado.', '55 1234 5678');

        $this->assertTrue($r['correo']);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\Portal\AvisoDuenoMail::class, fn ($m) => $m->hasTo('carla@example.com')
            && $m->asunto === 'Tu inmueble ya está publicado' && $m->botonTexto === null);   // sin cuenta del Portal: sin botón
        $t = \App\Models\Task::find($r['tarea_id']);
        $this->assertSame(7, (int) $t->user_id);
        $this->assertSame('📲 Avisar a Carla: Tu inmueble ya está publicado', $t->title);
        $this->assertStringContainsString('https://wa.me/525512345678?text=', $t->description);
        $this->assertSame(today()->toDateString(), $t->due_date->toDateString());

        // Si vuelve a pasar antes de que la haga, no se duplica la tarea
        $this->assertSame($t->id, \App\Support\AvisoDeEtapa::sinWhatsApp($e, $c, 'otra vez', '55 1234 5678')['tarea_id']);
        $this->assertSame(1, \App\Models\Task::count());

        // Sin teléfono: solo correo
        $this->assertNull(\App\Support\AvisoDeEtapa::sinWhatsApp($e, $c, 'x', null)['tarea_id']);
    }

    public function test_textos_de_los_avisos_de_etapa_en_estilo_de_la_casa(): void
    {
        $m = require database_path('migrations/2026_12_15_110000_textos_avisos_de_etapa.php');
        $textos = (new \ReflectionClassConstant($m, 'TEXTOS'))->getValue();
        $this->assertCount(10, $textos);
        foreach ($textos as $nombre => [, $nuevo]) {
            $this->assertNull(\App\Support\EstiloMensajes::prohibida($nuevo), $nombre);
            $this->assertStringNotContainsStringIgnoringCase('valuación', $nuevo, $nombre);
            $this->assertStringContainsString('{{nombre}}', $nuevo, $nombre);
        }
        // Cada automatización de etapa tiene su asunto de correo
        foreach (['captacion.avaluo', 'venta.publicacion', 'venta_comprador.cierre'] as $k) {
            $this->assertArrayHasKey($k, \App\Support\AvisoDeEtapa::CORREO);
        }
    }

    public function test_menu_marketing_en_orden_y_clics_sin_registrar(): void
    {
        $menu = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $bloque = substr($menu, strpos($menu, '5: MARKETING'), 6000);
        $orden = ['Embudo por canal', 'Blog → Leads', 'Cartera y nutrición', 'Envíos', 'Avisos automáticos', 'Herramientas anteriores'];
        $pos = array_map(fn ($t) => strpos($bloque, '> ' . $t), $orden);
        $this->assertNotContains(false, $pos);
        $this->assertSame($pos, collect($pos)->sort()->values()->all());
        foreach (['> Analytics', '> Lead Scoring', '> Newsletter', '> Leads histórico', '> Segmentos'] as $fuera) {
            $this->assertStringNotContainsString($fuera, $bloque);   // siguen en «Herramientas anteriores», no en el menú
        }

        Schema::dropIfExists('blog_wa_clics');
        Schema::dropIfExists('contacto_clics');
        Schema::create('blog_wa_clics', fn (Blueprint $t) => [$t->id(), $t->string('code'), $t->string('referrer')->nullable(), $t->unsignedBigInteger('form_submission_id')->nullable(), $t->timestamp('created_at')->nullable()]);
        Schema::create('contacto_clics', fn (Blueprint $t) => [$t->id(), $t->string('code'), $t->string('canal'), $t->unsignedBigInteger('form_submission_id')->nullable(), $t->timestamps()]);
        $o = 'https://homedelvalle.mx/blog/x';
        DB::table('blog_wa_clics')->insert([['code' => 'A', 'referrer' => $o, 'form_submission_id' => null, 'created_at' => now()], ['code' => 'B', 'referrer' => null, 'form_submission_id' => 5, 'created_at' => now()],
            ['code' => 'C', 'referrer' => $o, 'form_submission_id' => null, 'created_at' => now()->subDays(60)],
            ['code' => 'R', 'referrer' => null, 'form_submission_id' => null, 'created_at' => now()]]);   // robot (sin origen): no cuenta
        DB::table('contacto_clics')->insert([['code' => 'D', 'canal' => 'whatsapp', 'created_at' => now()], ['code' => 'E', 'canal' => 'llamar', 'created_at' => now()]]);

        $w = \App\Support\MarketingPanel::whatsappSinRegistrar(now()->subDays(30));
        $this->assertSame(3, $w['clics']);   // 2 del blog en el periodo + 1 WhatsApp de ficha (la llamada no cuenta)
        $this->assertSame(2, $w['sin']);
    }

    public function test_revision_de_diseno_de_marketing(): void
    {
        // Sin <style> anidado en @section('styles') (el navegador tiraba la primera regla: contadores apilados)
        foreach (['admin/marketing/messages', 'admin/automations/engine-index', 'admin/automations/engine-show'] as $v) {
            $c = file_get_contents(resource_path("views/{$v}.blade.php"));
            $blk = substr($c, strpos($c, "@section('styles')"), strpos($c, '@endsection') - strpos($c, "@section('styles')"));
            $this->assertStringNotContainsString('<style>', $blk, $v);
        }
        // Selector de periodo: las claves numéricas son int en PHP
        foreach (['admin/embudo/index', 'admin/marketing/cartera'] as $v) {
            $this->assertStringContainsString('@selected($periodo === (string) $k)', file_get_contents(resource_path("views/{$v}.blade.php")));
        }
        $this->assertStringNotContainsString('&#10074;', file_get_contents(resource_path('views/admin/automations/engine-index.blade.php')));

        // Vista previa legible de un correo
        $m = new \App\Models\Message(['body' => '<!DOCTYPE html><html><head><style>p{x:1}</style></head><body><p>Buenas tardes, Ana.</p><p>Te comparto &mdash; la guía</p></body></html>']);
        $this->assertSame('Buenas tardes, Ana. Te comparto — la guía', $m->vistaPrevia());

        // Tarea con WhatsApp listo: botón, sin la liga cruda en la descripción
        $t = new \App\Models\Task(['description' => "Mensaje:\nHola\n\nAbrir WhatsApp: https://wa.me/525512345678?text=Hola"]);
        $this->assertSame('https://wa.me/525512345678?text=Hola', $t->wa_url);
        $this->assertSame("Mensaje:\nHola", $t->descripcion_limpia);
        $this->assertNull((new \App\Models\Task(['description' => 'Llamar']))->wa_url);
    }
}
