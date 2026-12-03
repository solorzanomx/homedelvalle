<?php

namespace Tests\Unit;

use App\Models\MarketColonia;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\MercadoEstadistica;
use Tests\TestCase;

/** Observatorio: anuncios descartados con motivo, colonia fuera de zona, ligas reales, qué se publica (2026-12-02). */
class ObservatorioFuentesTest extends TestCase
{
    private function zona(): MarketZone
    {
        $z = (new MarketZone())->forceFill(['id' => 1, 'name' => 'Zona de prueba']);
        $z->setRelation('colonias', collect([
            (new MarketColonia())->forceFill(['id' => 10, 'name' => 'Del Valle Centro']),
            (new MarketColonia())->forceFill(['id' => 11, 'name' => 'Acacias']),
        ]));

        return $z;
    }

    public function test_evaluar_descarta_con_motivo_y_colonia_fuera_de_zona_no_tumba_nada(): void
    {
        $raw = json_encode([
            ['precio' => 6000000, 'm2' => 100, 'colonia' => 'Acacias', 'url' => 'https://propiedades.com/a1'],
            ['precio' => 6000000, 'm2' => 100, 'colonia' => 'Polanco', 'url' => 'https://propiedades.com/a2'],     // otra zona
            ['precio' => 6000000, 'm2' => 0, 'colonia' => 'Acacias'],                                              // sin m²
            ['precio' => 600, 'm2' => 100, 'colonia' => 'Acacias'],                                                // absurdo
            ['precio' => 7000000, 'm2' => 110, 'colonia' => 'Del Valle', 'url' => 'https://propiedades.com/a3'],  // genérica = de la zona
        ]);
        [$ok, $d] = MercadoEstadistica::evaluar($this->zona(), 'sale', $raw);
        $this->assertCount(2, $ok);
        $this->assertSame(1, $d['colonia_fuera_de_zona']);
        $this->assertSame(1, $d['sin_precio_o_m2']);
        $this->assertSame(1, $d['precio_absurdo']);

        // Con ligas reales: solo vale lo que vino de la búsqueda
        [$ok2, $d2] = MercadoEstadistica::evaluar($this->zona(), 'sale', $raw, ['https://propiedades.com/a1?utm=x']);
        $this->assertCount(1, $ok2);
        $this->assertSame(1, $d2['liga_no_verificada']);
    }

    public function test_no_se_publica_con_pocos_anuncios_o_rango_disparatado(): void
    {
        $s = fn (array $a) => (new MarketZoneSnapshot())->forceFill($a + ['source' => 'portales', 'price_m2_low' => 40000, 'price_m2_high' => 50000, 'sample_size' => 8, 'publicado_at' => now()]);
        $this->assertTrue($s([])->esPublicable());
        $this->assertFalse($s(['publicado_at' => null])->esPublicable());                                // v3: retenido para revisión
        $this->assertFalse($s(['sample_size' => 4])->esPublicable());                                   // Portales dic-2026
        $this->assertFalse($s(['price_m2_low' => 17298, 'price_m2_high' => 38324])->esPublicable());     // rango 2.2×
        $this->assertTrue($s(['source' => 'ia', 'sample_size' => 2])->esPublicable());                   // dato anterior: igual que antes
    }

    public function test_el_sitio_publica_un_solo_numero_y_nada_falso(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/MarketController.php'));
        $this->assertStringContainsString('oficialesDeZona', $c);           // un solo dato oficial por casilla
        $this->assertStringNotContainsString('filterConfidence(', $c);      // escondía datos ("Sin datos")
        $tabla = file_get_contents(resource_path('views/public/mercado/_price-table.blade.php'));
        $this->assertStringNotContainsString('0.90', $tabla);               // nada de rangos inventados (±10%)
        foreach (['zone', 'colonia', 'index'] as $v) {
            // Solo texto visible: se quitan nombres de variables ($saleMeta['total_listings'], snap_listings)
            $html = preg_replace('/[\w\'\[\]>-]*listings[\w\'\]]*/', '', file_get_contents(resource_path("views/public/mercado/{$v}.blade.php")));
            foreach ([' listings', 'Inmuebles24', '1° de cada mes', '10–25', 'transacciones recientes', 'Promedio móvil'] as $falso) {
                $this->assertStringNotContainsString($falso, $html, "{$v}: {$falso}");
            }
        }
    }

    public function test_reglas_que_no_se_deben_romper(): void
    {
        $this->assertStringContainsString('DIAS_ENTRE_BUSQUEDAS', file_get_contents(app_path('Console/Commands/RefrescarObservatorio.php')));
        $m = file_get_contents(app_path('Models/MarketZoneSnapshot.php'));
        $this->assertSame(3, substr_count($m, '->publicable()'));   // latestForZone, summaryForZone, chartDataForZone
    }
}
