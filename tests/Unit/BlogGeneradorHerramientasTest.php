<?php

namespace Tests\Unit;

use App\Services\BlogAIService;
use PHPUnit\Framework\TestCase;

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
}
