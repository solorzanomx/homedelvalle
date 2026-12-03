<?php

namespace Tests\Unit;

use Tests\TestCase;

/** Inmuebles24: subida masiva + skill (2026-12-03, docs/funcionalidades/inmuebles24-reportes.md). */
class Inmuebles24ReportesTest extends TestCase
{
    public function test_el_skill_y_la_pantalla_hablan_lo_mismo(): void
    {
        $vista = file_get_contents(resource_path('views/properties/inmuebles24.blade.php'));
        $skill = file_get_contents(base_path('docs/skills/actualizar-inmuebles24/SKILL.md'));
        foreach (['i24-anuncios', 'data-i24-anuncio', 'data-posting-id', 'data-pendiente', 'i24-files', 'i24-resultados', 'data-i24-resultado'] as $sel) {
            $this->assertStringContainsString($sel, $vista, "La vista perdió {$sel}");
            $this->assertStringContainsString($sel, $skill, "El skill ya no usa {$sel}");
        }
        // Reglas de seguridad del skill
        $this->assertStringContainsString('Nunca escribas contraseñas', $skill);
        $this->assertStringContainsString('captcha', $skill);
        // "OK" solo si entraron semanas
        $this->assertStringContainsString("'ok' => \$n > 0", file_get_contents(app_path('Http/Controllers/Admin/Inmuebles24Controller.php')));
    }
}
