<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use Tests\TestCase;

/** 2026-12-17: dos consultas del mismo teléfono no se unían (formato distinto); los repetidos salían en «Todos». */
class LeadsRepetidosTelefonoTest extends TestCase
{
    public function test_telefono_normalizado_y_lista(): void
    {
        $this->assertStringContainsString('LeadResumen::orMismoTelefono($q, $tel)', file_get_contents(app_path('Support/LeadDuplicado.php')));
        $this->assertStringContainsString('self::orMismoTelefono($q2, $tel)', file_get_contents(app_path('Support/LeadResumen.php')));
        // La consulta quita espacios, guiones, paréntesis y puntos (MySQL y SQLite)
        $sql = \App\Support\LeadResumen::orMismoTelefono(FormSubmission::query(), '5598760951')->toSql();
        $this->assertStringContainsString("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') LIKE ?", $sql);
        $this->assertStringContainsString("whereNull('duplicate_of_id'))", file_get_contents(app_path('Livewire/Admin/FormSubmissionsTable.php')));
        $this->assertStringContainsString('Sus consultas', file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
    }
}
