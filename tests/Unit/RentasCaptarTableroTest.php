<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Rentar → 1 Captar (Livewire RentasKanbanFase1): solo captaciones de RENTA activas (2026-11-29).
 * Antes filtraba intent = 'renta' o NULL (salían las de venta) y status != cancelled (las que ya firmaron el
 * Acuerdo de representación se quedaban en la última columna).
 */
class RentasCaptarTableroTest extends TestCase
{
    public function test_filtra_por_target_type_renta_y_activas(): void
    {
        $src = file_get_contents(__DIR__ . '/../../app/Livewire/Admin/RentasKanbanFase1.php');
        $this->assertStringContainsString("->where('target_type', 'renta')", $src);
        $this->assertStringContainsString("->where('status', 'active')", $src);
        $this->assertStringNotContainsString("orWhereNull('intent')", $src);
        $this->assertStringNotContainsString("'status', '!=', 'cancelled'", $src);
    }
}
