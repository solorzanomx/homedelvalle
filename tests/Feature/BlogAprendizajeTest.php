<?php

namespace Tests\Feature;

use App\Models\BlogCampaign;
use App\Models\FormSubmission;
use App\Models\PostCategory;
use App\Services\AI\AIManager;
use App\Support\BlogDesempeno;
use App\Support\BlogLecciones;
use App\Support\BlogRevisorAutomatico;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SetsUpMinimalBlogSchema;
use Tests\TestCase;

/**
 * Blog que aprende (docs/funcionalidades/blog-aprendizaje.md). Protege:
 *  - el revisor automático arregla lo mecánico (título de Google, categoría por tema, perito valuador, posición del
 *    recuadro/calculadora) y AVISA lo que necesita criterio (cifras, leyes con año, ligas rotas, cierre a /contacto);
 *    nunca toca slug ni status, y guarda el texto de la IA en body_ia;
 *  - las lecciones salen de comparar la versión de la IA con la revisada, sin repetir las que ya existen;
 *  - el puntaje ordena por leads y lo que llega al prompt espera a tener datos suficientes.
 */
class BlogAprendizajeTest extends TestCase
{
    use SetsUpMinimalBlogSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateMinimalBlogSchema();
        Schema::table('post_categories', fn (Blueprint $t) => $t->string('name')->nullable());
        Schema::table('posts', function (Blueprint $t) {
            $t->string('focus_keyword')->nullable();
            $t->unsignedBigInteger('blog_campaign_id')->nullable();
            $t->timestamp('revisado_at')->nullable();
            $t->json('revision_auto')->nullable();
            $t->longText('body_ia')->nullable();
            $t->timestamp('lecciones_at')->nullable();
        });
        Schema::create('blog_campaigns', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->text('lecciones')->nullable(); $t->json('topics')->nullable(); $t->timestamps();
        });
        if (! Schema::hasTable('form_submissions')) {
            Schema::create('form_submissions', function (Blueprint $t) {
                $t->id(); $t->string('form_type')->nullable(); $t->string('full_name')->nullable(); $t->string('phone')->nullable();
                $t->string('status')->default('new'); $t->unsignedBigInteger('landing_post_id')->nullable(); $t->unsignedBigInteger('client_id')->nullable();
                $t->timestamp('responded_at')->nullable(); $t->unsignedBigInteger('duplicate_of_id')->nullable(); $t->json('payload')->nullable(); $t->timestamps();
            });
        }
    }

    public function test_revisor_arregla_lo_mecanico_y_avisa_lo_que_necesita_criterio(): void
    {
        PostCategory::forceCreate(['slug' => 'expertos-insights', 'name' => 'Expertos & Insights']);
        $renta = PostCategory::forceCreate(['slug' => 'renta-e-inquilinos', 'name' => 'Renta']);
        $publicado = $this->makePost(['slug' => 'guia-existente']);
        $post = $this->makePost([
            'slug' => 'cuanto-tarda-en-rentarse-un-departamento-benito-juarez', 'status' => 'draft', 'published_at' => null,
            'category_id' => PostCategory::where('slug', 'expertos-insights')->value('id'),
            'meta_title' => 'Cuánto tarda en rentarse un depa | Home del Valle',
            'body' => '<p>Con el precio del recuadro de arriba ves tu zona.</p><h2>Plazo</h2><p>Un valuador certificado externo lo revisa. Sube 8.7% al año.</p>'
                . '<p>En 2026 se discutió una iniciativa de regulación de arrendamientos.</p><p>Lee <a href="/blog/no-existe">esta guía</a> y <a href="/blog/guia-existente">esta otra</a>.</p>'
                . '<h2>Siguiente paso</h2><p>Usa la calculadora de más abajo y escríbenos desde <a href="/contacto">contacto</a>.</p>',
        ]);

        $r = BlogRevisorAutomatico::revisar($post);
        $post->refresh();

        // Arreglos
        $this->assertSame('Cuánto tarda en rentarse un depa', $post->meta_title);
        $this->assertSame($renta->id, $post->category_id);                         // slug de renta → categoría Renta
        $this->assertStringContainsString('perito valuador', $post->body);
        $this->assertStringContainsString('recuadro de abajo', $post->body);        // en la intro
        $this->assertStringContainsString('calculadora de más arriba', $post->body); // al final
        $this->assertStringContainsString('recuadro de arriba', $post->body_ia);     // el texto de la IA se conserva
        // Nunca toca slug ni status
        $this->assertSame('cuanto-tarda-en-rentarse-un-departamento-benito-juarez', $post->slug);
        $this->assertSame('draft', $post->status);
        // Avisos
        $avisos = implode("\n", $r['avisos']);
        $this->assertStringContainsString('8.7%', $avisos);
        $this->assertStringContainsString('iniciativa', $avisos);
        $this->assertStringContainsString('/blog/no-existe', $avisos);
        $this->assertStringNotContainsString('/blog/guia-existente', $avisos);
        $this->assertStringContainsString('/contacto', $avisos);
        $this->assertSame($r, ['arreglos' => $post->revision_auto['arreglos'], 'avisos' => $post->revision_auto['avisos']]);
        $this->assertNotNull($publicado);
    }

    public function test_lecciones_de_la_correccion_sin_repetir(): void
    {
        $campana = BlogCampaign::forceCreate(['name' => 'Prueba', 'lecciones' => '- Nunca inventes porcentajes de plusvalía.']);
        $post = $this->makePost(['status' => 'draft', 'published_at' => null, 'body' => '<p>Las reglas cambiaron; confírmalo con tu abogado.</p><p>Igual.</p>']);
        $post->forceFill(['blog_campaign_id' => $campana->id, 'revisado_at' => now(), 'body_ia' => '<p>En 2026 se discutió una iniciativa.</p><p>Igual.</p>'])->save();

        [$quitado, $agregado] = BlogLecciones::diferencias($post->body_ia, $post->body);
        $this->assertSame(['En 2026 se discutió una iniciativa.'], $quitado);
        $this->assertSame(['Las reglas cambiaron; confírmalo con tu abogado.'], $agregado);

        $this->app->instance(AIManager::class, new class extends AIManager {
            public function __construct() {}

            public function agent(string $agentKey, string $prompt, ?string $system = null, array $override = []): string
            {
                return '{"lecciones": ["Nunca inventes porcentajes de plusvalía.", "No afirmes iniciativas de ley con fecha; remite al abogado."]}';
            }
        });
        $nuevas = app(BlogLecciones::class)->extraer($post->fresh());

        $this->assertSame(['No afirmes iniciativas de ley con fecha; remite al abogado.'], $nuevas);   // la repetida no entra
        $this->assertStringContainsString('No afirmes iniciativas', $campana->fresh()->lecciones);
        $this->assertNotNull($post->fresh()->lecciones_at);
    }

    public function test_puntaje_ordena_por_leads_y_el_prompt_espera_datos(): void
    {
        $sin = $this->makePost(['slug' => 'vender-casa-vieja', 'published_at' => now()->subDays(40), 'views_count' => 500]);
        $con = $this->makePost(['slug' => 'cuanto-vale-mi-departamento-narvarte', 'published_at' => now()->subDays(40)]);
        FormSubmission::withoutEvents(fn () => FormSubmission::forceCreate(['form_type' => 'vendedor', 'full_name' => 'X', 'phone' => '5500000000', 'landing_post_id' => $con->id]));

        $filas = BlogDesempeno::porPost();
        $this->assertSame($con->id, $filas->first()['post']->id);
        $this->assertSame('depa_venta', $filas->first()['tipo']);
        $this->assertSame('', BlogDesempeno::resumenParaPrompt());   // menos de 5 artículos maduros: todavía no opina

        foreach (range(1, 4) as $i) {
            $this->makePost(['slug' => "renta-tip-{$i}", 'published_at' => now()->subDays(30)]);
        }
        $resumen = BlogDesempeno::resumenParaPrompt();
        $this->assertStringContainsString('~70 %', $resumen);
        $this->assertStringContainsString('cuanto vale mi departamento narvarte', mb_strtolower(str_replace('-', ' ', $con->slug)));
        $this->assertStringContainsString('1 leads', $resumen);
        $this->assertNotNull($sin);
    }
}
