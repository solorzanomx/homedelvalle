<?php

namespace Tests\Unit;

use Tests\TestCase;

/** "Mis seguimientos" en el celular (2026-12-03, docs/funcionalidades/seguimiento-movil.md). */
class SeguimientoMovilTest extends TestCase
{
    public function test_reglas_de_facilidad(): void
    {
        $layout = file_get_contents(resource_path('views/movil/_layout.blade.php'));
        // Letra grande y "Me equivoqué" siempre que haya algo que deshacer
        $this->assertStringContainsString('font-size: 16px', $layout);   // letra normal: el celular la agranda si el usuario lo pide
        foreach (['movil.hoy', 'movil.leads', 'movil.clientes', 'movil.inmuebles', 'movil.lead.nuevo'] as $r) {
            $this->assertStringContainsString("route('{$r}')", $layout);
        }
        $this->assertStringContainsString('Me equivoqué', $layout);
        $ctl = file_get_contents(app_path('Http/Controllers/MovilController.php'));
        // Reutiliza la cadencia y los mensajes del CRM (una sola regla)
        $this->assertStringContainsString('LeadSeguimiento::registrar', $ctl);
        $this->assertStringContainsString('LeadWhatsAppMessage::build', $ctl);
        $this->assertStringContainsString('VisitSchedulingService', $ctl);
        // Nunca fecha pasada al agendar
        $this->assertStringContainsString("'dia' => 'nullable|date|after_or_equal:today'", $ctl);
        $this->assertStringContainsString("'otro_dia' => 'nullable|date|after_or_equal:today'", $ctl);   // también el calendario
        $this->assertStringContainsString('$cuando->isPast()', $ctl);
        // Sin nombres reales en el código (repo público): la lista es la del usuario conectado
        $this->assertStringNotContainsString('Monsiv', file_get_contents(app_path('Support/SeguimientoMovil.php')) . $ctl);
    }
}
