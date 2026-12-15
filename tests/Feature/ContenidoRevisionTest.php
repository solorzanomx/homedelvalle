<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Revisión de Contenido 2026-12-15 (docs/funcionalidades/contenido-revision.md). */
class ContenidoRevisionTest extends TestCase
{
    public function test_paginas_p_repetidas_redirigen_y_las_vacias_dan_404(): void
    {
        $this->get('/p/inicio')->assertRedirect('/')->assertStatus(301);
        $this->get('/p/nosotros')->assertRedirect('/nosotros');

        Schema::dropIfExists('pages');
        Schema::create('pages', fn (Blueprint $t) => [$t->id(), $t->string('title'), $t->string('slug'), $t->text('body')->nullable(),
            $t->boolean('use_sections')->default(false), $t->text('sections')->nullable(), $t->boolean('is_landing')->default(false),
            $t->boolean('is_published')->default(true), $t->timestamps()]);
        DB::table('pages')->insert(['title' => 'Office', 'slug' => 'office', 'body' => '<p> </p>', 'is_published' => true]);
        $this->get('/p/office')->assertNotFound();
    }

    public function test_limpieza_de_testimonios_y_paginas_vacias(): void
    {
        foreach (['testimonials', 'pages'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('testimonials', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->text('content'), $t->boolean('is_active')->default(true), $t->boolean('is_featured')->default(false), $t->timestamps()]);
        Schema::create('pages', fn (Blueprint $t) => [$t->id(), $t->string('slug'), $t->text('body')->nullable(), $t->boolean('use_sections')->default(false), $t->text('sections')->nullable(), $t->boolean('is_published')->default(true), $t->timestamps()]);
        DB::table('testimonials')->insert([
            ['name' => 'Claudia Reyes', 'content' => 'Tenía el departamento parado desde hacía 5 meses con otra inmobiliaria.', 'is_active' => false],
            ['name' => 'Laura', 'content' => 'Gracias por su excelente servicio y felicidades por su 30 años.', 'is_active' => true],
            ['name' => 'Salvador', 'content' => 'Cerramos una buena operación.', 'is_active' => true],
        ]);
        DB::table('pages')->insert([['slug' => 'office', 'body' => ''], ['slug' => 'con-texto', 'body' => '<p>Hola</p>']]);

        (require database_path('migrations/2026_12_15_130000_contenido_limpieza_publica.php'))->up();

        $this->assertFalse(DB::table('testimonials')->where('name', 'Claudia Reyes')->exists());
        $this->assertSame(1, (int) DB::table('testimonials')->where('name', 'Laura')->value('is_active'));   // testimonio real: se queda tal cual
        $this->assertSame(1, (int) DB::table('testimonials')->where('name', 'Salvador')->value('is_active'));
        $this->assertSame(0, (int) DB::table('pages')->where('slug', 'office')->value('is_published'));
        $this->assertSame(1, (int) DB::table('pages')->where('slug', 'con-texto')->value('is_published'));
    }

    public function test_menu_blog_redes_sitio_y_herramientas_anteriores(): void
    {
        $menu = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $b = substr($menu, strpos($menu, '6: BLOG / REDES / SITIO WEB'), 12000);
        foreach (['> Artículos', '> Campañas IA', '> Calendario', '> Calculadora de sucesión', '> Botones por tema', '> Categorías y etiquetas', '> Redirects',
                  '> Plan del mes', '> Publicaciones', '> Inicio', '> Pie de página', '> Testimonios', '> Colaboradores', '> Herramientas anteriores'] as $t) {
            $this->assertStringContainsString($t, $b, $t);
        }
        foreach (['> Carruseles IG', '> Historias', '> Plantillas IA', '> Test imágenes IA', '> Formularios', '> Menús', '> Medios', '> Calendario Social', '> Blog → Leads'] as $fuera) {
            $this->assertStringNotContainsString($fuera, $b, $fuera);
        }
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.contenido.anteriores'));
    }

    public function test_ordenar_categorias_reparte_por_tema_sin_tocar_en_simulacion(): void
    {
        $p = fn (string $slug) => new \App\Models\Post(['slug' => $slug]);
        $c = \App\Console\Commands\OrdenarCategoriasBlog::class;
        $this->assertSame('herencias-y-sucesiones', $c::categoriaPorSlug($p('que-pasa-con-el-testamento')));
        $this->assertSame('zonificacion-desarrollo', $c::categoriaPorSlug($p('vender-casa-constructora-proceso')));
        $this->assertSame('vender-tu-propiedad', $c::categoriaPorSlug($p('gravamenes-en-propiedad-cdmx-como-limpiarlos')));
        $this->assertSame('renta-e-inquilinos', $c::categoriaPorSlug($p('inquilino-no-paga')));
        $this->assertNull($c::categoriaPorSlug($p('algo-sin-tema')));
        // Unir categorías nunca cambia el formulario: origen y destino tienen el mismo tema (o el origen no tenía)
        foreach ($c::UNIR_CATEGORIAS as $de => $a) {
            $this->assertTrue(\App\Support\BlogCluster::paraCategoria($de) === null || \App\Support\BlogCluster::paraCategoria($de) === \App\Support\BlogCluster::paraCategoria($a), $de);
        }
    }
}
