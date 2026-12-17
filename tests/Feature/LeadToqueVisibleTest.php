<?php

namespace Tests\Feature;

use App\Support\LeadWhatsAppMessage;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * 2026-12-16: la ficha mostraba el primer mensaje (con «martes 15» ya pasado) aunque el botón mandaba el toque 3; «Le escribí
 * (mi cel)» confundía; el intento no decía qué seguía.
 */
class LeadToqueVisibleTest extends TestCase
{
    public function test_horarios_vencidos(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 12:00', 'America/Mexico_City'));   // miércoles
        $this->assertTrue(LeadWhatsAppMessage::horariosVencidos('¿Te queda el martes 15 a las 5:00 pm o el sábado 19 a las 11:00 am?'));
        $this->assertFalse(LeadWhatsAppMessage::horariosVencidos('¿Te queda el jueves 17 a las 5:00 pm o el sábado 19 a las 11:00 am?'));
        $this->assertFalse(LeadWhatsAppMessage::horariosVencidos('Buenas tardes. ¿Te marco hoy o mañana?'));
        $this->assertFalse(LeadWhatsAppMessage::horariosVencidos('¿Te queda el miércoles 16?'));   // hoy todavía vale
        Carbon::setTestNow();
    }

    public function test_ficha_y_envio(): void
    {
        $v = file_get_contents(resource_path('views/admin/form-submissions/show.blade.php'));
        $this->assertStringContainsString('Lo que manda el botón verde', $v);
        $this->assertStringContainsString('LeadWhatsAppMessage::build($submission', $v);
        $this->assertStringContainsString('Le escribí desde mi celular', $v);
        $this->assertStringNotContainsString('Le escribí (mi cel)', $v);
        $c = file_get_contents(app_path('Http/Controllers/Admin/FormSubmissionController.php'));
        $this->assertStringContainsString('horariosVencidos($message)', $c);   // no manda un día que ya pasó
        $this->assertStringContainsString('sin respuesta · siguiente toque', $c);
        $this->assertStringContainsString('horariosVencidos($mensaje)', file_get_contents(app_path('Http/Controllers/MovilController.php')));
    }
}
