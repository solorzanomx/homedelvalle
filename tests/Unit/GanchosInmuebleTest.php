<?php

namespace Tests\Unit;

use App\Models\Property;
use Tests\TestCase;

/** Ganchos del inmueble para concretar la cita (2026-12-04, docs/funcionalidades/ganchos-inmueble.md). */
class GanchosInmuebleTest extends TestCase
{
    public function test_vigentes_sin_vencidos_ni_vacios(): void
    {
        $p = new Property(['ganchos' => [
            ['texto' => 'Aplica Jornada Notarial', 'tipo' => 'ahorro', 'hasta' => now()->addDays(5)->toDateString()],
            ['texto' => '', 'tipo' => 'unico', 'hasta' => null],
            ['texto' => 'Promo vencida', 'tipo' => 'urgencia', 'hasta' => now()->subDay()->toDateString()],
            ['texto' => 'Vence hoy cuenta', 'tipo' => 'urgencia', 'hasta' => now()->toDateString()],
        ]]);
        $this->assertSame(['Aplica Jornada Notarial', 'Vence hoy cuenta'], array_column($p->ganchosVigentes(), 'texto'));
    }

    public function test_la_ia_no_afirma_debajo_de_mercado_sin_dato_y_propone_horarios(): void
    {
        $c = file_get_contents(app_path('Services/AILeadClassifierService.php'));
        $this->assertStringContainsString("NO afirmes que está debajo del mercado", $c);
        $this->assertStringContainsString("'Abajo del mercado'", $c);
        $this->assertStringContainsString('HorariosVisita::frase', $c);
        $this->assertStringContainsString('HorariosVisita::frase', file_get_contents(app_path('Support/LeadWhatsAppMessage.php')));
    }

    public function test_horarios_en_el_futuro_y_en_orden(): void
    {
        $h = \App\Support\HorariosVisita::sugeridos(null, null);
        $this->assertCount(2, $h);
        $this->assertTrue($h[0]->isFuture() && $h[0]->lt($h[1]));
        $this->assertStringStartsWith('el ', \App\Support\HorariosVisita::texto($h[0]));
    }
}
