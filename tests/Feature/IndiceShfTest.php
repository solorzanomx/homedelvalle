<?php

namespace Tests\Feature;

use App\Models\IndiceShf;
use App\Services\Market\IndiceShfImportador;
use App\Support\IndiceShfDatos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Índice SHF de Precios de la Vivienda — docs/funcionalidades/indice-shf.md (datos de prueba, mismo formato que la SHF). */
class IndiceShfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('indice_shf');
        Schema::create('indice_shf', function (Blueprint $t) {
            $t->id(); $t->string('clave'); $t->string('global')->nullable(); $t->string('estado')->nullable(); $t->string('municipio')->nullable();
            $t->unsignedSmallInteger('anio'); $t->unsignedTinyInteger('trimestre'); $t->decimal('indice', 9, 2); $t->timestamps();
            $t->unique(['clave', 'anio', 'trimestre']);
        });
    }

    private function xlsx(array $filas, array $enc = IndiceShfImportador::COLUMNAS): string
    {
        $s = new Spreadsheet();
        $s->getActiveSheet()->fromArray(array_merge([$enc], $filas));
        $f = tempnam(sys_get_temp_dir(), 't') . '.xlsx';
        (new Xlsx($s))->save($f);

        return $f;
    }

    private function serieBj(): array
    {
        $f = [];
        $i = 1;
        foreach ([2024, 2025, 2026] as $a) {
            foreach ([1, 2, 3, 4] as $t) {
                if ($a === 2026 && $t === 4) {
                    break;
                }
                $f[] = [$i++, null, 'Ciudad de México', 'Benito Juárez', $t, $a, 100 + $i];   // sube 1 punto por trimestre
                $f[] = [$i++, null, 'Quintana Roo', 'Benito Juárez', $t, $a, 500];             // el otro Benito Juárez
                $f[] = [$i++, 'Nacional', null, null, $t, $a, 200];
            }
        }

        return $f;
    }

    public function test_importa_sin_duplicar_y_distingue_el_benito_juarez_de_cdmx(): void
    {
        $imp = new IndiceShfImportador();
        $r = $imp->importar($this->xlsx($this->serieBj()));
        $this->assertSame('2026 T3', $r['ultimo']);
        $this->assertSame(0, $imp->importar($this->xlsx($this->serieBj()))['nuevos']);
        $this->assertSame(11, IndiceShf::where('clave', IndiceShfDatos::BJ)->count());
        $this->assertSame(500.0, IndiceShf::where('clave', 'm:Quintana Roo|Benito Juárez')->value('indice'));
    }

    public function test_rechaza_si_la_shf_cambia_el_formato(): void
    {
        $this->expectException(\RuntimeException::class);
        (new IndiceShfImportador())->importar($this->xlsx([[1, 'Nacional', null, null, 1, 2026, 1]], ['A', 'B', 'C', 'D', 'E', 'F', 'G']));
    }

    public function test_variaciones_y_factor(): void
    {
        (new IndiceShfImportador())->importar($this->xlsx($this->serieBj()));
        $u = IndiceShfDatos::ultimo();
        $this->assertSame([2026, 3], [$u->anio, $u->trimestre]);
        // 2026 T3 = índice del 2025 T3 + 12 (4 trimestres × 3 filas)
        $antes = IndiceShfDatos::en(IndiceShfDatos::BJ, 2025, 3);
        $this->assertSame(round(($u->indice / $antes - 1) * 100, 1), IndiceShfDatos::variacion(IndiceShfDatos::BJ, 4));
        $this->assertSame(round($u->indice / IndiceShfDatos::en(IndiceShfDatos::BJ, 2024, 4), 4), IndiceShfDatos::factor('2024-11-15'));
        $this->assertNull(IndiceShfDatos::factor('2010-01-01'));   // sin dato de ese trimestre
        $this->assertSame('3er trimestre de 2026', IndiceShfDatos::periodoTexto($u));
        $this->assertSame(0.0, IndiceShfDatos::variacion('g:Nacional', 4));
    }

    public function test_ventas_propias_viejas_se_llevan_a_hoy_y_los_anuncios_no(): void
    {
        (new IndiceShfImportador())->importar($this->xlsx($this->serieBj()));
        $vieja = (object) ['source' => 'own', 'transaction_date' => '2024-11-15'];
        $a = \App\Services\Market\PrecioMercado::actualizacionShf($vieja);
        $this->assertSame(IndiceShfDatos::factor('2024-11-15'), $a['factor']);
        $this->assertGreaterThan(0, $a['pct']);
        $this->assertNull(\App\Services\Market\PrecioMercado::actualizacionShf((object) ['source' => 'own', 'transaction_date' => now()->subMonths(2)->toDateString()]));
        $this->assertNull(\App\Services\Market\PrecioMercado::actualizacionShf((object) ['source' => 'portal', 'transaction_date' => '2024-11-15']));
    }

    public function test_para_clientes_nunca_trae_el_nacional(): void
    {
        $this->assertNull(IndiceShfDatos::paraClientes());   // sin datos, no se muestra nada
        $filas = [];
        $i = 1;
        foreach (range(2021, 2026) as $a) {
            foreach ([1, 2, 3, 4] as $t) {
                $filas[] = [$i++, null, 'Ciudad de México', 'Benito Juárez', $t, $a, 100 + $i];
                $filas[] = [$i++, 'Nacional', null, null, $t, $a, 100 + 3 * $i];
            }
        }
        (new IndiceShfImportador())->importar($this->xlsx($filas));
        $c = IndiceShfDatos::paraClientes();
        $this->assertNotNull($c['bj5']);
        $this->assertArrayNotHasKey('nacional', $c);
        $this->assertStringNotContainsString('nacional', mb_strtolower($c['texto']));
        $this->assertStringContainsString('Benito Juárez', $c['texto']);
    }
}
