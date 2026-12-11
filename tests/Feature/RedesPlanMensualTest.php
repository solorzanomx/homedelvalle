<?php

namespace Tests\Feature;

use App\Models\FacebookPost;
use App\Models\Post;
use App\Support\RedesEditorial;
use App\Support\RedesPiloto;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Plan del mes de redes (2026-12-10, docs/funcionalidades/redes-plan-mensual.md).
 * Invariantes: nada del plan sale sin aprobar; un post por día y no pisa días ocupados; el piloto no agrega en días
 * del plan; en Facebook la liga va en el comentario (no en el texto); el dato de precios solo sale de anuncios reales
 * publicados; un vendido/rentado manda a la calculadora.
 */
class RedesPlanMensualTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 09:00:00');
        foreach (['facebook_posts', 'site_settings', 'posts', 'notifications', 'users', 'properties', 'property_photos', 'market_zones', 'market_zone_snapshots', 'form_submissions'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->boolean('is_active')->default(true); $t->string('password')->nullable(); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type'); $t->string('title'); $t->text('body')->nullable(); $t->text('data')->nullable();
            $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->default(1); $t->string('title'); $t->string('slug'); $t->longText('body')->nullable();
            $t->string('status')->default('published'); $t->timestamp('published_at')->nullable(); $t->text('excerpt')->nullable(); $t->string('featured_image')->nullable(); $t->timestamps();
        });
        Schema::create('site_settings', fn (Blueprint $t) => [$t->id(), $t->boolean('fb_api_enabled')->default(false), $t->string('fb_page_id')->nullable(),
            $t->text('fb_page_access_token')->nullable(), $t->string('fb_ig_user_id')->nullable(), $t->string('fb_ig_username')->nullable(), $t->timestamps()]);
        Schema::create('facebook_posts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('title'); $t->string('source_type')->default('manual'); $t->unsignedBigInteger('source_id')->nullable();
            $t->string('template')->default('fb-foto'); $t->string('headline')->nullable(); $t->text('caption')->nullable(); $t->json('hashtags')->nullable();
            $t->string('rendered_image_path')->nullable(); $t->string('render_status')->default('pending'); $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable(); $t->timestamp('scheduled_at')->nullable(); $t->string('formato', 10)->default('4x5'); $t->json('canales')->nullable();
            $t->text('publish_error')->nullable(); $t->unsignedTinyInteger('publish_attempts')->default(0); $t->json('extra_images')->nullable(); $t->json('metricas')->nullable();
            $t->string('pilar')->nullable(); $t->boolean('piloto')->default(false); $t->unsignedBigInteger('reciclado_de')->nullable();
            $t->json('slides')->nullable(); $t->text('caption_fb')->nullable(); $t->string('fb_comment_id')->nullable(); $t->string('plan_mes', 7)->nullable(); $t->timestamps();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('status')->default('available'); $t->string('colony')->nullable(); $t->boolean('is_featured')->default(false); $t->timestamps();
        });
        Schema::create('property_photos', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('property_id'), $t->string('path'), $t->integer('sort_order')->default(0), $t->timestamps()]);
        Schema::create('market_zones', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('slug'), $t->timestamps()]);
        Schema::create('market_zone_snapshots', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('market_zone_id'); $t->string('operation_type'); $t->string('property_type'); $t->string('age_category'); $t->date('period');
            $t->decimal('price_m2_low', 10, 2)->nullable(); $t->decimal('price_m2_avg', 10, 2)->nullable(); $t->decimal('price_m2_high', 10, 2)->nullable();
            $t->integer('sample_size')->default(0); $t->string('source')->nullable(); $t->timestamp('publicado_at')->nullable(); $t->timestamps();
        });
        Schema::create('form_submissions', fn (Blueprint $t) => [$t->id(), $t->string('utm_campaign')->nullable(), $t->unsignedBigInteger('landing_post_id')->nullable(), $t->timestamps()]);
        DB::table('site_settings')->insert(['id' => 1]);
        DB::table('users')->insert(['id' => 1, 'name' => 'Admin', 'role' => 'admin', 'is_active' => true]);
        foreach (range(1, 40) as $i) {
            Post::forceCreate(['title' => "Artículo {$i}", 'slug' => "articulo-{$i}", 'status' => 'published', 'published_at' => now()->subDays($i)]);
        }
        DB::table('market_zones')->insert(['id' => 1, 'name' => 'Narvarte', 'slug' => 'narvarte']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_arma_un_post_por_dia_por_aprobar_sin_pisar_dias_ocupados(): void
    {
        FacebookPost::create(['title' => 'A mano', 'status' => 'scheduled', 'scheduled_at' => '2027-01-05 13:00:00']);
        $creados = app(RedesEditorial::class)->planearMes('2027-01');

        $this->assertCount(30, $creados);   // 31 días menos el ocupado
        $this->assertFalse($creados->contains(fn ($p) => $p->scheduled_at->toDateString() === '2027-01-05'));
        $this->assertTrue($creados->every(fn ($p) => $p->status === 'review' && $p->plan_mes === '2027-01' && $p->slides === null));
        // Fechas importantes de enero: Año Nuevo (1), Reyes (6) y predial (lunes 11) salen como post de la fecha
        $fechas = $creados->where('template', 'ed-fecha');
        $this->assertSame(['2027-01-01', '2027-01-06', '2027-01-11'], $fechas->map(fn ($p) => $p->scheduled_at->toDateString())->values()->all());
        $this->assertTrue($fechas->every(fn ($p) => $p->source_type === 'fecha'));
        // El resto, sin propiedades ni dato de precios: artículos (carrusel o mito) y ninguno se repite en el mes
        $blog = $creados->where('template', '!=', 'ed-fecha');
        $this->assertTrue($blog->every(fn ($p) => $p->source_type === 'blog_post' && in_array($p->template, ['ed-carrusel', 'ed-mito'], true)));
        $this->assertSame($blog->count(), $blog->pluck('source_id')->unique()->count());
        // Volver a planear no duplica días
        $this->assertCount(0, app(RedesEditorial::class)->planearMes('2027-01'));
    }

    public function test_aprobar_todo_solo_programa_lo_listo_y_el_piloto_respeta_el_plan(): void
    {
        $listo = FacebookPost::create(['title' => 'Listo', 'plan_mes' => '2027-01', 'status' => 'review', 'slides' => [['tipo' => 'mito', 'mito' => 'x']],
            'render_status' => 'done', 'rendered_image_path' => 'a.png', 'scheduled_at' => '2027-01-02 19:00:00']);
        $preparando = FacebookPost::create(['title' => 'Preparando', 'plan_mes' => '2027-01', 'status' => 'review', 'scheduled_at' => '2027-01-03 19:00:00']);

        $this->assertSame(1, RedesEditorial::aprobarMes('2027-01'));
        $this->assertSame('scheduled', $listo->fresh()->status);
        $this->assertSame('review', $preparando->fresh()->status);   // sin láminas no se aprueba

        $this->assertCount(0, app(RedesPiloto::class)->planear(Carbon::parse('2027-01-02')));
    }

    public function test_facebook_lleva_la_liga_en_el_comentario_y_el_cerrado_manda_a_la_calculadora(): void
    {
        $p = FacebookPost::create(['title' => 'Art', 'source_type' => 'blog_post', 'source_id' => 1, 'caption' => 'Texto IG', 'caption_fb' => 'Texto FB ¿y tú?',
            'hashtags' => ['HomeDelValle'], 'slides' => [['tipo' => 'mito', 'mito' => 'x']]]);
        $this->assertSame('Texto FB ¿y tú?', $p->captionPara('facebook'));
        $this->assertStringContainsString('/blog/articulo-1?utm_source=facebook', $p->comentarioFacebook());
        $this->assertStringContainsString('#HomeDelValle', $p->captionPara('instagram'));
        $this->assertStringNotContainsString('http', $p->captionPara('instagram'));

        DB::table('properties')->insert(['id' => 5, 'title' => 'Depa', 'status' => 'rented']);
        $c = FacebookPost::create(['title' => 'Rentado', 'source_type' => 'property', 'source_id' => 5, 'slides' => [['tipo' => 'estado']]]);
        $this->assertStringContainsString('/cuanto-vale-mi-inmueble?utm_source=facebook', $c->comentarioFacebook());
    }

    public function test_una_fecha_reemplaza_el_post_automatico_de_ese_dia_pero_no_el_hecho_a_mano(): void
    {
        $auto = FacebookPost::create(['title' => 'Carrusel', 'template' => 'ed-carrusel', 'plan_mes' => '2026-12', 'status' => 'scheduled', 'scheduled_at' => '2026-12-24 19:00:00']);
        $mano = FacebookPost::create(['title' => 'Mío', 'status' => 'scheduled', 'scheduled_at' => '2026-12-31 13:00:00']);

        $creados = app(RedesEditorial::class)->planearMes('2026-12');

        $this->assertNull(FacebookPost::find($auto->id));
        $this->assertSame('ed-fecha', $creados->first(fn ($p) => $p->scheduled_at->toDateString() === '2026-12-24')?->template);
        $this->assertNotNull(FacebookPost::find($mano->id));
        $this->assertFalse($creados->contains(fn ($p) => $p->scheduled_at->toDateString() === '2026-12-31'));
    }

    public function test_imagen_del_tema_si_falla_el_generador_queda_tipografica_con_el_motivo(): void
    {
        config(['services.openai.api_key' => 'x', 'services.google_ai.api_key' => 'y']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['error' => ['message' => 'sin saldo']], 429)]);
        // Post de fecha armado antes de esta función (sin prompt): usa la idea de la fecha
        $p = FacebookPost::create(['title' => 'Posadas', 'source_type' => 'fecha', 'scheduled_at' => '2026-12-16 19:00:00',
            'slides' => [['tipo' => 'fecha', 'titulo' => 'Posadas', 'foto' => null]]]);

        $motivo = \App\Support\RedesImagen::generar($p);

        $this->assertStringContainsString('sin saldo', $motivo);
        $s = $p->fresh()->slides[0];
        $this->assertNull($s['foto']);
        $this->assertStringContainsString('Posadas', $s['prompt_imagen']);
        $this->assertStringContainsString('sin saldo', $s['imagen_error']);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r['prompt'] ?? json_encode($r->data()), 'NO HUMAN FACES'));
    }

    public function test_genera_imagenes_que_faltan_pero_nunca_en_propiedades_y_planea_la_semana(): void
    {
        $blog = FacebookPost::create(['title' => 'Art', 'source_type' => 'blog_post', 'source_id' => 1, 'slides' => [
            ['tipo' => 'portada', 'titulo' => 'x', 'foto' => null, 'prompt_imagen' => 'desk'],
            ['tipo' => 'punto', 'titulo' => 'y', 'foto' => null],
            ['tipo' => 'foto_texto', 'titulo' => 'z', 'foto' => null, 'prompt_imagen' => 'facade'],
            ['tipo' => 'foto_texto', 'titulo' => 'w', 'foto' => 'facebook/1/f-1.jpg'],
        ]]);
        $this->assertSame([0, 2], RedesEditorial::faltaImagen($blog));

        DB::table('properties')->insert(['id' => 9, 'title' => 'Depa', 'status' => 'available']);
        $prop = FacebookPost::create(['title' => 'Depa', 'source_type' => 'property', 'source_id' => 9, 'slides' => [['tipo' => 'portada', 'foto' => null, 'prompt_imagen' => 'x']]]);
        $this->assertSame([], RedesEditorial::faltaImagen($prop));
        $this->assertFalse(RedesEditorial::admiteImagen($prop, ['tipo' => 'portada']));

        $semana = app(RedesEditorial::class)->planearSemana();   // hoy 20-dic → del 21 al 27, Nochebuena incluida
        $this->assertCount(7, $semana);
        $this->assertSame('2026-12-21', $semana->first()->scheduled_at->toDateString());
        $this->assertSame('ed-fecha', $semana->first(fn ($p) => $p->scheduled_at->toDateString() === '2026-12-24')->template);
    }

    public function test_calendario_de_fechas_importantes(): void
    {
        $f = fn (string $d) => \App\Support\FechasRedes::claveDe(Carbon::parse($d));
        $this->assertSame('madres', $f('2027-05-10'));
        $this->assertSame('padre', $f('2027-06-20'));          // tercer domingo de junio
        $this->assertSame('semana_santa', $f('2027-03-22'));   // lunes de Semana Santa (Pascua: 28 de marzo)
        $this->assertSame('sismo', $f('2027-09-19'));
        $this->assertSame('posadas', $f('2026-12-16'));
        $this->assertSame('solemne', \App\Support\FechasRedes::FECHAS['sismo']['tono']);
        $this->assertNull($f('2027-12-12'));                   // fechas religiosas, fuera a propósito
        $this->assertSame('2028-04-16', \App\Support\FechasRedes::pascua(2028)->toDateString());
        // Un post de fecha no lleva liga: ni en el comentario de Facebook ni en Instagram
        $p = FacebookPost::create(['title' => 'Reyes', 'source_type' => 'fecha', 'caption' => 'Feliz día', 'slides' => [['tipo' => 'fecha']]]);
        $this->assertNull($p->comentarioFacebook());
        $this->assertStringNotContainsString('liga', $p->captionPara('instagram'));
    }

    public function test_el_dato_de_precios_solo_sale_de_anuncios_reales_publicados(): void
    {
        $zona = \App\Models\MarketZone::find(1);
        $base = ['market_zone_id' => 1, 'operation_type' => 'sale', 'property_type' => 'apartment', 'age_category' => 'mid', 'period' => '2026-12-01',
            'price_m2_low' => 52000, 'price_m2_avg' => 61400, 'price_m2_high' => 70200, 'sample_size' => 48, 'source' => 'portales'];
        DB::table('market_zone_snapshots')->insert($base + ['publicado_at' => null]);   // retenido para revisión
        $this->assertNull(RedesEditorial::datoZona($zona));

        DB::table('market_zone_snapshots')->update(['publicado_at' => now()]);
        $d = RedesEditorial::datoZona($zona);
        $this->assertSame('$61,400', $d['cifra']);
        $this->assertSame(48, $d['n']);
    }
}
