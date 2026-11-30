<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Una renta ya vigente (Activo) no muestra "Dinero de la entrega" sino el vencimiento del contrato. */
class RentaVigenteFranjaTest extends TestCase
{
    public function test_franja_cambia_a_vencimiento_fuera_de_antes_de_entregar(): void
    {
        $v = file_get_contents(__DIR__ . '/../../resources/views/rentals/show.blade.php');
        $this->assertStringContainsString('$rrVigente = ! in_array($rental->stage, \App\Support\RentaResumen::ANTES_DE_ENTREGAR, true)', $v);
        $this->assertStringContainsString('Contrato vence', $v);
        $this->assertLessThan(strpos($v, 'Dinero de la entrega'), strpos($v, '@if($rrVigente)'));
    }
}
