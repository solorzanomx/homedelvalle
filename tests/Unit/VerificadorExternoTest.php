<?php

namespace Tests\Unit;

use App\Services\Market\VerificadorExterno;
use Tests\TestCase;

/** Verificador externo (2026-12-03, docs/funcionalidades/observatorio-verificador-externo.md). */
class VerificadorExternoTest extends TestCase
{
    public function test_reglas(): void
    {
        $svc = file_get_contents(app_path('Services/Market/VerificadorExterno.php'));
        // La verificación no escribe comparables; las fichas sí, y solo con antigüedad
        $this->assertStringContainsString("if (\$edad === null || empty(\$a['id']))", $svc);
        $this->assertStringContainsString("'otra_colonia'", $svc);
        $vista = file_get_contents(resource_path('views/admin/market/verificador.blade.php'));
        $skill = file_get_contents(base_path('docs/skills/revisar-precios-inmuebles24/SKILL.md'));
        foreach (['ver-objetivos', 'data-ver-zona', 'data-ver-casilla', 'data-ver-flaca', 'ver-payload', 'ver-enviar', 'ver-resultados'] as $sel) {
            $this->assertStringContainsString($sel, $vista);
            $this->assertStringContainsString($sel, $skill);
        }
        $this->assertStringContainsString('captcha', strtolower($skill));
        $this->assertSame('del valle centro', VerificadorExterno::norm('Del Valle Centro'));
        $this->assertSame('tlacoquemecatl del valle', VerificadorExterno::norm('Tlacoquemécatl del Valle'));
    }
}
