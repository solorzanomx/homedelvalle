<?php

namespace Tests\Feature;

use App\Models\GastoRecurrente;
use App\Support\GastoIA;
use App\Support\GastosFijos;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Gastos fijos que se registran solos + IA agrupada por mes (2026-12-20). */
class GastosFijosTest extends TestCase
{
    private function gasto(array $a): GastoRecurrente
    {
        return new GastoRecurrente($a + ['monto' => 1000, 'moneda' => 'MXN', 'frecuencia' => 'mensual', 'activo' => true, 'desde' => '2027-01-01']);
    }

    public function test_calendario_de_cargos(): void
    {
        // Día 31 en febrero = último día; anual cada 12 meses; el primer cobro respeta «desde»
        $g = $this->gasto(['dia' => 31, 'desde' => '2027-01-31']);
        $f = GastosFijos::cargosEntre($g, Carbon::parse('2027-01-01'), Carbon::parse('2027-04-30'))->map->toDateString()->all();
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], $f);
        $anual = $this->gasto(['dia' => 15, 'frecuencia' => 'anual', 'desde' => '2027-03-15', 'monto' => 12000]);
        $this->assertSame(['2027-03-15', '2028-03-15'], GastosFijos::cargosEntre($anual, Carbon::parse('2027-01-01'), Carbon::parse('2028-12-31'))->map->toDateString()->all());
        $this->assertEquals(1000, GastosFijos::alMes($anual));   // un anual de $12,000 = $1,000 al mes
        $fin = $this->gasto(['dia' => 1, 'desde' => '2027-01-01', 'hasta' => '2027-02-15']);
        $this->assertCount(2, GastosFijos::cargosEntre($fin, Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31')));   // termina
    }

    public function test_usd_se_convierte_y_la_referencia_es_unica(): void
    {
        config(['ai_pricing.usd_mxn_rate' => 18.5]);
        $g = $this->gasto(['dia' => 15, 'moneda' => 'USD', 'monto' => 20]);
        $this->assertEquals(370.0, GastosFijos::montoMxn($g));
        $g->id = 7;
        $this->assertSame('fijo:7:2027-01-15', GastosFijos::referencia($g, Carbon::parse('2027-01-15')));
    }

    public function test_ia_por_uso_y_rutas(): void
    {
        $this->assertSame('Observatorio de precios', GastoIA::uso('market.portales.lector'));
        $this->assertSame('Blog: imágenes', GastoIA::uso('blog.images'));
        $this->assertSame('Leads: clasificar y responder', GastoIA::uso('leads.classification'));
        foreach (['admin.finance.fijos', 'admin.finance.fijos.store', 'admin.finance.fijos.pausar', 'admin.finance.transactions.confirmar'] as $r) {
            $this->assertTrue(Route::has($r), $r);
        }
        $this->assertStringContainsString("Schedule::command('finanzas:gastos-fijos')", file_get_contents(base_path('routes/console.php')));
        // La lista de transacciones agrupa la IA por mes salvo que se pida el detalle
        $this->assertStringContainsString("where('category', '!=', 'ai_tools')", file_get_contents(app_path('Http/Controllers/Admin/FinanceController.php')));
    }
}
