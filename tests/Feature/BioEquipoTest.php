<?php

namespace Tests\Feature;

use Tests\TestCase;

/** La biografía del equipo admite 600 caracteres (2026-12-23: la de Simone se cortaba a 200 en Nosotros). */
class BioEquipoTest extends TestCase
{
    public function test_formularios_y_validacion_admiten_600(): void
    {
        foreach (['Http/Controllers/ProfileController.php', 'Http/Controllers/Admin/UserAdminController.php'] as $f) {
            $this->assertStringContainsString("'bio' => 'nullable|string|max:600'", file_get_contents(app_path($f)), $f);
        }
        foreach (['profile/index', 'admin/users/edit'] as $v) {
            $this->assertStringNotContainsString('name="bio" class="form-textarea" rows="2" maxlength="200"', file_get_contents(resource_path("views/{$v}.blade.php")), $v);
            $this->assertStringContainsString('maxlength="600"', file_get_contents(resource_path("views/{$v}.blade.php")), $v);
        }
    }
}
