<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** La migración que quita el nombre de la titular del aviso, términos y cookies (2026-12-31) deja frases correctas. */
class LegalSinNombreTest extends TestCase
{
    public function test_deja_home_del_valle_como_responsable(): void
    {
        $m = require __DIR__ . '/../../database/migrations/2026_12_31_140000_legal_sin_nombre_de_la_titular.php';
        $n = 'Ana Laura ' . 'Monsivais Flores';
        $this->assertSame(
            '<p><strong>Home del Valle Bienes Raíces</strong> («Home del Valle»), con domicilio en X, es responsable',
            $m::limpiar("<p><strong>{$n}</strong>, quien ofrece servicios inmobiliarios con el nombre comercial <strong>Home del Valle Bienes Raíces</strong> («Home del Valle»), con domicilio en X, es responsable")
        );
        $this->assertSame(
            'es operado por <strong>Home del Valle Bienes Raíces</strong>',
            $m::limpiar("es operado por <strong>{$n}</strong>, quien ofrece servicios inmobiliarios con el nombre comercial <strong>Home del Valle Bienes Raíces</strong>")
        );
        $this->assertSame('<p><strong>Home del Valle Bienes Raíces</strong>, con domicilio', $m::limpiar("<p><strong>{$n}</strong>, con nombre comercial <strong>Home del Valle Bienes Raíces</strong>, con domicilio"));
        $this->assertSame('otro texto', $m::limpiar('otro texto'), 'si no encuentra el texto exacto, no cambia nada');
    }
}
