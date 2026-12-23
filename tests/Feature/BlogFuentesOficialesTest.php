<?php

namespace Tests\Feature;

use App\Support\BlogRevisorAutomatico;
use App\Support\FuentesOficiales;
use Tests\TestCase;

/** Fuentes oficiales del blog (2026-12-23, docs/funcionalidades/blog-fuentes-oficiales.md). */
class BlogFuentesOficialesTest extends TestCase
{
    public function test_liga_solo_la_primera_mencion_y_nunca_en_titulos_ni_dentro_de_otra_liga(): void
    {
        $h = '<h2>SEDUVI y tu predio</h2><p>Consulta en <a href="/analiza-tu-predio">SEDUVI</a> o en SEDUVI. Luego SEDUVI otra vez.</p>'
            . '<p>El Registro Público y el Código Civil de la CDMX. Satisfecho, el sat no es sigla aquí.</p>';
        $o = FuentesOficiales::enlazar($h);

        $this->assertStringContainsString('<h2>SEDUVI y tu predio</h2>', $o);
        $this->assertSame(1, substr_count($o, 'metropolis.cdmx.gob.mx'));
        $this->assertStringContainsString('antes SEDUVI', \App\Support\FuentesOficiales::recuadro('Uso de suelo H4', '<p>SEDUVI</p>'));   // la SEDUVI se extinguió en 2024
        $this->assertStringContainsString('<a href="/analiza-tu-predio">SEDUVI</a>', $o);
        $this->assertSame(1, substr_count($o, '(hoy, Secretaría de Planeación'));
        $this->assertStringContainsString('>Registro Público</a>', $o);
        $this->assertStringContainsString('>Código Civil de la CDMX</a>', $o);
        $this->assertStringNotContainsString('sat.gob.mx', $o);   // siglas solo en mayúsculas
        $this->assertStringContainsString('rel="noopener"', $o);
    }

    public function test_recuadro_por_tema_con_fecha_y_sin_ligas_inventadas(): void
    {
        $this->assertSame(['zonificacion'], FuentesOficiales::temas('Uso de suelo H3 en Benito Juárez: qué puedes construir'));
        $claves = FuentesOficiales::paraArticulo('Uso de suelo H3 en Benito Juárez', '<p>Lo regula el Código Civil.</p>');
        $this->assertSame('seduvi', $claves[0]);
        $this->assertLessThanOrEqual(6, count($claves));

        $r = FuentesOficiales::recuadro('Aumento de renta 2027 CDMX', '<p>inquilino</p>');
        $this->assertStringContainsString('Fuentes oficiales', $r);
        $this->assertStringContainsString('inegi.org.mx', $r);
        $this->assertStringContainsString('Ligas revisadas el', $r);
        foreach (FuentesOficiales::CATALOGO as $k => [, $url]) {
            $this->assertTrue(str_starts_with($url, 'https://') || str_starts_with($url, 'http://') || str_starts_with($url, '/'), $k);
        }
    }

    public function test_revisor_avisa_si_falta_fuente_o_hay_liga_no_oficial(): void
    {
        $m = new \ReflectionMethod(BlogRevisorAutomatico::class, 'fuentes');
        $sinFuente = $m->invoke(null, 'Casa heredada con adeudos', '<p>Los herederos de la sucesión…</p>', 'Los herederos de la sucesión y la herencia del intestado');
        $this->assertStringContainsString('Sin fuente oficial', implode(' ', $sinFuente));

        $conFuente = $m->invoke(null, 'Casa heredada', '<p><a href="https://www.zillow.com/x">x</a> <a href="https://www.sat.gob.mx/y">y</a></p>', 'herencia sucesión herederos Código Civil');
        $this->assertCount(1, $conFuente);
        $this->assertStringContainsString('zillow.com', $conFuente[0]);
    }

    public function test_conectado_en_el_blog_y_en_el_generador(): void
    {
        $vista = file_get_contents(resource_path('views/blog/show.blade.php'));
        $this->assertStringContainsString('FuentesOficiales::enlazar', $vista);
        $this->assertStringContainsString('{!! $fuentesHtml !!}', $vista);
        $this->assertStringContainsString('NUNCA escribas ligas a sitios externos', file_get_contents(app_path('Services/BlogAIService.php')));
    }
}
