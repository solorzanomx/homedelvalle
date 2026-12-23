<?php

namespace Tests\Feature;

use App\Support\TableroNegocio;
use Tests\TestCase;

/** Tablero del negocio (docs/funcionalidades/tablero-negocio.md). */
class TableroNegocioTest extends TestCase
{
    public function test_probabilidades_por_etapa_crecen_hacia_el_cierre_y_existen(): void
    {
        $ventas = \App\Models\Operation::VENTA_STAGES;
        $prev = 0;
        foreach ($ventas as $etapa) {
            if (! isset(TableroNegocio::PROB_VENTA[$etapa])) {
                continue;   // 'cierre' ya es cobrado/por cobrar, no «en camino»
            }
            $this->assertGreaterThanOrEqual($prev, TableroNegocio::PROB_VENTA[$etapa], $etapa);
            $prev = TableroNegocio::PROB_VENTA[$etapa];
        }
        $this->assertArrayNotHasKey('cierre', TableroNegocio::PROB_VENTA);
        foreach (array_keys(TableroNegocio::PROB_RENTA) as $etapa) {
            $this->assertArrayHasKey($etapa, \App\Models\RentalProcess::STAGES);
            $this->assertNotContains($etapa, \App\Support\RegistroComision::RENTA_FIRMADA);   // lo firmado ya no está «en camino»
        }
    }

    public function test_solo_admins_y_esta_en_el_menu(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.negocio'));
        $c = file_get_contents(app_path('Http/Controllers/Admin/TableroNegocioController.php'));
        $this->assertStringContainsString("['super_admin', 'admin']", $c);
        $menu = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $this->assertStringContainsString("route('admin.negocio')", $menu);
        // Fuente única: los leads por contactar se cuentan con la misma regla que la bandeja
        $this->assertStringContainsString("aplicarBandeja(FormSubmission::query(), 'por_contactar')", file_get_contents(app_path('Support/TableroNegocio.php')));
    }

    /** Una sola definición de «exclusiva firmada» (2026-12-23): Acuerdo firmado, o la operación si ese dueño nunca firmó Acuerdo. */
    public function test_exclusivas_firmadas_una_definicion(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('captaciones');
        \Illuminate\Support\Facades\Schema::create('captaciones', fn ($b) => [$b->id(), $b->unsignedBigInteger('client_id')->nullable(), $b->timestamp('etapa4_completed_at')->nullable(), $b->timestamps()]);
        \Illuminate\Support\Facades\Schema::dropIfExists('operations');
        \Illuminate\Support\Facades\Schema::create('operations', fn ($b) => [$b->id(), $b->string('type'), $b->unsignedBigInteger('client_id')->nullable(), $b->timestamp('cancelled_at')->nullable(), $b->timestamps()]);
        $db = \Illuminate\Support\Facades\DB::table(...);
        $db('captaciones')->insert(['client_id' => 1, 'etapa4_completed_at' => '2026-12-10']);
        $db('operations')->insert([
            ['type' => 'venta', 'client_id' => 1, 'created_at' => '2026-12-10'],   // misma exclusiva que su Acuerdo: no se cuenta dos veces
            ['type' => 'renta', 'client_id' => 2, 'created_at' => '2026-12-12'],   // sin Acuerdo en el CRM: cuenta la operación
            ['type' => 'comprador', 'client_id' => 3, 'created_at' => '2026-12-12'], // búsqueda de un comprador: no es exclusiva
            ['type' => 'venta', 'client_id' => 1, 'created_at' => '2026-12-20'],   // dueño con Acuerdo: su operación posterior no suma
        ]);
        $n = fn ($a, $b) => TableroNegocio::exclusivasFirmadas(\Carbon\Carbon::parse($a), \Carbon\Carbon::parse($b));
        $this->assertSame(2, $n('2026-12-01', '2026-12-15'));
        $this->assertSame(0, $n('2026-12-16', '2026-12-31'));
    }

    public function test_honorarios_legales_solo_los_aceptados(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('form_submissions');
        \Illuminate\Support\Facades\Schema::create('form_submissions', fn ($b) => [$b->id(), $b->string('form_type')->nullable(), $b->text('payload')->nullable(), $b->timestamps()]);
        $l = fn (array $pan) => \Illuminate\Support\Facades\DB::table('form_submissions')->insert(['form_type' => 'contacto', 'payload' => json_encode(['panorama' => $pan]),
            'created_at' => now(), 'updated_at' => now()]);
        $l(['cotizacion_estado' => 'acepto', 'cotizado' => 10000]);
        $l(['cotizacion_estado' => 'lo_piensa', 'cotizado' => 15000]);
        $l(['cotizacion_estado' => 'acepto']);   // sin monto: no suma
        $h = TableroNegocio::honorariosLegales();
        $this->assertSame([10000.0, 1], [$h['monto'], $h['casos']]);
    }

    /** Con números chicos el embudo dice «N de M» y no grita «aquí se pierde más». */
    public function test_embudo_no_alerta_con_numeros_chicos(): void
    {
        $chico = \Illuminate\Support\Facades\Blade::render('<x-ui.embudo :pasos="[[\'Leads\', 3], [\'Cita\', 0]]" />');
        $this->assertStringContainsString('0 de 3', $chico);
        $this->assertStringNotContainsString('aquí se pierde más', $chico);
        $grande = \Illuminate\Support\Facades\Blade::render('<x-ui.embudo :pasos="[[\'Leads\', 20], [\'Cita\', 2], [\'Exclusiva\', 1]]" />');
        $this->assertStringContainsString('aquí se pierde más', $grande);
        $this->assertStringContainsString('2 de 20', $grande);
    }
}
