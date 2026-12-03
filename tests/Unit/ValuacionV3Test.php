<?php

namespace Tests\Unit;

use App\Models\PropertyValuation;
use App\Services\Market\PrecioMercado;
use App\Services\Valuation\ValuationEngine;
use Tests\TestCase;

/** Valuación v3: una sola fuente de precio, comparables parecidos y ajustes sin contar dos veces (2026-12-02). */
class ValuacionV3Test extends TestCase
{
    public function test_misma_clasificacion_de_antiguedad_que_el_observatorio(): void
    {
        $this->assertSame(['new', 'mid', 'mid', 'old'], [PrecioMercado::categoria(5), PrecioMercado::categoria(8), PrecioMercado::categoria(20), PrecioMercado::categoria(21)]);
        $v = new PropertyValuation(['input_age_years' => 8]);
        $this->assertSame('mid', $v->age_category);   // antes 'new' (0–10): se comparaba contra obra nueva
    }

    public function test_antiguedad_y_tamano_se_ajustan_por_diferencia(): void
    {
        // 30 años contra comparables de ~38 años: la misma depreciación, sin ajuste (antes −15% encima de una base de antiguos)
        $this->assertEqualsWithDelta(0.0, (1 + ValuationEngine::depreciacion(30)) / (1 + ValuationEngine::depreciacion(38)) - 1, 0.0001);
        // 45 años contra ~13: se descuenta solo la diferencia
        $dif = (1 + ValuationEngine::depreciacion(45)) / (1 + ValuationEngine::depreciacion(13)) - 1;
        $this->assertLessThan(0, $dif);
        $this->assertGreaterThan(ValuationEngine::depreciacion(45), $dif);
        $this->assertSame(0.0, ValuationEngine::curvaTamano(80));
    }

    public function test_reglas_que_no_se_deben_romper(): void
    {
        $motor = file_get_contents(app_path('Services/Valuation/ValuationEngine.php'));
        $this->assertStringContainsString('PrecioMercado::comparables', $motor);
        $this->assertStringContainsString('PrecioMercado::oficial', $motor);
        $this->assertStringNotContainsString('MarketPriceSnapshot::where', $motor);        // nada de la tabla vieja por colonia
        $this->assertStringContainsString('TOPE_AJUSTES = 0.25', $motor);
        $pm = file_get_contents(app_path('Services/Market/PrecioMercado.php'));
        $this->assertStringContainsString("whereNotNull('portal')", $pm);                  // solo anuncios comprobados (no Perplexity)
        $this->assertStringContainsString('sinRepetidos', $pm);
        foreach (['Services/QuickQuoteService.php', 'Services/ConstructorValuationService.php', 'Services/Marketing/ListingStrategyService.php', 'Services/PresentationGeneratorService.php'] as $f) {
            $this->assertStringContainsString('PrecioMercado::oficial', file_get_contents(app_path($f)), $f);
        }
    }
}
