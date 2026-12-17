<?php

namespace Tests\Feature;

use App\Support\LigasCortas;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Ligas cortas propias (2026-12-17, docs/funcionalidades/ligas-cortas.md). */
class LigasCortasTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertTrue(Route::has('liga-corta'));
        $this->assertSame('https://google.com/x', LigasCortas::para('https://google.com/x'));   // solo las nuestras
        // Sin tabla (bases mínimas): se queda la larga, nunca truena
        $larga = rtrim((string) config('app.url'), '/') . '/guias/x?l=1&signature=abc';
        $this->assertSame($larga, LigasCortas::para($larga));
        // Las ligas personales que van por WhatsApp salen cortas (y nunca por un acortador externo)
        foreach (['GuiasLeads', 'GuiaIntestado', 'DesgloseSucesion', 'MaterialApoyo', 'EntregaOpinionValor'] as $c) {
            $this->assertStringContainsString('LigasCortas::para(', file_get_contents(app_path("Support/{$c}.php")), $c);
        }
        $this->assertStringNotContainsString('Http::', file_get_contents(app_path('Support/LigasCortas.php')));   // sin llamadas a un acortador externo
    }
}
