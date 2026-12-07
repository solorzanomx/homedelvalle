<?php

namespace Tests\Unit;

use App\Services\BlogAIService;
use Tests\TestCase;

/** El generador de artículos conoce las herramientas que captan (docs/funcionalidades/blog-generador-herramientas.md). */
class BlogGeneradorHerramientasTest extends TestCase
{
    public function test_el_generador_puede_enlazar_calculadora_y_analiza_tu_predio(): void
    {
        $paginas = (new \ReflectionClass(BlogAIService::class))->getConstant('INTERNAL_PAGES');
        $this->assertContains('/cuanto-vale-mi-inmueble', $paginas);
        $this->assertContains('/analiza-tu-predio', $paginas);
    }

    public function test_el_editor_no_convierte_enlaces_internos_al_host_del_crm(): void
    {
        // Sin convert_urls:false, TinyMCE guardaba "/precios" como https://admin.homedelvalle.mx/precios.
        foreach (['posts/create', 'posts/edit', 'pages/create', 'pages/edit'] as $v) {
            $this->assertStringContainsString('convert_urls: false', file_get_contents(__DIR__ . "/../../resources/views/admin/{$v}.blade.php"), $v);
        }
    }

    public function test_desde_noviembre_el_anio_editorial_es_el_siguiente(): void
    {
        $this->assertSame(2027, BlogAIService::anioEditorial(new \DateTime('2026-12-06')));
        $this->assertSame(2027, BlogAIService::anioEditorial(new \DateTime('2026-11-01')));
        $this->assertSame(2026, BlogAIService::anioEditorial(new \DateTime('2026-10-31')));
    }

    public function test_articulos_de_departamento_cierran_con_la_calculadora(): void
    {
        $post = fn ($slug) => (new \App\Models\Post())->forceFill(['slug' => $slug]);
        $this->assertTrue(\App\Support\BlogCluster::llevaCalculadora($post('cuanto-vale-mi-departamento-en-del-valle')));
        $this->assertTrue(\App\Support\BlogCluster::llevaCalculadora($post('vender-o-rentar-mi-depa-bj')));
        $this->assertFalse(\App\Support\BlogCluster::llevaCalculadora($post('heredar-departamento-benito-juarez-pasos-venderlo')));
        $this->assertFalse(\App\Support\BlogCluster::llevaCalculadora($post('plusvalia-benito-juarez')));

        $show = file_get_contents(__DIR__ . '/../../resources/views/blog/show.blade.php');
        $this->assertStringContainsString("livewire:forms.valor-inmueble :source-page=\"'/blog/' . \$post->slug\"", $show);
        $this->assertStringContainsString("'source_page' => \$this->sourcePage", file_get_contents(__DIR__ . '/../../app/Livewire/Forms/ValorInmueble.php'));
    }

    public function test_respuesta_corta_toma_la_zona_del_slug(): void
    {
        $z = fn ($slug) => \App\Support\PrecioDepaBlog::zonasDe((new \App\Models\Post())->forceFill(['slug' => $slug]));
        $this->assertSame(['narvarte'], $z('cuanto-vale-mi-departamento-en-narvarte'));
        $this->assertSame(['del-valle'], $z('cuanto-vale-mi-departamento-en-del-valle'));
        $this->assertSame(['napoles-florida', 'portales'], $z('cuanto-vale-mi-departamento-en-napoles-o-portales'));
        $this->assertSame([], $z('vender-mi-departamento-con-hipoteca-cdmx'));
    }

    public function test_el_contexto_web_no_se_copia_como_cifras(): void
    {
        $src = file_get_contents(__DIR__ . '/../../app/Services/BlogAIService.php');
        $this->assertStringNotContainsString('úsalos en el artículo', $src);
        $this->assertStringContainsString('porcentajes de plusvalía ni proyecciones', $src);
    }

    public function test_recuadro_general_de_bj_con_renta_si_el_post_habla_de_rentar(): void
    {
        $p = fn ($slug) => (new \App\Models\Post())->forceFill(['slug' => $slug]);
        $this->assertTrue(\App\Support\PrecioDepaBlog::hablaDeRenta($p('vender-o-rentar-mi-departamento-benito-juarez')));
        $this->assertTrue(\App\Support\PrecioDepaBlog::hablaDeRenta($p('en-cuanto-rento-mi-departamento-de-2-recamaras')));
        $this->assertFalse(\App\Support\PrecioDepaBlog::hablaDeRenta($p('cuanto-vale-mi-departamento-en-narvarte')));
        $this->assertSame([], \App\Support\PrecioDepaBlog::zonasDe($p('vender-o-rentar-mi-departamento-benito-juarez')));
        $this->assertStringContainsString("'roma-sur-doctores'", file_get_contents(__DIR__ . '/../../app/Support/PrecioDepaBlog.php'));
    }
}
