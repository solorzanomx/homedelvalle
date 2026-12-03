<?php

namespace Tests\Unit;

use App\Models\PropertyPhoto;
use Tests\TestCase;

/** Galería de fotos (2026-12-03, docs/funcionalidades/galeria-fotos.md). */
class GaleriaFotosTest extends TestCase
{
    public function test_reglas_de_la_galeria(): void
    {
        $this->assertSame(40, PropertyPhoto::MAX);
        $ctl = file_get_contents(app_path('Http/Controllers/PropertyPhotoController.php'));
        // La primera foto es la portada: ordenar() la fija; ya no hay estrella aparte
        $this->assertStringContainsString("'is_primary' => \$pos === 0", $ctl);
        // Liga del celular: firma relativa (SeparateAdminHost la pasa del subdominio admin al dominio público)
        $this->assertStringContainsString('absolute: false', $ctl);
        $this->assertStringContainsString("'signed:relative'", file_get_contents(base_path('routes/web.php')));
        // Una sola galería en alta y edición
        foreach (['create', 'edit'] as $v) {
            $this->assertStringContainsString("@include('properties._galeria'", file_get_contents(resource_path("views/properties/{$v}.blade.php")));
        }
        // Nunca capture= en un input de archivo (regla del repo)
        foreach (['properties/_galeria.blade.php', 'properties/fotos-celular.blade.php'] as $v) {
            $this->assertStringNotContainsString('capture=', file_get_contents(resource_path("views/{$v}")));
        }
        // La galería vive dentro del formulario de la propiedad: sus controles no llevan name
        $this->assertDoesNotMatchRegularExpression('/<(input|select|textarea)[^>]*\sname=/', file_get_contents(resource_path('views/properties/_galeria.blade.php')));
    }

    public function test_calidad_y_huella_con_gd(): void
    {
        $dir = storage_path('framework/testing');
        @mkdir($dir, 0777, true);
        $oscura = imagecreatetruecolor(1200, 900);
        imagefill($oscura, 0, 0, imagecolorallocate($oscura, 8, 8, 10));
        \Illuminate\Support\Facades\Storage::fake('public');
        ob_start();
        imagejpeg($oscura);
        \Illuminate\Support\Facades\Storage::disk('public')->put('t/oscura.jpg', ob_get_clean());
        $f = new PropertyPhoto(['path' => 't/oscura.jpg']);
        $r = \App\Support\FotoInmueble::calidad($f);
        $this->assertTrue($r['calidad']['oscura'] ?? false);
        $this->assertArrayNotHasKey('vertical', $r['calidad']);
        $this->assertSame(16, strlen($r['hash']));
    }
}
