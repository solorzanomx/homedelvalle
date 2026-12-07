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
}
