<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\AnalisisPredio;
use App\Support\ProtocoloLeads;
use Tests\TestCase;

/** Predio chico → venta como casa (2026-12-17, caso real: Miravalle H 4/20, hasta 5 departamentos). */
class PredioChicoTest extends TestCase
{
    public function test_criterio_y_caso(): void
    {
        $this->assertFalse(AnalisisPredio::paraConstructora(['viviendas_permitidas' => 5]));
        $this->assertFalse(AnalisisPredio::paraConstructora(['terreno_m2' => 180, 'viviendas_permitidas' => 8]));
        $this->assertTrue(AnalisisPredio::paraConstructora(['terreno_m2' => 320, 'viviendas_permitidas' => 12]));
        $this->assertNull(AnalisisPredio::paraConstructora([]));

        $l = new FormSubmission(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/analiza-tu-predio',
            'payload' => ['origen' => 'analiza_predio', 'viviendas_permitidas' => 5]]);
        $this->assertSame('predio_chico', ProtocoloLeads::caso($l));
        $carta = new FormSubmission(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO',
            'payload' => ['origen' => 'Carta de prospección (predio #1)', 'viviendas_permitidas' => 5]]);
        $this->assertSame('predio_carta', ProtocoloLeads::caso($carta));   // las cartas siguen con su procedimiento de «usted»
        $c = ProtocoloLeads::CASOS['predio_chico'];
        $this->assertStringContainsString('PRELIMINAR', $c['objetivo']);
        $this->assertStringContainsString('vecino', implode(' ', $c['despues']));
    }
}
