<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 📎 Material de apoyo (2026-12-14, docs/funcionalidades/blog-material-apoyo.md): el artículo para un dueño que está
 * decidiendo la exclusiva va sin formularios ni banners, y la apertura solo cuenta con la liga personal firmada.
 */
class BlogMaterialApoyoTest extends TestCase
{
    public function test_material_sin_modulos_y_apertura_solo_con_firma(): void
    {
        $v = file_get_contents(resource_path('views/blog/show.blade.php'));
        $this->assertStringContainsString('$material ? \'\' : $valuationCtaHtml', $v);
        $this->assertStringContainsString('$material ? \'\' : $clusterCtaHtml', $v);
        $this->assertStringContainsString('@unless($material)', $v);              // sin formulario a media lectura ni barra fija
        $this->assertStringContainsString('¿Te quedó alguna duda?', $v);

        $m = file_get_contents(app_path('Support/MaterialApoyo.php'));
        $this->assertStringContainsString('URL::hasValidSignature($request, false)', $m);   // sin firma no se registra
        $this->assertStringContainsString('urlPublica(URL::signedRoute(', $m);            // liga al sitio público, no al CRM
        $this->assertStringContainsString("'material_apoyo'", file_get_contents(app_path('Models/Post.php')));

        // Un {{IMGn}} sin imagen nunca se ve en el sitio
        $this->assertStringNotContainsString('{{IMG', \App\Support\BlogBodyEnhancer::stripImageSlots('<p>Hola</p><p>{{IMG1}}</p><h2>X</h2> {{IMG2}}'));
        // La serie nace como borrador, con la marca y sin cifra de comisión
        foreach (glob(database_path('seeders/blog-posts/material/*.html')) as $f) {
            $t = strip_tags(file_get_contents($f));
            $this->assertDoesNotMatchRegularExpression('/\b5\s?%/', $t, basename($f));
            $this->assertStringContainsString('Preguntas frecuentes', file_get_contents($f), basename($f));
        }
        $this->assertStringContainsString("'status' => 'draft'", file_get_contents(database_path('migrations/2026_12_14_130000_seed_posts_material_apoyo.php')));

        // Mandar desde la ficha: solo personal del CRM
        $this->assertContains('viewer', (array) Route::getRoutes()->getByName('admin.material-apoyo.enviar')->gatherMiddleware());
    }
}
