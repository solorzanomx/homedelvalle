<?php

namespace Tests\Unit;

use App\Services\AccesosCercanosService;
use PHPUnit\Framework\TestCase;

/** "Sugerir accesos cercanos" (Perfil técnico): interpreta OpenStreetMap sin red y redondea minutos a bloques de 5. */
class AccesosCercanosTest extends TestCase
{
    public function test_minutos_en_bloques_de_5_para_no_triangular_el_predio(): void
    {
        $this->assertSame('menos de 5 min', AccesosCercanosService::minutos(150));
        $this->assertSame('10 min', AccesosCercanosService::minutos(550));   // 550 × 1.3 / 80 ≈ 8.9 → 10
        $this->assertSame('15 min', AccesosCercanosService::minutos(950));
    }

    public function test_arma_el_texto_con_metro_metrobus_vialidades_y_comercio(): void
    {
        $lat = 19.38; $lng = -99.17;
        $json = ['elements' => [
            ['type' => 'node', 'lat' => 19.384, 'lon' => -99.17, 'tags' => ['name' => 'L3 - Metro Estación Ficticia', 'railway' => 'station', 'subway' => 'yes']],
            ['type' => 'node', 'lat' => 19.3841, 'lon' => -99.17, 'tags' => ['name' => 'Estación Ficticia L3', 'railway' => 'station', 'subway' => 'yes']],
            ['type' => 'relation', 'tags' => ['name' => 'Línea 2 Norte → Sur', 'network' => 'Metrobús', 'route' => 'bus']],
            ['type' => 'node', 'lat' => 19.381, 'lon' => -99.17, 'tags' => ['name' => 'Parada Ejemplo', 'highway' => 'bus_stop']],
            ['type' => 'way', 'geometry' => [['lat' => 19.3802, 'lon' => -99.17]], 'tags' => ['name' => 'Calle Ejemplo', 'ref' => 'EJE 5 SUR', 'highway' => 'primary']],
            ['type' => 'way', 'geometry' => [['lat' => 19.3805, 'lon' => -99.17]], 'tags' => ['name' => 'Avenida Ejemplo', 'highway' => 'secondary']],
            ['type' => 'node', 'lat' => 19.382, 'lon' => -99.17, 'tags' => ['name' => 'Súper Ejemplo Express', 'shop' => 'supermarket']],
            ['type' => 'node', 'lat' => 19.383, 'lon' => -99.17, 'tags' => ['name' => 'Súper Ejemplo Supercenter', 'shop' => 'supermarket']],
        ]];
        $r = (new AccesosCercanosService)->interpretar($json, $lat, $lng);

        $this->assertCount(1, $r['metro'], 'La misma estación con dos nombres cuenta una vez');
        $this->assertSame('Ficticia', $r['metro'][0]['nombre']);
        $this->assertSame(['2'], $r['metrobus_lineas']);
        $this->assertSame(['Eje 5 Sur', 'Av. Ejemplo'], array_column($r['vialidades'], 'nombre'));
        $this->assertSame(['Súper Ejemplo'], array_column($r['comercio'], 'nombre'));
        $this->assertStringContainsString('Metrobús Línea 2, estación Parada Ejemplo', $r['texto']);
        $this->assertStringContainsString('Tiempos aproximados caminando.', $r['texto']);
    }
}
