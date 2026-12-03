<?php

namespace Tests\Unit;

use App\Support\PromocionInmueble;
use Tests\TestCase;

/** Visitas: opinión automática, avisos al dueño y embudo de promoción (2026-12-03). */
class VisitasOpinionTest extends TestCase
{
    public function test_reglas(): void
    {
        $sched = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString("Schedule::command('visits:pedir-opinion')", $sched);
        $cmd = file_get_contents(app_path('Console/Commands/PedirOpinionVisitas.php'));
        // Una sola vez por visita; sin correo → tarea con WhatsApp (nunca WhatsApp automático)
        $this->assertStringContainsString("whereNull('feedback_requested_at')", $cmd);
        $this->assertStringContainsString('Task::create', $cmd);
        // Avisos al dueño prendidos por default y sin datos del visitante
        $this->assertStringContainsString("'notify_visit_scheduled'  => true", file_get_contents(app_path('Models/PortalNotificationPreference.php')));
        $avisos = file_get_contents(app_path('Support/AvisosDueno.php'));
        $this->assertStringNotContainsString('contactName', $avisos);
        $this->assertStringNotContainsString('contactPhone', $avisos);
        // El resumen semanal ya no exige visitas en la semana
        $this->assertStringNotContainsString('visits->isEmpty()', file_get_contents(app_path('Jobs/SendWeeklyPropertySummary.php')));
    }

    public function test_frase_para_conversacion_de_precio(): void
    {
        $v = fn ($precio) => new \App\Models\Interaction(['feedback_submitted_at' => now(), 'price_perception' => $precio, 'visitor_reaction' => 'liked']);
        $op = PromocionInmueble::opiniones(collect([$v('high'), $v('high'), $v('fair')]));
        $this->assertSame('2 de 3 personas que lo visitaron sienten el precio alto.', $op['frase']);
        $this->assertNull(PromocionInmueble::opiniones(collect([$v('high'), $v('high')]))['frase']);   // con menos de 3 no se concluye
    }
}
