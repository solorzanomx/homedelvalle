<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Blog (2026-12-13, docs/funcionalidades/blog-autor-y-compartidos.md): los artículos los firma el perfil elegido (el
 * broker), no la cuenta de administración; sin «30+ años» por default; compartir medido con UTM y conteo.
 */
class BlogAutorCompartidosTest extends TestCase
{
    public function test_autor_y_compartidos(): void
    {
        $show = file_get_contents(resource_path('views/blog/show.blade.php'));
        $this->assertStringNotContainsString('30+ años', $show);
        $this->assertStringContainsString("route('blog.compartir')", $show);
        $this->assertStringContainsString("'utm_medium' => 'compartido'", $show);
        // Las campañas y el generador crean borradores a nombre del autor del blog
        $this->assertStringContainsString('BlogAutor::paraNuevo', file_get_contents(app_path('Services/BlogCampaignProducer.php')));
        $this->assertStringContainsString('BlogAutor::paraNuevo', file_get_contents(app_path('Http/Controllers/Admin/BlogGeneratorController.php')));
        // El selector «Autor» del editor solo lista brokers y equipo (antes salían también los clientes)
        $this->assertSame(2, substr_count(file_get_contents(app_path('Http/Controllers/Admin/PostController.php')), 'User::asignables('));
        $this->assertStringNotContainsString("User::where('role', 'admin')->value('id') ?? 1,", file_get_contents(app_path('Services/BlogCampaignProducer.php')));
    }
}
