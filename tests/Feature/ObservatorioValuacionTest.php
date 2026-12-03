<?php

namespace Tests\Feature;

use App\Models\PropertyValuation;
use App\Services\Market\MercadoEstadistica;
use Tests\TestCase;

/** Observatorio v2 + valuación más certera (2026-11-29, docs/funcionalidades/observatorio-y-valuacion.md). */
class ObservatorioValuacionTest extends TestCase
{
    public function test_los_numeros_del_formulario_llegan_como_numeros(): void
    {
        // "1" === 1 era falso: 1 cajón caía en "3+ cajones: +10%"
        $v = new PropertyValuation(['input_parking' => '1', 'input_bathrooms' => '2', 'input_m2_const' => '218']);
        $this->assertSame(1, $v->input_parking);
        $this->assertSame(2, $v->input_bathrooms);
        $this->assertSame(218.0, $v->input_m2_const);
    }

    public function test_estadistica_mediana_sin_atipicos(): void
    {
        $st = MercadoEstadistica::estadisticas(collect([39000, 41000, 40000, 38000, 42000, 40500, 150000]));
        $this->assertSame(6, $st['n']);              // el de 150 mil queda fuera
        $this->assertSame(1, $st['atipicos']);
        $this->assertEqualsWithDelta(40250, $st['mediana'], 1);
        $this->assertSame('medium', MercadoEstadistica::confianza($st));
        $this->assertSame('low', MercadoEstadistica::confianza(['n' => 3, 'cv' => 0.1]));
    }

    public function test_parseo_y_clasificacion_de_anuncios(): void
    {
        $l = MercadoEstadistica::parsearAnuncios("Aquí tienes:\n```json\n[{\"precio\": 5000000, \"m2\": 100}]\n```");
        $this->assertCount(1, $l);
        $this->assertSame([], MercadoEstadistica::parsearAnuncios('{"error": "sin_datos"}'));
        $this->assertSame('old', MercadoEstadistica::categoriaEdad(40, ''));
        $this->assertSame('new', MercadoEstadistica::categoriaEdad(null, 'Preventa'));
        $this->assertSame('mid', MercadoEstadistica::categoriaEdad(null, 'seminuevo'));
    }

    public function test_motor_y_programacion(): void
    {
        $motor = file_get_contents(app_path('Services/Valuation/ValuationEngine.php'));
        $this->assertStringNotContainsString("resolveSnapshot(\$valuation, 'new')", $motor);   // ya no mezcla obra nueva en la base
        $this->assertStringNotContainsString("'opportunity'  => 1.06", $motor);
        $this->assertStringContainsString("'metodo' => 'comparables'", $motor);
        $consola = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString("Schedule::command('market:observatorio')", $consola);   // v3 (2026-12-02) reemplaza a market:refresh
        $this->assertStringNotContainsString("Schedule::command('market:update-prices')", $consola);
        // Los botones del Observatorio ya no mandan a una cola que nadie procesa
        $this->assertStringNotContainsString('UpdateZonePricesJob::dispatch', file_get_contents(app_path('Livewire/Admin/MarketPricesMonitor.php')));
    }

    public function test_valor_por_terreno_en_casas_viejas_y_terrenos(): void
    {
        $motor = file_get_contents(app_path('Services/Valuation/ValuationEngine.php'));
        $this->assertSame(40, \App\Services\Valuation\ValuationEngine::ANIOS_PISO_TERRENO);
        $this->assertStringContainsString('function valorTerreno', $motor);
        // En condominio solo se informa: un dueño no puede vender el predio completo solo
        $this->assertStringContainsString("'aplica_piso' => ! \$condominio", $motor);
        // Terreno: sin ajustes de vivienda (baños, cajones…)
        $this->assertStringContainsString('$esTerrenoResidual ? [] : $this->buildPipeline', $motor);
    }
}
