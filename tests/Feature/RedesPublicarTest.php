<?php

namespace Tests\Feature;

use App\Models\FacebookPost;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Support\RedesPublicador;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Publicar en redes v2 (2026-12-08, docs/funcionalidades/redes-publicar.md).
 * Antes: un programado sin API se marcaba "Publicado" sin publicar; el texto no llevaba liga; solo Facebook.
 */
class RedesPublicarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['facebook_posts', 'site_settings', 'posts', 'notifications', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->boolean('is_active')->default(true); $t->string('password')->nullable(); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('from_user_id')->nullable(); $t->string('type'); $t->string('title');
            $t->text('body')->nullable(); $t->text('data')->nullable(); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->default(1); $t->string('title'); $t->string('slug'); $t->longText('body')->nullable();
            $t->string('status')->default('published'); $t->timestamp('published_at')->nullable(); $t->text('excerpt')->nullable();
            $t->string('featured_image')->nullable(); $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id(); $t->boolean('fb_api_enabled')->default(false); $t->string('fb_page_id')->nullable(); $t->text('fb_page_access_token')->nullable();
            $t->text('fb_app_secret')->nullable(); $t->string('fb_ig_user_id')->nullable(); $t->string('fb_ig_username')->nullable();
            $t->timestamp('fb_token_revisado_at')->nullable(); $t->text('fb_token_error')->nullable(); $t->timestamps();
        });
        Schema::create('facebook_posts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('title'); $t->string('source_type')->default('manual');
            $t->unsignedBigInteger('source_id')->nullable(); $t->string('template')->default('fb-foto'); $t->string('headline')->nullable();
            $t->string('subheadline')->nullable(); $t->text('body_text')->nullable(); $t->text('caption')->nullable(); $t->json('hashtags')->nullable();
            $t->string('background_image_path')->nullable(); $t->float('bg_overlay_opacity')->nullable(); $t->string('rendered_image_path')->nullable();
            $t->string('render_status')->default('pending'); $t->text('render_error')->nullable(); $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable(); $t->timestamp('scheduled_at')->nullable(); $t->string('fb_page_post_id')->nullable();
            $t->string('fb_post_url')->nullable(); $t->string('formato', 10)->default('4x5'); $t->json('canales')->nullable(); $t->text('publish_error')->nullable();
            $t->unsignedTinyInteger('publish_attempts')->default(0); $t->string('ig_media_id')->nullable(); $t->string('ig_permalink')->nullable();
            $t->json('extra_images')->nullable(); $t->json('metricas')->nullable(); $t->timestamp('metricas_at')->nullable(); $t->timestamps();
        });
        Schema::dropIfExists('form_submissions');
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id(); $t->string('form_type')->nullable(); $t->string('utm_campaign')->nullable(); $t->json('payload')->nullable(); $t->timestamps();
        });
        foreach (['properties', 'property_photos', 'property_listing_strategies'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('properties', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->decimal('price', 14, 2)->nullable(); $t->string('colony')->nullable(); $t->string('status')->default('available');
            $t->string('property_type')->nullable(); $t->string('operation_type')->nullable(); $t->integer('bedrooms')->nullable(); $t->decimal('area', 10, 2)->nullable();
            $t->decimal('construction_area', 10, 2)->nullable(); $t->integer('parking')->nullable(); $t->text('description')->nullable(); $t->boolean('is_featured')->default(false); $t->timestamps();
        });
        Schema::create('property_photos', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->string('path'); $t->integer('sort_order')->default(0); $t->boolean('is_primary')->default(false); $t->timestamps();
        });
        Schema::create('property_listing_strategies', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('property_id'); $t->json('result')->nullable(); $t->timestamps();
        });
        Schema::table('facebook_posts', function (Blueprint $t) {
            $t->string('pilar', 20)->nullable(); $t->boolean('piloto')->default(false); $t->unsignedBigInteger('reciclado_de')->nullable();
        });
        Schema::table('site_settings', function (Blueprint $t) {
            $t->boolean('redes_piloto')->default(false); $t->unsignedTinyInteger('redes_piloto_por_dia')->default(2);
        });
        Storage::fake('public');
        config(['app.url' => 'https://homedelvalle.mx']);
    }

    private function crearPost(array $x = []): FacebookPost
    {
        $blog = Post::create(['title' => 'ISAI al heredar', 'slug' => 'isai-herencia-cdmx', 'body' => '<p>x</p>']);
        $img = imagecreatetruecolor(20, 25);
        ob_start(); imagepng($img); Storage::disk('public')->put('facebook/1/image.png', ob_get_clean());

        return FacebookPost::create($x + [
            'title' => 'ISAI al heredar', 'source_type' => 'blog_post', 'source_id' => $blog->id, 'caption' => '¿Heredaste una casa en la CDMX?',
            'hashtags' => ['HomeDelValle', 'BenitoJuarez'], 'rendered_image_path' => 'facebook/1/image.png', 'render_status' => 'done',
            'canales' => ['facebook'],
        ]);
    }

    private function conectado(bool $ig = false): void
    {
        SiteSetting::create(['fb_api_enabled' => true, 'fb_page_id' => '123', 'fb_page_access_token' => 'TOKEN-SECRETO',
            'fb_ig_user_id' => $ig ? '999' : null, 'fb_ig_username' => $ig ? 'homedelvalle' : null]);
    }

    public function test_programado_sin_conexion_queda_fallo_y_nunca_publicado(): void
    {
        $p = $this->crearPost(['status' => 'scheduled', 'scheduled_at' => now()->subMinute()]);

        app(RedesPublicador::class)->publicarProgramados();

        $p->refresh();
        $this->assertSame('failed', $p->status);
        $this->assertNull($p->published_at);
        $this->assertStringContainsString('conexión con Facebook', $p->publish_error);
    }

    public function test_publica_en_facebook_e_instagram_con_liga_y_rastreo(): void
    {
        $this->conectado(ig: true);
        Http::fake([
            '*/123/photos' => Http::response(['id' => 'PHOTO1']),
            '*/123/feed' => Http::response(['id' => '123_456']),
            '*/999/media' => Http::response(['id' => 'CONT1']),
            '*/999/media_publish' => Http::response(['id' => 'IGMEDIA1']),
            '*/IGMEDIA1*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        $p = $this->crearPost(['canales' => ['facebook', 'instagram']]);

        $r = app(RedesPublicador::class)->publicar($p);

        $p->refresh();
        $this->assertTrue($r['ok']);
        $this->assertSame('published', $p->status);
        $this->assertSame('123_456', $p->fb_page_post_id);
        $this->assertSame('IGMEDIA1', $p->ig_media_id);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/123/feed')
            && str_contains($req['message'], 'https://homedelvalle.mx/blog/isai-herencia-cdmx?utm_source=facebook&utm_medium=social&utm_campaign=redes-' . $p->id)
            && str_contains($req['message'], '#HomeDelValle'));
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/999/media')
            && str_contains($req['caption'], 'liga en nuestro perfil') && ! str_contains($req['caption'], 'utm_')
            && str_ends_with(parse_url($req['image_url'], PHP_URL_PATH), '.jpg'));
    }

    public function test_si_instagram_falla_el_reintento_no_duplica_facebook(): void
    {
        $this->conectado(ig: true);
        Http::fakeSequence('*/999/media')->push(['error' => ['message' => 'Media no válida']], 400)->push(['id' => 'CONT2']);
        Http::fake([
            '*/123/photos' => Http::response(['id' => 'PHOTO1']),
            '*/123/feed' => Http::response(['id' => '123_456']),
            '*/999/media_publish' => Http::response(['id' => 'IGMEDIA2']),
            '*/IGMEDIA2*' => Http::response(['permalink' => 'https://www.instagram.com/p/def/']),
        ]);
        $p = $this->crearPost(['canales' => ['facebook', 'instagram']]);

        $this->assertFalse(app(RedesPublicador::class)->publicar($p)['ok']);
        $p->refresh();
        $this->assertSame('failed', $p->status);
        $this->assertSame('123_456', $p->fb_page_post_id);
        $this->assertStringContainsString('Instagram', $p->publish_error);

        $this->assertTrue(app(RedesPublicador::class)->publicar($p)['ok']);
        Http::assertSentCount(1 + 1 + 1 + 1 + 1 + 1);   // photos, feed, media(falló), media, media_publish, permalink
        $this->assertSame('IGMEDIA2', $p->fresh()->ig_media_id);
    }

    public function test_programado_reintenta_maximo_tres_veces_y_avisa(): void
    {
        $this->conectado();
        \App\Models\User::create(['name' => 'Admin', 'role' => 'admin']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'Token vencido']], 400)]);
        $p = $this->crearPost(['status' => 'scheduled', 'scheduled_at' => now()->subMinute()]);
        $redes = app(RedesPublicador::class);

        for ($i = 1; $i <= 3; $i++) {
            $p->forceFill(['scheduled_at' => now()->subMinute()])->save();
            $redes->publicarProgramados();
            $p->refresh();
            $this->assertSame($i, $p->publish_attempts);
        }
        $this->assertSame('failed', $p->status);
        $this->assertSame(1, \App\Models\Notification::where('type', 'redes')->count());
    }

    public function test_carrusel_sube_todas_las_fotos_en_facebook_y_arma_carrusel_en_instagram(): void
    {
        $this->conectado(ig: true);
        Http::fake([
            '*/123/photos' => Http::sequence()->push(['id' => 'P1'])->push(['id' => 'P2'])->push(['id' => 'P3']),
            '*/123/feed' => Http::response(['id' => '123_9']),
            '*/999/media' => Http::sequence()->push(['id' => 'H1'])->push(['id' => 'H2'])->push(['id' => 'H3'])->push(['id' => 'CAR']),
            '*/999/media_publish' => Http::response(['id' => 'IGC']),
            '*/IGC*' => Http::response(['permalink' => 'https://www.instagram.com/p/car/']),
        ]);
        $p = $this->crearPost(['canales' => ['facebook', 'instagram']]);
        foreach ([1, 2] as $n) {
            Storage::disk('public')->put("facebook/{$p->id}/extra-{$n}.jpg", Storage::disk('public')->get('facebook/1/image.png'));
        }
        $p->update(['extra_images' => ["facebook/{$p->id}/extra-1.jpg", "facebook/{$p->id}/extra-2.jpg"]]);

        $this->assertTrue(app(RedesPublicador::class)->publicar($p)['ok']);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/123/feed') && count(json_decode($r['attached_media'], true)) === 3);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/999/media') && ($r['media_type'] ?? null) === 'CAROUSEL' && $r['children'] === 'H1,H2,H3');
        $this->assertSame('IGC', $p->fresh()->ig_media_id);
    }

    public function test_horarios_de_redes_13_y_19_sin_encimarse(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-08 10:00');
        $this->assertSame('2026-12-08 13:00', RedesPublicador::siguienteHorario()->format('Y-m-d H:i'));
        $this->crearPost(['status' => 'scheduled', 'scheduled_at' => '2026-12-08 13:00']);
        $this->assertSame('2026-12-08 19:00', RedesPublicador::siguienteHorario()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-10 13:00', RedesPublicador::siguienteHorario(\Carbon\Carbon::parse('2026-12-10 08:00'))->format('Y-m-d H:i'));
    }

    public function test_cada_articulo_nuevo_del_blog_queda_listo_para_aprobar(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-08 10:00');
        $copy = $this->createMock(\App\Actions\FacebookPost\GenerateFacebookPostAction::class);
        $copy->expects($this->once())->method('execute')->with($this->anything(), $this->stringContains('Artículo:'));
        $render = $this->createMock(\App\Actions\FacebookPost\RenderFacebookPostAction::class);
        $render->expects($this->once())->method('execute');
        $this->app->instance(\App\Actions\FacebookPost\GenerateFacebookPostAction::class, $copy);
        $this->app->instance(\App\Actions\FacebookPost\RenderFacebookPostAction::class, $render);
        Post::create(['title' => 'Cuánto tarda un juicio', 'slug' => 'juicio', 'body' => '<p>texto</p>', 'status' => 'scheduled', 'published_at' => '2026-12-09 08:00']);
        Post::create(['title' => 'Viejo', 'slug' => 'viejo', 'body' => '', 'status' => 'published', 'published_at' => '2026-10-01 08:00']);

        $this->artisan('social:preparar-desde-blog')->assertSuccessful();
        $this->artisan('social:preparar-desde-blog')->assertSuccessful();   // no lo duplica

        $fb = FacebookPost::where('source_type', 'blog_post')->sole();
        $this->assertSame('review', $fb->status);
        $this->assertSame('2026-12-10 13:00', $fb->scheduled_at->format('Y-m-d H:i'));
    }

    public function test_metricas_y_leads_por_la_liga(): void
    {
        $this->conectado(ig: true);
        $p = $this->crearPost(['status' => 'published', 'published_at' => now()->subDays(2), 'fb_page_post_id' => '123_9', 'ig_media_id' => 'IGM']);
        \Illuminate\Support\Facades\DB::table('form_submissions')->insert(['form_type' => 'vendedor', 'utm_campaign' => 'redes-' . $p->id]);
        Http::fake([
            '*/123_9/insights*' => Http::response(['data' => [['values' => [['value' => 800]]]]]),
            '*/123_9*' => Http::response(['shares' => ['count' => 2], 'reactions' => ['summary' => ['total_count' => 30]], 'comments' => ['summary' => ['total_count' => 4]]]),
            '*/IGM/insights*' => Http::response(['data' => [['values' => [['value' => 500]]]]]),
            '*/IGM*' => Http::response(['like_count' => 50, 'comments_count' => 6]),
        ]);

        $this->artisan('social:metricas')->assertSuccessful();

        $r = $p->fresh()->resumenMetricas();
        $this->assertSame(1, $r['leads']);
        $this->assertSame(30 + 4 + 2 + 50 + 6 + 500 + 500, $r['interacciones']);   // guardados y compartidos de IG vienen del mismo fake
        $this->assertSame(800 + 500, $r['alcance']);
    }

    private function propiedad(string $status = 'available'): \App\Models\Property
    {
        $id = \Illuminate\Support\Facades\DB::table('properties')->insertGetId(['title' => 'Depa Letrán Valle', 'price' => 4450000, 'colony' => 'Letrán Valle',
            'status' => $status, 'property_type' => 'Apartment', 'operation_type' => 'sale', 'bedrooms' => 2, 'construction_area' => 110,
            'created_at' => now(), 'updated_at' => now()]);
        $img = imagecreatetruecolor(30, 30);
        ob_start(); imagejpeg($img); $jpg = ob_get_clean();
        foreach ([1, 2] as $n) {
            Storage::disk('public')->put("properties/{$id}/f{$n}.jpg", $jpg);
            \Illuminate\Support\Facades\DB::table('property_photos')->insert(['property_id' => $id, 'path' => "properties/{$id}/f{$n}.jpg", 'sort_order' => $n, 'created_at' => now(), 'updated_at' => now()]);
        }

        return \App\Models\Property::find($id);
    }

    private function sinIA(): void
    {
        $this->app->instance(\App\Actions\FacebookPost\GenerateFacebookPostAction::class, $this->createMock(\App\Actions\FacebookPost\GenerateFacebookPostAction::class));
        $render = new class extends \App\Actions\FacebookPost\RenderFacebookPostAction {
            public function execute(FacebookPost $post): void
            {
                Storage::disk('public')->put("facebook/{$post->id}/image.png", 'x');
                $post->update(['rendered_image_path' => "facebook/{$post->id}/image.png", 'render_status' => 'done']);
            }
        };
        $this->app->instance(\App\Actions\FacebookPost\RenderFacebookPostAction::class, $render);
    }

    public function test_elegir_explota_lo_mejor_explora_a_veces_y_prueba_lo_nuevo(): void
    {
        $stats = ['blog' => ['prom' => 10, 'n' => 5], 'propiedad' => ['prom' => 30, 'n' => 5], 'prueba_social' => ['prom' => 5, 'n' => 5], 'reciclaje' => ['prom' => 1, 'n' => 5]];
        $opciones = array_keys(\App\Support\RedesPiloto::PILARES);
        $this->assertSame('propiedad', \App\Support\RedesPiloto::elegir($opciones, $stats, fn () => 0.9));
        $this->assertContains(\App\Support\RedesPiloto::elegir($opciones, $stats, fn () => 0.05), $opciones);
        unset($stats['reciclaje']);
        $this->assertSame('reciclaje', \App\Support\RedesPiloto::elegir($opciones, $stats, fn () => 0.9));   // nunca probado
    }

    public function test_el_piloto_arma_y_programa_manana_y_avisa(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-08 10:00');
        $this->sinIA();
        $this->conectado();
        \App\Models\User::create(['name' => 'Admin', 'role' => 'admin']);
        SiteSetting::first()->update(['redes_piloto' => true, 'redes_piloto_por_dia' => 2]);
        Post::create(['title' => 'ISAI al heredar', 'slug' => 'isai', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => '2026-12-07 08:00']);
        $this->propiedad();

        $hechos = app(\App\Support\RedesPiloto::class)->planear();

        $this->assertCount(2, $hechos);
        $this->assertEqualsCanonicalizing(['13:00', '19:00'], $hechos->map(fn ($p) => $p->scheduled_at->format('H:i'))->all());
        $this->assertCount(2, $hechos->pluck('pilar')->unique());                  // no repite pilar el mismo día
        $this->assertTrue($hechos->every(fn ($p) => $p->status === 'scheduled' && $p->piloto));
        $prop = $hechos->firstWhere('source_type', 'property');
        $this->assertSame('Departamento en venta en Letrán Valle', $prop->headline);
        $this->assertCount(1, $prop->extra_images);                                // la galería sin la portada
        $this->assertSame(1, \App\Models\Notification::where('type', 'redes')->count());
        // Mañana ya está lleno: no duplica
        $this->assertCount(0, app(\App\Support\RedesPiloto::class)->planear());
    }

    public function test_si_la_propiedad_se_vende_su_post_de_disponible_no_sale(): void
    {
        $this->conectado();
        $prop = $this->propiedad('sold');
        $p = $this->crearPost(['source_type' => 'property', 'source_id' => $prop->id, 'pilar' => 'propiedad', 'status' => 'scheduled', 'scheduled_at' => now()->subMinute()]);
        Http::fake();

        app(RedesPublicador::class)->publicarProgramados();

        $this->assertSame('draft', $p->fresh()->status);
        $this->assertStringContainsString('Vendida', $p->fresh()->publish_error);
        Http::assertNothingSent();
        // Prueba social de una vendida: no dice "en venta" ni muestra precio
        $t = \App\Support\RedesFotos::textoPropiedad($prop);
        $this->assertSame('Departamento vendido en Letrán Valle', $t['headline']);
        $this->assertStringNotContainsString('$', $t['subheadline']);
    }

    /** 2026-12-08: en MySQL source_type era ENUM sin 'property' → «Armar los de mañana» y «Publicar en redes» daban 500. */
    public function test_source_type_acepta_property_en_mysql(): void
    {
        $m = file_get_contents(database_path('migrations/2026_12_08_180000_facebook_posts_source_type_string.php'));
        $this->assertStringContainsString("string('source_type', 20)", $m);
        $this->assertStringContainsString('->change()', $m);
    }

    public function test_el_token_se_guarda_cifrado_y_no_sale_en_toArray(): void
    {
        $this->conectado();
        $crudo = \Illuminate\Support\Facades\DB::table('site_settings')->value('fb_page_access_token');
        $this->assertNotSame('TOKEN-SECRETO', $crudo);
        $this->assertSame('TOKEN-SECRETO', SiteSetting::first()->fb_page_access_token);
        $this->assertArrayNotHasKey('fb_page_access_token', SiteSetting::first()->toArray());
    }
}
