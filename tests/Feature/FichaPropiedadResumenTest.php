<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Ficha de la propiedad "en qué va y qué le falta" (2026-11-29). docs/funcionalidades/ficha-propiedad-resumen.md
 * Protege: sin style anidado (las 2 columnas), estado real (no "Disponible" a todo), resumen cableado,
 * el botón de renta ya no crea un trato vacío con otro nombre.
 */
class FichaPropiedadResumenTest extends TestCase
{
    public function test_ficha_propiedad(): void
    {
        $v = file_get_contents(resource_path('views/properties/show.blade.php'));
        $ini = strpos($v, "@section('styles')");
        $sec = substr($v, $ini, strpos($v, '@endsection', $ini) - $ini);
        $this->assertStringNotContainsString('<style', $sec);
        $this->assertStringContainsString('.prop-layout', $sec);
        $this->assertStringNotContainsString('<span class="badge badge-green">Disponible</span>@endif', $v);
        $this->assertStringContainsString("\$resumen['falta']", $v);
        $this->assertStringContainsString('Iniciar trato con inquilino', $v);
        $this->assertDoesNotMatchRegularExpression('/\w@(if|foreach|endif)\b/', $v);

        // Estados que antes salían como "Disponible"
        $this->assertSame('Borrador (captación sin completar)', \App\Support\ClienteResumen::estadoInmueble('inactive')[0]);
        $this->assertSame('Archivada', \App\Support\ClienteResumen::estadoInmueble('archived')[0]);
    }
}
