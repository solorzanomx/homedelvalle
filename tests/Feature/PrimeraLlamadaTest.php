<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/** La primera llamada: misma estructura en Ayuda y en el Manual del Broker; sin cifras ni «avalúo» como palabra nuestra. */
class PrimeraLlamadaTest extends TestCase
{
    public function test_articulo_y_manual_existen_y_cuadran(): void
    {
        $base = dirname(__DIR__, 2);
        $art = file_get_contents($base . '/database/seeders/help-articles/primera-llamada.md');
        $man = file_get_contents($base . '/resources/views/pdf/manual-broker.blade.php');

        foreach (['Saludo y por qué llamas', 'Quiénes somos', 'Escuchar y preguntar', 'Lo que vemos', 'Cierre con un siguiente paso', 'cuenta catastral'] as $t) {
            $this->assertStringContainsString($t, $art);
        }
        $this->assertStringContainsString('La primera llamada', $man);
        $this->assertStringContainsString('<li>La primera llamada</li>', $man);
        $this->assertDoesNotMatchRegularExpression('/\$\s?\d/', $art, 'Nunca cifras de dinero en el guion');
        $this->assertFileExists($base . '/database/migrations/2026_12_21_240000_seed_help_primera_llamada.php');
    }
}
