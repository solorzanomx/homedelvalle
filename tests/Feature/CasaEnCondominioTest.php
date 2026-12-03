<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyValuation;
use Tests\TestCase;

/**
 * "Casa en condominio" (2026-11-27): tipo propio en propiedades y valuaciones. Protege:
 *  - existe en el catálogo de propiedades, en el mapa a EasyBroker y como tipo de valuación;
 *  - la valuación la compara contra el mercado de CASAS (no hay snapshots condo_house);
 *  - la cuota de mantenimiento sí cuenta (antes solo para departamentos);
 *  - un comparable de venta cerrada se guarda como 'house' (el ENUM de market_comparables no lo tiene).
 */
class CasaEnCondominioTest extends TestCase
{
    public function test_tipo_existe_en_propiedades_valuacion_y_easybroker(): void
    {
        $this->assertSame('Casa en condominio', Property::PROPERTY_TYPES['CondoHouse']);
        $p = new Property(['property_type' => 'CondoHouse']);
        $this->assertSame('Casa en condominio', $p->property_type_label);

        $v = new PropertyValuation(['input_type' => 'condo_house']);
        $this->assertSame('Casa en condominio', $v->type_label);

        $map = (new \ReflectionClassConstant(\App\Services\EasyBrokerService::class, 'PROPERTY_TYPE_MAP'))->getValue();
        $this->assertSame('Casa en condominio', $map['CondoHouse']);
    }

    public function test_cuota_de_mantenimiento_cuenta_en_casa_en_condominio(): void
    {
        $engine = app(\App\Services\Valuation\ValuationEngine::class);
        $m = new \ReflectionMethod($engine, 'factorMaintenanceFee');

        $casaCondo = new PropertyValuation(['input_type' => 'condo_house', 'input_maintenance_fee' => 3000]);
        $this->assertNotNull($m->invoke($engine, $casaCondo));

        $casaSola = new PropertyValuation(['input_type' => 'house', 'input_maintenance_fee' => 3000]);
        $this->assertNull($m->invoke($engine, $casaSola));
    }

    public function test_comparable_de_casa_en_condominio_se_guarda_como_casa(): void
    {
        $src = file_get_contents(app_path('Actions/Valuation/RecordClosedSaleAction.php'));
        $this->assertStringContainsString("=== 'condo_house' ? 'house'", $src);

        // Valuación v3 (2026-12-02): la regla vive en PrecioMercado (dato oficial y comparables)
        $precio = file_get_contents(app_path('Services/Market/PrecioMercado.php'));
        $this->assertGreaterThanOrEqual(2, substr_count($precio, "\$tipo === 'condo_house' ? 'house'"));   // oficial y calibración
        // 2026-12-03: comparables primero contra casas en condominio; si no hay 6, casas solas × factor medido
        $this->assertStringContainsString("buscarComparables(\$zoneId, \$coloniaId, 'condo_house'", $precio);
        $this->assertStringContainsString('factorCondominio()', $precio);
    }
}
