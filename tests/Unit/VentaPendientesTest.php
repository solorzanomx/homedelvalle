<?php

namespace Tests\Unit;

use App\Models\Operation;
use App\Support\VentaPendientes;
use PHPUnit\Framework\TestCase;

/** Vender Fase 3: los bloques son solo visuales y no deben dejar fuera ni repetir una etapa de venta. */
class VentaPendientesTest extends TestCase
{
    public function test_cada_etapa_de_venta_cae_en_un_solo_bloque(): void
    {
        $enBloques = array_merge(...array_column(VentaPendientes::BLOQUES, 'stages'));
        sort($enBloques);
        $etapas = Operation::VENTA_STAGES;
        sort($etapas);
        $this->assertSame($etapas, $enBloques, 'Si agregas una etapa a VENTA_STAGES, ponla en un bloque de VentaPendientes::BLOQUES');
        foreach (Operation::VENTA_STAGES as $s) {
            $this->assertNotNull(VentaPendientes::bloqueDe($s));
        }
    }

    public function test_tablero_solo_desde_oferta_aceptada(): void
    {
        $op = new Operation(['type' => 'venta', 'stage' => 'candidatos']);
        $this->assertFalse(VentaPendientes::aplicaEnTablero($op));
        $op->stage = 'oferta_aceptada';
        $this->assertTrue(VentaPendientes::aplicaEnTablero($op));
        $op->stage = 'entrega';
        $this->assertTrue(VentaPendientes::aplicaEnTablero($op));
        $this->assertFalse(VentaPendientes::aplicaEnTablero(new Operation(['type' => 'comprador', 'stage' => 'listo'])));
    }

    public function test_cuenta_lo_que_falta(): void
    {
        $g = [['titulo' => 'A', 'items' => [['ok' => true], ['ok' => false]]], ['titulo' => 'B', 'items' => [['ok' => false]]]];
        $this->assertSame(2, VentaPendientes::faltan($g));
        $this->assertSame(3, VentaPendientes::total($g));
    }
}
