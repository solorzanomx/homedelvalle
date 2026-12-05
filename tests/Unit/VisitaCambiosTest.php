<?php

namespace Tests\Unit;

use App\Models\Interaction;
use App\Support\VisitaCambios;
use Tests\TestCase;

/** Cambiar fecha / cancelar / borrar visitas y confirmación = recordatorio del día (2026-12-04, docs/funcionalidades/agendar-visitas.md). */
class VisitaCambiosTest extends TestCase
{
    public function test_nunca_en_el_pasado_y_no_si_ya_se_hizo(): void
    {
        $v = new Interaction(['type' => 'visit', 'scheduled_at' => now()->addDay()]);
        $this->assertNotNull(VisitaCambios::reprogramar($v, now()->subHour(), null));
        $hecha = new Interaction(['type' => 'visit', 'scheduled_at' => now()->subDay(), 'completed_at' => now()]);
        $this->assertNotNull(VisitaCambios::reprogramar($hecha, now()->addDay(), null));
    }

    public function test_borrar_solo_si_no_le_llego_nada(): void
    {
        $this->assertTrue(VisitaCambios::borrable(new Interaction(['type' => 'visit', 'scheduled_at' => now()->addDay()])));
        $this->assertFalse(VisitaCambios::borrable(new Interaction(['type' => 'visit', 'scheduled_at' => now()->addDay(),
            'envios' => [['tipo' => 'aviso', 'via' => 'whatsapp', 'at' => now()->toIso8601String()]]])));
        // Un cambio de fecha hecho por nosotros no cuenta como "le llegó"
        $this->assertTrue(VisitaCambios::borrable(new Interaction(['type' => 'visit', 'scheduled_at' => now()->addDay(),
            'envios' => [['tipo' => 'cambio_fecha', 'via' => 'app', 'at' => now()->toIso8601String()]]])));
    }

    public function test_aviso_lleva_calendario_y_recordatorio_pide_confirmar(): void
    {
        $v = new Interaction(['type' => 'visit', 'scheduled_at' => now()->addDays(2)->setTime(16, 0), 'visit_token' => 'tk']);
        foreach (['client', 'formSubmission', 'property', 'user'] as $r) {
            $v->setRelation($r, null);
        }
        // Las ligas abren la página "Tu visita" (dirección, mapa, botón para confirmar), nunca un evento de calendario
        $this->assertStringContainsString('/visit/tk ', $v->whatsappAvisoMessage() . ' ');
        $this->assertStringNotContainsString('calendario.ics', $v->whatsappAvisoMessage());
        $this->assertStringContainsString('/visit/tk', $v->whatsappReminderMessage());
        $this->assertStringNotContainsString('/confirm', $v->whatsappReminderMessage());
        $ics = VisitaCambios::ics($v);
        $this->assertStringContainsString('BEGIN:VEVENT', $ics);
        $this->assertStringContainsString('TRIGGER:-PT2H', $ics);
    }

    public function test_todo_cambio_de_fecha_pasa_por_la_regla(): void
    {
        foreach (['Http/Controllers/MovilController.php', 'Http/Controllers/Admin/VisitaAdminController.php'] as $f) {
            $this->assertStringContainsString('VisitaCambios::reprogramar', file_get_contents(app_path($f)));
        }
        $this->assertStringContainsString("'fecha' => 'required|date|after_or_equal:today'", file_get_contents(app_path('Http/Controllers/Admin/VisitaAdminController.php')));
    }

    public function test_abrir_la_liga_no_confirma(): void
    {
        // WhatsApp y los filtros de correo abren las ligas solos: GET solo muestra la página; confirma el botón (POST)
        $get = \Illuminate\Support\Facades\Route::getRoutes()->match(\Illuminate\Http\Request::create('/visit/abc/confirm', 'GET'));
        $this->assertSame('pagina', $get->getActionMethod());
        $post = \Illuminate\Support\Facades\Route::getRoutes()->match(\Illuminate\Http\Request::create('/visit/abc/confirm', 'POST'));
        $this->assertSame('confirm', $post->getActionMethod());
    }

    public function test_el_cliente_ve_al_responsable_no_a_quien_agendo(): void
    {
        // Alguien del equipo prepara la visita o el mensaje; todo sale a nombre de quien lleva al cliente
        $c = file_get_contents(app_path('Models/Interaction.php'));
        $this->assertStringContainsString('public function asesor(): ?User', $c);
        $this->assertStringContainsString('$this->formSubmission?->assigned_to ?: $this->client?->assigned_user_id', $c);
        $this->assertStringContainsString('$v->asesor()', file_get_contents(resource_path('views/visit-response/visita.blade.php')));
        $this->assertStringContainsString('LeadResumen::responsable($lead)', file_get_contents(app_path('Support/LeadWhatsAppMessage.php')));
        $this->assertStringContainsString('LeadResumen::responsable($lead)', file_get_contents(app_path('Http/Controllers/MovilController.php')));
    }
}
