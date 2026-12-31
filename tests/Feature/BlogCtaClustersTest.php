<?php

namespace Tests\Feature;

use App\Models\BlogCtaConfig;
use App\Models\FormSubmission;
use App\Models\PostCategory;
use App\Support\BlogCluster;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Concerns\SetsUpMinimalBlogSchema;
use Tests\TestCase;

/** Fase 3 del prompt de leads del blog (docs/funcionalidades/blog-cta-clusters.md). */
class BlogCtaClustersTest extends TestCase
{
    use SetsUpMinimalBlogSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateMinimalBlogSchema();
        if (! \Illuminate\Support\Facades\Schema::hasTable('blog_cta_configs')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true, '--path' => [
                'database/migrations/2026_09_29_150001_create_blog_cta_configs_table.php',
                'database/migrations/2026_12_08_100000_seed_blog_cta_renta_propietario.php',
            ]]);
        }
        // form_submissions no vive en el esquema mínimo del blog — se crea suelta, solo con lo
        // que este test necesita (igual que las demás tablas del trait).
        if (! \Illuminate\Support\Facades\Schema::hasTable('email_settings')) {
            \Illuminate\Support\Facades\Schema::create('email_settings', fn($t) => $t->id());
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('legal_documents')) {
            \Illuminate\Support\Facades\Schema::create('legal_documents', function ($t) {
                $t->id(); $t->string('type')->nullable(); $t->string('status')->nullable();
                $t->unsignedBigInteger('current_version_id')->nullable();
            });
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('clients')) {
            \Illuminate\Support\Facades\Schema::create('clients', function ($t) {
                $t->id(); $t->string('email')->nullable(); $t->timestamps();
            });
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('form_submissions')) {
            \Illuminate\Support\Facades\Schema::create('form_submissions', function ($t) {
                $t->id();
                $t->string('form_type');
                $t->string('source_page')->nullable();
                $t->string('full_name');
                $t->string('email')->nullable();
                $t->string('phone');
                $t->json('payload')->nullable();
                $t->string('lead_tag')->nullable();
                $t->string('client_type')->nullable();
                $t->string('lead_temperature')->default('warm');
                $t->string('status')->default('new');
                $t->string('utm_source')->nullable();
                $t->string('utm_medium')->nullable();
                $t->string('utm_campaign')->nullable();
                $t->string('referrer')->nullable();
                $t->unsignedBigInteger('landing_post_id')->nullable();
                $t->string('landing_label')->nullable();
                $t->string('ip')->nullable();
                $t->string('user_agent')->nullable();
                $t->unsignedBigInteger('assigned_to')->nullable();
                $t->unsignedBigInteger('client_id')->nullable();
                $t->timestamp('contacted_at')->nullable();
                $t->timestamp('seen_at')->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }
    }

    public function test_cluster_config_seed_has_all_clusters_with_copy(): void
    {
        $this->assertSame(count(BlogCluster::LABELS), BlogCtaConfig::count());
        foreach (array_keys(BlogCluster::LABELS) as $cluster) {
            $config = BlogCtaConfig::forCluster($cluster);
            $this->assertNotNull($config, "Falta la config del cluster {$cluster}");
            $this->assertNotEmpty($config->headline);
            $this->assertNotEmpty($config->whatsapp_message);
        }
    }

    public function test_herencias_shows_sell_variant_only_on_decided_slugs(): void
    {
        $cat = PostCategory::create(['slug' => 'herencias-y-sucesiones']);
        $undecided = $this->makePost(['slug' => 'cuanto-cuesta-sucesion-cdmx-2026', 'category_id' => $cat->id]);
        $decidedA = $this->makePost(['slug' => 'vender-propiedad-heredada-entre-hermanos', 'category_id' => $cat->id]);
        $decidedB = $this->makePost(['slug' => 'isr-venta-propiedad-heredada-mexico-2026', 'category_id' => $cat->id]);
        $decidedC = $this->makePost(['slug' => 'hermano-no-quiere-vender-propiedad-heredada-opciones-legales-cdmx', 'category_id' => $cat->id]);

        $this->assertFalse(BlogCluster::showsSellCta($undecided));
        $this->assertTrue(BlogCluster::showsSellCta($decidedA));
        $this->assertTrue(BlogCluster::showsSellCta($decidedB));
        $this->assertTrue(BlogCluster::showsSellCta($decidedC));
    }

    /** 2026-12-08: el dueño que quiere rentar llegaba como lead "vendedor"; ahora su post cierra con el form de renta. */
    public function test_posts_de_renta_crean_lead_de_propietario_renta(): void
    {
        Mail::fake();
        $cat = PostCategory::create(['slug' => 'vender-tu-propiedad']);
        $renta = $this->makePost(['slug' => 'en-cuanto-rento-mi-departamento-2-recamaras-benito-juarez', 'category_id' => $cat->id]);
        $poliza = $this->makePost(['slug' => 'poliza-juridica-o-fiador-para-rentar-mi-departamento', 'category_id' => $cat->id]);
        $venderORentar = $this->makePost(['slug' => 'vender-o-rentar-mi-departamento-benito-juarez', 'category_id' => $cat->id]);
        $comprarParaRentar = $this->makePost(['slug' => 'comprar-para-rentar-benito-juarez', 'category_id' => $cat->id]);

        $this->assertSame(BlogCluster::RENTA_PROPIETARIO, BlogCluster::forPost($renta));
        $this->assertSame(BlogCluster::RENTA_PROPIETARIO, BlogCluster::forPost($poliza));
        $this->assertSame(BlogCluster::PROCESO_VENTA, BlogCluster::forPost($venderORentar));
        $this->assertSame(BlogCluster::PROCESO_VENTA, BlogCluster::forPost($comprarParaRentar));
        // 2026-12-09: "rentas" y "rentarse" también son de renta (antes caían en venta)
        $this->assertSame(BlogCluster::RENTA_PROPIETARIO, BlogCluster::forPost($this->makePost(['slug' => 'administracion-de-rentas-cdmx-cuanto-cuesta', 'category_id' => $cat->id])));
        $this->assertSame(BlogCluster::RENTA_PROPIETARIO, BlogCluster::forPost($this->makePost(['slug' => 'cuanto-tarda-en-rentarse-un-departamento-benito-juarez', 'category_id' => $cat->id])));

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $renta->id, 'location' => 'final'])
            ->set('whatsapp', '5511113333')
            ->set('colonia', 'Del Valle Centro')
            ->call('submit')
            ->assertHasNoErrors();

        $lead = FormSubmission::where('phone', '5511113333')->first();
        $this->assertSame('propietario_renta', $lead->form_type);
        $this->assertSame('owner', $lead->client_type);
    }

    public function test_manual_cluster_override_wins_over_heuristic(): void
    {
        $post = $this->makePost(['slug' => 'post-cualquiera', 'cluster' => BlogCluster::PROCESO_VENTA]);

        $this->assertSame(BlogCluster::PROCESO_VENTA, BlogCluster::forPost($post));
    }

    public function test_cta_capture_creates_a_lead_without_email_and_name_is_optional(): void
    {
        Mail::fake();
        $cat = PostCategory::create(['slug' => 'zonificacion-desarrollo']);
        $post = $this->makePost(['slug' => 'vender-casa-constructora-proceso-tiempos-cdmx', 'category_id' => $cat->id]);

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id, 'location' => 'final'])
            ->set('whatsapp', '5511112222')
            ->set('colonia', 'Del Valle Centro')
            ->set('aviso', true)
            ->call('submit')
            ->assertSet('submitted', true)
            ->assertHasNoErrors();

        $lead = FormSubmission::where('phone', '5511112222')->first();
        $this->assertNotNull($lead);
        $this->assertNull($lead->email);
        $this->assertSame('vendedor_predio', $lead->form_type);
        $this->assertSame('Lead del blog', $lead->full_name);
        $this->assertSame('Del Valle Centro', $lead->payload['colonia']);
    }

    /** Optimización post-lanzamiento: el correo sigue siendo opcional, pero si lo dan sí se guarda. */
    public function test_cta_capture_saves_optional_email_when_given(): void
    {
        Mail::fake();
        $post = $this->makePost(['slug' => 'post-con-correo-opcional']);

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id, 'location' => 'inline'])
            ->set('whatsapp', '5511113333')
            ->set('colonia', 'Del Valle Centro')
            ->set('email', 'prospecto@correo.com')
            ->set('aviso', true)
            ->call('submit');

        $lead = FormSubmission::where('phone', '5511113333')->first();
        $this->assertSame('prospecto@correo.com', $lead->email);
    }

    public function test_cta_capture_honeypot_blocks_silently(): void
    {
        Mail::fake();
        $post = $this->makePost(['slug' => 'post-honeypot']);

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id, 'location' => 'inline'])
            ->set('whatsapp', '5599998888')
            ->set('colonia', 'Del Valle Centro')
            ->set('aviso', true)
            ->set('website_url', 'soy un bot')
            ->call('submit');

        $this->assertDatabaseMissing('form_submissions', ['phone' => '5599998888']);
    }

    public function test_cta_capture_requires_whatsapp_but_not_name(): void
    {
        $post = $this->makePost(['slug' => 'post-sin-whatsapp']);

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id])
            ->set('aviso', true)
            ->call('submit')
            ->assertHasErrors('whatsapp')
            ->assertHasNoErrors('name');
    }

    /**
     * Hallazgo 2026-09-30: sin colonia no había forma de saber si un lead era de Benito Juárez. Desde 2026-12-31 (GA4:
     * en celular 4 de cada 5 se iban del formulario) la colonia va en el PASO 2: el lead se guarda con el WhatsApp y
     * la colonia se pide después, del mismo catálogo (nunca texto libre).
     */
    public function test_cta_capture_pide_la_colonia_en_el_paso_dos_del_catalogo(): void
    {
        Mail::fake();
        $post = $this->makePost(['slug' => 'post-sin-colonia']);

        // Paso 1 solo con WhatsApp: el lead ya se guarda, sin colonia
        $c = Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id])
            ->set('whatsapp', '5511114444')->set('aviso', true)
            ->call('submit')
            ->assertHasNoErrors()->assertSet('submitted', true)->assertSet('pasoDosHecho', false);
        $lead = FormSubmission::where('phone', '5511114444')->first();
        $this->assertNotNull($lead);
        $this->assertArrayNotHasKey('colonia', (array) $lead->payload);

        // Paso 2: colonia inventada → error; del catálogo → se guarda en ESE lead
        $c->set('colonia', 'zona que no existe')->call('completar')->assertHasErrors('colonia');
        $c->set('colonia', 'Del Valle Centro')->set('email', 'paso2@correo.com')->call('completar')->assertHasNoErrors()->assertSet('pasoDosHecho', true);
        $lead->refresh();
        $this->assertSame('Del Valle Centro', $lead->payload['colonia']);
        $this->assertSame('paso2@correo.com', $lead->email);

        // El id del lead no se puede cambiar desde el navegador (#[Locked])
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        $c->set('leadId', 999);
    }

    public function test_cta_capture_colonia_invalida_en_paso_uno_tambien_se_rechaza(): void
    {
        Mail::fake();
        $post = $this->makePost(['slug' => 'post-colonia-invalida']);
        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id])
            ->set('whatsapp', '5511114445')->set('colonia', 'zona que no existe')->set('aviso', true)
            ->call('submit')
            ->assertHasErrors('colonia');
        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id])
            ->set('whatsapp', '5511114446')->set('colonia', \App\Support\BenitoJuarezColonias::FUERA_DE_BJ)->set('aviso', true)
            ->call('submit')
            ->assertHasNoErrors('colonia')->assertSet('pasoDosHecho', true);
    }

    public function test_cta_capture_rejects_obviously_fake_phone_numbers(): void
    {
        $post = $this->makePost(['slug' => 'post-telefono-falso']);

        Livewire::test(\App\Livewire\Blog\CtaCapture::class, ['postId' => $post->id])
            ->set('whatsapp', '5555555555')->set('colonia', 'Del Valle Centro')->set('aviso', true)
            ->call('submit')
            ->assertHasErrors('whatsapp');

        $this->assertDatabaseMissing('form_submissions', ['phone' => '5555555555']);
    }

    public function test_admin_cta_config_routes_exist_and_require_staff(): void
    {
        $this->assertTrue(Route::has('admin.blog-ctas.index'));
        $this->assertTrue(Route::has('admin.blog-ctas.update'));
        $this->assertContains('viewer', Route::getRoutes()->getByName('admin.blog-ctas.index')->gatherMiddleware());
    }

    /** Formulario rápido de media página (2026-12-31): mismo patrón de dos pasos; el nombre ya no es obligatorio. */
    public function test_formulario_rapido_en_dos_pasos(): void
    {
        Mail::fake();
        $c = Livewire::test(\App\Livewire\Forms\BlogQuickValuationForm::class, ['sourcePage' => '/blog/post-de-prueba'])
            ->set('whatsapp', '5511117777')->set('aviso', true)
            ->call('submit')
            ->assertHasNoErrors()->assertSet('submitted', true)->assertSet('pasoDosHecho', false);
        $lead = FormSubmission::where('phone', '5511117777')->first();
        $this->assertSame('Lead del blog', $lead->full_name);
        $c->set('colonia', 'Del Valle Centro')->call('completar')->assertHasNoErrors()->assertSet('pasoDosHecho', true);
        $this->assertSame('Del Valle Centro', $lead->fresh()->payload['colonia']);
    }

    /** form_abandon: el último campo que tocó quien se va sin enviar (2026-12-31). */
    public function test_el_layout_mide_el_abandono_de_formularios(): void
    {
        $l = file_get_contents(resource_path('views/layouts/public.blade.php'));
        $this->assertStringContainsString("hdvTrack('form_abandon'", $l);
        $this->assertStringContainsString('ultimo_campo', $l);
        $this->assertStringContainsString("'pagehide'", $l);
    }
}
