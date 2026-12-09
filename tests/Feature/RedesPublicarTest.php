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
            $t->string('status')->default('published'); $t->timestamps();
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
            $t->unsignedTinyInteger('publish_attempts')->default(0); $t->string('ig_media_id')->nullable(); $t->string('ig_permalink')->nullable(); $t->timestamps();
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

    public function test_el_token_se_guarda_cifrado_y_no_sale_en_toArray(): void
    {
        $this->conectado();
        $crudo = \Illuminate\Support\Facades\DB::table('site_settings')->value('fb_page_access_token');
        $this->assertNotSame('TOKEN-SECRETO', $crudo);
        $this->assertSame('TOKEN-SECRETO', SiteSetting::first()->fb_page_access_token);
        $this->assertArrayNotHasKey('fb_page_access_token', SiteSetting::first()->toArray());
    }
}
