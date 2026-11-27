<?php

namespace Tests\Feature;

use App\Models\CatastroPredio;
use App\Models\ZonificacionPredio;
use App\Services\PredioLookupService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Consulta de predios por dirección (2026-11-26). Protege:
 *  - el número exterior se saca DESPUÉS de la calle, no el último número de la dirección
 *    (bug del importador: "Bayoneta 6 Depto 202" quedaba como número 202);
 *  - todas las cuentas de un edificio (mismo fid) salen juntas en una ficha, con su interior;
 *  - el potencial se calcula como terreno × (1 − área libre) × niveles.
 */
class PredioLookupServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('catastro_predios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('fid')->nullable();
            $t->unsignedBigInteger('fid_2')->nullable();
            $t->string('calle_numero')->nullable();
            $t->string('calle')->nullable();
            $t->string('numero', 20)->nullable();
            $t->string('codigo_postal', 10)->nullable();
            $t->string('colonia')->nullable();
            $t->string('alcaldia')->nullable();
            $t->decimal('sup_terreno', 12, 2)->nullable();
            $t->decimal('sup_construccion', 12, 2)->nullable();
            $t->unsignedSmallInteger('anio_construccion')->nullable();
            $t->string('instal_esp', 20)->nullable();
            $t->decimal('valor_unitario_suelo', 14, 2)->nullable();
            $t->decimal('valor_suelo', 16, 2)->nullable();
            $t->string('cve_vus', 30)->nullable();
            $t->string('subsidio', 50)->nullable();
            $t->timestamps();
        });
        Schema::create('zonificacion_predios', function (Blueprint $t) {
            $t->id();
            $t->string('alcaldia');
            $t->string('calle')->nullable();
            $t->string('no_externo')->nullable();
            $t->string('colonia')->nullable();
            $t->string('codigo_postal', 10)->nullable();
            $t->decimal('superficie', 12, 2)->nullable();
            $t->string('uso_descri')->nullable();
            $t->string('densidad_d')->nullable();
            $t->string('niveles', 20)->nullable();
            $t->string('altura', 20)->nullable();
            $t->string('area_libre', 20)->nullable();
            $t->string('minimo_viv', 20)->nullable();
            $t->text('liga_ciudadana')->nullable();
            $t->string('cuenta_catastral')->nullable();
            $t->decimal('longitud', 12, 8)->nullable();
            $t->decimal('latitud', 12, 8)->nullable();
            $t->timestamps();
        });
    }

    public function test_numero_exterior_es_el_que_sigue_a_la_calle(): void
    {
        $p = PredioLookupService::palabrasCalle('Bayoneta');
        $this->assertSame(['6', 'DEPTO 202'], PredioLookupService::separarNumero('Bayoneta 6 Depto 202', $p));

        $p = PredioLookupService::palabrasCalle('Eugenia');
        $this->assertSame(['729', 'DPTO 101'], PredioLookupService::separarNumero('EJE 5 SUR EUGENIA, 729 Dpto. 101', $p));

        $p = PredioLookupService::palabrasCalle('Av. Nicolás San Juan');
        $this->assertSame(['1005', ''], PredioLookupService::separarNumero('Nicolas San Juan 1005', $p));
    }

    public function test_ficha_de_edificio_junta_departamentos_y_calcula_potencial(): void
    {
        foreach ([[101, 90], [102, 88], [201, 90]] as $i => [$depto, $m2]) {
            CatastroPredio::create([
                'fid' => 500, 'fid_2' => 9000 + $i, 'calle_numero' => "Calle Falsa 123 Depto {$depto}",
                'colonia' => 'DEL VALLE CENTRO', 'sup_terreno' => 20, 'sup_construccion' => $m2, 'anio_construccion' => 2005,
            ]);
        }
        // Otro predio en la misma calle: no debe salir
        CatastroPredio::create(['fid' => 501, 'fid_2' => 9100, 'calle_numero' => 'Calle Falsa 1230', 'colonia' => 'DEL VALLE CENTRO', 'sup_terreno' => 300]);

        ZonificacionPredio::create([
            'alcaldia' => 'BENITO JUAREZ', 'calle' => 'CALLE FALSA', 'no_externo' => '123', 'colonia' => 'DEL VALLE CENTRO',
            'superficie' => 200, 'uso_descri' => 'Habitacional', 'densidad_d' => '1 Viv c/50 m2 de terreno', 'niveles' => '4', 'area_libre' => '20',
        ]);

        $r = app(PredioLookupService::class)->buscar('falsa', '123');

        $this->assertCount(1, $r['fichas']);
        $f = $r['fichas'][0];
        $this->assertSame(3, $f['cuentas']);
        $this->assertTrue($f['es_condominio']);
        $this->assertSame(['DEPTO 101', 'DEPTO 102', 'DEPTO 201'], array_column($f['unidades'], 'interior'));
        $this->assertEquals(640, $f['construible']); // 200 × 0.8 × 4
        $this->assertSame(4, $f['viviendas']);       // 200 / 50
        $this->assertEquals(90, $f['mediana_depto']);
    }
}
