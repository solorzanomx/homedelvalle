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
}
