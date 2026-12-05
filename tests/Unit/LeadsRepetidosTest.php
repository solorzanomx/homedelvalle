<?php

namespace Tests\Unit;

use App\Support\LeadDuplicado;
use Tests\TestCase;

/** Leads repetidos (2026-12-04, docs/funcionalidades/leads-repetidos.md). */
class LeadsRepetidosTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertSame(90, LeadDuplicado::DIAS);
        $this->assertArrayHasKey('repetido', \App\Support\LeadSeguimiento::MOTIVOS_PERDIDO);
        // Entrada única: formularios (evento created) y portales (sin eventos) pasan por LeadEntrante
        $this->assertStringContainsString('LeadEntrante::llego', file_get_contents(app_path('Providers/AppServiceProvider.php')));
        foreach (['Console/Commands/SyncEasyBrokerLeads.php', 'Services/Inmuebles24LeadImporter.php'] as $f) {
            $this->assertStringContainsString('LeadEntrante::llego($lead)', file_get_contents(app_path($f)));
        }
        // Los avisos internos de "lead nuevo" saltan a los repetidos
        foreach (['Listeners/NotifyAdminsNewLead.php', 'Listeners/SendLeadInternoMail.php', 'Listeners/SendAcuseMail.php'] as $f) {
            $this->assertStringContainsString('LeadDuplicado::esRepetido', file_get_contents(app_path($f)));
        }
        // Perdidos no incluye repetidos; nunca se borra
        $this->assertStringContainsString("'perdidos' => \$q->where('status', 'lost')->whereNull('duplicate_of_id')", file_get_contents(app_path('Support/LeadResumen.php')));
        $this->assertStringNotContainsString('->delete()', file_get_contents(app_path('Support/LeadDuplicado.php')));
        // Sin sesión (comando o formulario público) la nota usa al responsable o a un admin, y la unión es todo o nada
        $c = file_get_contents(app_path('Support/LeadDuplicado.php'));
        $this->assertStringContainsString("User::whereIn('role', ['admin', 'super_admin'])", $c);
        $this->assertStringContainsString('DB::transaction', $c);
    }
}
