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

    public function test_documento_del_cliente_fase2(): void
    {
        $v = new PropertyValuation(['input_m2_const' => 100, 'total_value_low' => 4600000, 'total_value_mid' => 5000000, 'total_value_high' => 5400000,
            'suggested_list_price' => 5320000, 'base_meta' => ['metodo' => 'comparables', 'homologacion' => [
                ['dentro' => true, 'peso' => 0.9, 'pm2' => 52000], ['dentro' => false, 'peso' => 0.95, 'pm2' => 90000]]]]);
        $d = \App\Support\OpinionValorReporte::datos($v);
        $this->assertCount(3, $d['precios']);
        $this->assertSame(5320000, $d['precios'][1]['publicar']);            // = precio sugerido (portada, IA y estrategia dicen lo mismo)
        $this->assertSame(5000000, $d['precios'][1]['cierre']);
        $this->assertCount(1, $d['comparables']);                            // solo los que entraron al cálculo
        $this->assertSame(250000, $d['neto']['comision']);                   // 5% (el IVA solo cuando se requiere factura)
        $this->assertSame(4750000, $d['neto']['antes_isr']);

        $pdf = file_get_contents(resource_path('views/admin/valuations/pdf.blade.php'));
        $this->assertStringContainsString("\$rep['comparables']", $pdf);      // «Tu inmueble en su mercado» vive en el cuerpo (rediseño 2026-12-15)
        $this->assertStringContainsString("@include('admin.valuations._pdf_anexo')", $pdf);
        $this->assertStringContainsString('class="pageNumber"', file_get_contents(app_path('Support/OpinionValorPdf.php')));   // Página X de Y la pone Chrome en cada hoja
        $this->assertStringContainsString('No sustituye un avalúo', file_get_contents(resource_path('views/admin/valuations/_pdf_anexo.blade.php')));
        $this->assertStringContainsString('PrecioMercado::NEGOCIACION) / 10000', file_get_contents(app_path('Services/Valuation/ValuationEngine.php')));
    }
}
