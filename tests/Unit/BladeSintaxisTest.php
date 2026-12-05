<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Cada vista compila a PHP VÁLIDO (2026-12-04). `php artisan view:cache` compila pero no revisa la sintaxis del
 * resultado: mezclar `@php(...)` en línea antes de un bloque `@php … @endphp` dejó la ficha de propiedad en 500.
 */
class BladeSintaxisTest extends TestCase
{
    public function test_todas_las_vistas_compilan_a_php_valido(): void
    {
        $malas = [];
        foreach ((new Finder)->files()->in(resource_path('views'))->name('*.blade.php') as $f) {
            try {
                token_get_all(Blade::compileString($f->getContents()), TOKEN_PARSE);
            } catch (\ParseError $e) {
                $malas[] = $f->getRelativePathname() . ': ' . $e->getMessage();
            }
        }
        $this->assertSame([], $malas);
    }
}
