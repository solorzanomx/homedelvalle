<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Límite de visitas a precios por colonia y calculadora (2026-12-31): personas con límite, buscadores sin límite. */
class PreciosLimiteTest extends TestCase
{
    private function limite(string $ua)
    {
        $r = Request::create('/precios/del-valle/del-valle-centro', 'GET', [], [], [], ['HTTP_USER_AGENT' => $ua, 'REMOTE_ADDR' => '203.0.113.7']);

        return (RateLimiter::limiter('precios-publicos'))($r);
    }

    public function test_personas_con_limite_y_buscadores_sin_limite(): void
    {
        $persona = $this->limite('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124.0 Safari/537.36');
        $this->assertIsArray($persona);
        $this->assertSame(30, $persona[0]->maxAttempts);

        foreach (['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Mozilla/5.0 (compatible; bingbot/2.0)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2)', 'facebookexternalhit/1.1', 'WhatsApp/2.23'] as $bot) {
            $l = $this->limite($bot);
            $this->assertFalse(is_array($l), "{$bot} no debe tener límite");
        }
    }

    public function test_las_rutas_de_precios_y_la_calculadora_llevan_el_limite(): void
    {
        foreach (['precios.colonia', 'precios.zone', 'precios.index', 'landing.calculadora-valor'] as $name) {
            $this->assertContains('throttle:precios-publicos', app('router')->getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
    }
}
