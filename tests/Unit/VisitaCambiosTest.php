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
        $this->assertStringContainsString('/visit/tk/calendario.ics', $v->whatsappAvisoMessage());
        $this->assertStringNotContainsString('/confirm', $v->whatsappAvisoMessage());   // al agendar NO pide confirmar
        $this->assertStringContainsString('/visit/tk/confirm', $v->whatsappReminderMessage());
        $this->assertStringContainsString('/visit/tk/reschedule', $v->whatsappReminderMessage());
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
}
