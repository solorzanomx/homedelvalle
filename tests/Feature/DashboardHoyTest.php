<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Dashboard "qué hago hoy" (2026-11-29). docs/funcionalidades/dashboard-hoy.md
 * Protege lo que estaba mal: contaba CLIENTES como leads (los leads son FormSubmission hasta
 * calificarlos), "+ Nuevo Lead" abría el alta de cliente, la etiqueta style anidada y el 52 duplicado.
 */
class DashboardHoyTest extends TestCase
{
    public function test_dashboard_usa_leads_reales_y_no_anida_style(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/Admin/DashboardController.php'));
        $this->assertStringContainsString("aplicarBandeja(FormSubmission::query(), 'por_contactar')", $c);
        $this->assertStringContainsString('LeadResumen::seguimientos(', $c);   // misma regla que la app y Tareas (2026-12-20)
        $this->assertStringNotContainsString('whereDoesntHave(\'interactions\')', $c);   // el viejo "clientes sin contactar"

        $v = file_get_contents(resource_path('views/admin/dashboard.blade.php'));
        $ini = strpos($v, "@section('styles')");
        $this->assertStringNotContainsString('<style', substr($v, $ini, strpos($v, '@endsection', $ini) - $ini));
        $this->assertStringContainsString("route('admin.form-submissions.create')", $v);   // + Nuevo lead = alta de lead
        $this->assertStringNotContainsString('wa.me/52{{', $v);                            // no duplicar el 52
        $this->assertDoesNotMatchRegularExpression('/\w@(if|foreach|endif)\b/', $v);
    }
}
