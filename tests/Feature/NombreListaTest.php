<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\LeadResumen;
use Tests\TestCase;

/** 2026-12-17: dos «Lead del blog» parecían la misma persona (eran de Guadalajara y de la CDMX). */
class NombreListaTest extends TestCase
{
    public function test_sin_nombre_se_distingue(): void
    {
        $this->assertSame('Sin nombre · 33…0951 · Jalisco', LeadResumen::nombreLista(new FormSubmission(['full_name' => 'Lead del blog', 'phone' => '3330170951'])));
        $this->assertSame('Sin nombre · 55…1937 · CDMX', LeadResumen::nombreLista(new FormSubmission(['full_name' => 'Lead del blog', 'phone' => '5510951937'])));
        $this->assertSame('Ana López', LeadResumen::nombreLista(new FormSubmission(['full_name' => 'ana lópez', 'phone' => '5512345678'])));
        $this->assertStringContainsString('nombreLista($sub)', file_get_contents(resource_path('views/livewire/admin/form-submissions-table.blade.php')));
    }
}
