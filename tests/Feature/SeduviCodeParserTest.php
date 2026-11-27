<?php

namespace Tests\Feature;

use App\Services\ConstructorValuationService;
use Tests\TestCase;

/**
 * Bug real 2026-11-27: "H 4/20" se leía como "lote mínimo 20 m²" con COS 0.60 → CUS 2.40.
 * En la clave SEDUVI el número tras la diagonal es el % de ÁREA LIBRE: COS 0.80 → CUS 3.20.
 */
class SeduviCodeParserTest extends TestCase
{
    private function parse(string $c): ?array
    {
        return (new ConstructorValuationService())->parseSedeviCode($c);
    }

    public function test_numero_tras_la_diagonal_es_area_libre(): void
    {
        $p = $this->parse('H 4/20');
        $this->assertSame(20, $p['area_libre']);
        $this->assertEquals(0.80, $p['cos']);
        $this->assertEquals(3.20, $p['cus']);

        $p = $this->parse('HM 6/30');
        $this->assertEquals(0.70, $p['cos']);
        $this->assertEquals(4.20, $p['cus']);
    }

    public function test_formatos_con_densidad(): void
    {
        $p = $this->parse('H 3/20/MB');
        $this->assertSame(3, $p['pisos']);
        $this->assertEquals(0.80, $p['cos']);
        $this->assertSame('MB', $p['densidad']);
        $this->assertSame(200, $p['m2_por_vivienda']);

        $p = $this->parse('HC6/25/Z');
        $this->assertSame('HC', $p['uso']);
        $this->assertEquals(4.50, $p['cus']);

        $p = $this->parse('H4/Z/20'); // densidad antes del área libre
        $this->assertSame(20, $p['area_libre']);
        $this->assertEquals(3.20, $p['cus']);
    }

    public function test_sin_area_libre_asume_20_y_avisa(): void
    {
        $p = $this->parse('H 4');
        $this->assertTrue($p['area_libre_supuesta']);
        $this->assertEquals(3.20, $p['cus']);
        $this->assertNull($this->parse('xyz'));
    }

    public function test_presets_cumplen_cos_igual_a_uno_menos_area_libre(): void
    {
        foreach (ConstructorValuationService::ZONIFICACIONES as $key => $z) {
            if ($z['area_libre'] === null || $key === 'N10') continue;
            $this->assertEquals(round(1 - $z['area_libre'] / 100, 2), $z['cos'], "COS de {$key}");
            $this->assertEquals(round($z['cos'] * $z['pisos'], 2), $z['cus'], "CUS de {$key}");
        }
    }
}
