<?php

namespace Tests\Unit;

use App\Models\PropertyValuation;
use App\Services\Market\PrecioMercado;
use App\Services\Valuation\ValuationEngine;
use Illuminate\Support\Collection;
use Tests\TestCase;

/** Valuación profesional Fase 1: homologación por comparable (método SHF) y factores del inmueble (2026-12-02). Datos ficticios. */
class ValuacionProfesionalTest extends TestCase
{
    private function comp(array $a): object
    {
        return (object) ($a + ['id' => 1, 'source' => 'portal', 'sale_price' => null, 'list_price' => 5000000, 'colonia_raw' => 'Colonia Ficticia',
            'market_colonia_id' => 1, 'age_category' => null, 'bedrooms' => 2, 'bathrooms' => 2, 'parking' => 1, 'source_url' => null, 'portal' => 'x', 'distancia' => 0.1]);
    }

    public function test_homologacion_por_comparable(): void
    {
        $cal = ['curva' => [], 'b' => -0.1, 'b_medido' => false, 'colonias' => [1 => 1.0, 2 => 1.1], 'n' => 0];
        $items = new Collection([
            $this->comp(['id' => 1, 'm2_construction' => 80, 'price_m2' => 50000, 'age_years' => 30, 'parking' => 1]),
            $this->comp(['id' => 2, 'm2_construction' => 80, 'price_m2' => 55000, 'age_years' => 30, 'parking' => 1, 'market_colonia_id' => 2]),
        ]);
        $h = PrecioMercado::homologar(['m2' => 80, 'edad' => 30, 'banos' => 2, 'estac' => 1, 'colonia_id' => 1], $items, $cal);
        // Igual que el inmueble: solo negociación (6%)
        $this->assertEqualsWithDelta(0.94, $h['filas'][0]['fre'], 0.001);
        // De una colonia 10% más cara: se baja a la del inmueble
        $this->assertEqualsWithDelta(0.94 / 1.1, $h['filas'][1]['fre'], 0.001);
        $this->assertSame(['min', 'max', 'promedio'], array_keys($h['directos']));   // SHF: mínimo, máximo y promedio
    }

    public function test_ross_y_curva_medida(): void
    {
        // Ross (vida útil 70) sobre la parte de construcción: lo viejo vale menos, sin llegar a cero (el terreno queda)
        $this->assertGreaterThan(PrecioMercado::valorPorEdad(40, []), PrecioMercado::valorPorEdad(10, []));
        $this->assertGreaterThan(0.2, PrecioMercado::valorPorEdad(70, []));
        // Curva medida: interpola entre tramos
        $curva = [[3, 77000, 50], [15, 52000, 30], [38, 43000, 30]];
        $this->assertEqualsWithDelta(47500, PrecioMercado::valorPorEdad(26.5, $curva), 1);
        $this->assertSame(6, PrecioMercado::MIN_COMPARABLES);
    }

    public function test_superficie_ponderada_y_factores_del_inmueble(): void
    {
        $v = new PropertyValuation(['input_m2_const' => 110, 'input_m2_exterior' => 40]);
        $this->assertSame(130.0, ValuationEngine::superficiePonderada($v));

        $src = file_get_contents(app_path('Services/Valuation/ValuationEngine.php'));
        $this->assertStringContainsString("'pending_deed' => [-0.20", $src);         // sin escritura: solo contado
        $this->assertStringContainsString("'succession'   => [0.00", $src);          // sucesión: tiempo, no valor
        $this->assertStringContainsString("'mortgage'     => [0.00", $src);          // la hipoteca se liquida con la venta
        $this->assertStringContainsString('factorLuzVista', $src);                   // exterior + vista + orientación en uno
        $this->assertStringNotContainsString('function factorViews', $src);
        $this->assertStringContainsString("\$v->input_condition === 'excellent'", $src);   // remodelación no se suma a "excelente"
        $this->assertStringContainsString('$anio >= 1987', $src);                    // sismo "desconocido" solo en edificios viejos
        $this->assertStringContainsString('AMENIDADES_NORMALES', $src);              // lo normal en su antigüedad no suma
    }
}
