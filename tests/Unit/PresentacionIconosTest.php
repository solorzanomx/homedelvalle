<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Las plantillas de la Presentación no llevan emojis: en el servidor salen como «NO GLYPH» (2026-12-20). */
class PresentacionIconosTest extends TestCase
{
    public function test_sin_emojis_en_las_plantillas_de_la_presentacion(): void
    {
        $raiz = dirname(__DIR__, 2);
        foreach (glob($raiz . '/resources/views/pdf/presentations/*.blade.php') as $f) {
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', file_get_contents($f), basename($f) . ' tiene un emoji: usa pdf._icono');
        }
        $this->assertStringContainsString('master broker', file_get_contents($raiz . '/resources/views/pdf/presentations/_layout.blade.php'));
    }
}
