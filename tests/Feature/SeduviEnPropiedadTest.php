<?php

namespace Tests\Feature;

use App\Services\PredioSeduviService;
use App\Services\SeduviFichaPdfService;
use Tests\TestCase;

/**
 * SEDUVI en la propiedad por cuenta catastral (2026-11-27). Protege:
 *  - la cuenta de la boleta predial (con guiones y dígito verificador) se normaliza a región_manzana_lote;
 *  - la liga construida por cuenta es del dominio de SEDUVI (se puede guardar en PDF);
 *  - la ficha en línea (HTML ISO-8859-1) se lee: dirección, terreno, uso, niveles, área libre, densidad,
 *    construcción máxima y viviendas.
 */
class SeduviEnPropiedadTest extends TestCase
{
    public function test_normaliza_cuenta_de_la_boleta_predial(): void
    {
        $this->assertSame('040_272_25', PredioSeduviService::normalizarCuenta('040-272-25-000-3'));
        $this->assertSame('040_272_25', PredioSeduviService::normalizarCuenta('040_272_25'));
        $this->assertSame('040_272_25', PredioSeduviService::normalizarCuenta(' 04027225 '));
        $this->assertNull(PredioSeduviService::normalizarCuenta('040-27'));
        $this->assertNull(PredioSeduviService::normalizarCuenta(null));
    }

    public function test_liga_por_cuenta_es_de_seduvi(): void
    {
        $liga = PredioSeduviService::ligaPorCuenta('040_272_25');
        $this->assertTrue(SeduviFichaPdfService::ligaValida($liga));
        $this->assertStringContainsString('cuentaCatastral=040_272_25', $liga);
    }

    public function test_lee_la_ficha_en_linea_de_seduvi(): void
    {
        // Estructura real de la ficha (datos ficticios), en ISO-8859-1 como la sirve SEDUVI
        $html = mb_convert_encoding(
            "<html><head><script>var m=''; if(hora < 12){ m='AM'; }</script></head><body><!-- <td class='zon'>viejo</td> --><fieldset><legend>Informaci&oacute;n General</legend>Cuenta Catastral 999_111_01 "
            . "Calle y N&uacute;mero: CALLE FALSA 1234 Colonia: COLONIA EJEMPLO C&oacute;digo Postal: 03100 Superficie del Predio: 330 m2</fieldset>"
            . "<fieldset><legend>Zonificaci&oacute;n</legend><table><tr>"
            . "<td class='zon' style='width:194px;'>Habitacional<br/><a href='javascript:x()'>Ver Tabla de Uso</a></td>"
            . "<td class='zon'>3</td><td class='zon'>-*-</td><td class='zon'>20</td><td class='zon'>60</td>"
            . "<td class='zon'>B(Una vivienda cada 100.0 m2 de terreno)</td><td class='zon'>792</td><td class='zon'>3</td>"
            . "</tr></table></fieldset></body></html>",
            'ISO-8859-1', 'UTF-8'
        );

        $f = PredioSeduviService::parsearFichaHtml($html);

        $this->assertSame('CALLE FALSA 1234', $f['direccion']);
        $this->assertSame('COLONIA EJEMPLO', $f['colonia']);
        $this->assertSame('03100', $f['cp']);
        $this->assertEquals(330, $f['terreno']);
        $this->assertSame('Habitacional', $f['uso']);
        $this->assertSame(3, $f['niveles']);
        $this->assertSame(20, $f['area_libre']);
        $this->assertSame(60, $f['minimo_viv']);
        $this->assertSame(100, $f['m2_por_vivienda']);
        $this->assertEquals(792, $f['construible']);
        $this->assertSame(3, $f['viviendas']);
        $this->assertNull($f['construccion_total']); // la ficha de SEDUVI no trae catastro
    }

    public function test_bis_es_otro_numero_exterior_no_un_interior(): void
    {
        $pal = \App\Services\PredioLookupService::palabrasCalle('Calle Falsa');
        $this->assertSame(['1234BIS', ''], \App\Services\PredioLookupService::separarNumero('CALLE FALSA 1234 BIS', $pal));
        $this->assertSame(['1234BIS', 'DEPTO 2'], \App\Services\PredioLookupService::separarNumero('CALLE FALSA 1234 BIS DEPTO 2', $pal));
        $this->assertSame(['1234', 'DEPTO 2'], \App\Services\PredioLookupService::separarNumero('CALLE FALSA 1234 DEPTO 2', $pal));
    }

    public function test_predios_cercanos_por_ubicacion_incluye_lotes_sin_numero(): void
    {
        \Illuminate\Support\Facades\Schema::create('zonificacion_predios', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->id();
            $t->string('calle')->nullable(); $t->string('no_externo')->nullable(); $t->string('colonia')->nullable();
            $t->decimal('superficie', 10, 2)->nullable(); $t->string('uso_descri')->nullable();
            $t->string('niveles')->nullable(); $t->string('area_libre')->nullable();
            $t->string('cuenta_catastral')->nullable(); $t->double('latitud')->nullable(); $t->double('longitud')->nullable();
            $t->timestamps();
        });
        $z = fn ($num, $cuenta, $lat) => \App\Models\ZonificacionPredio::forceCreate([
            'calle' => 'CALLE FALSA', 'no_externo' => $num, 'colonia' => 'EJEMPLO', 'superficie' => 300,
            'uso_descri' => 'Habitacional', 'niveles' => '3', 'area_libre' => '20', 'cuenta_catastral' => $cuenta,
            'latitud' => $lat, 'longitud' => -99.16,
        ]);
        $z('100', '999_001_01', 19.40020);
        $z('0', '999_001_02', 19.40000);   // lote sin número en SEDUVI, justo en el punto
        $z('104', '999_001_03', 19.39980);
        $z('900', '999_009_09', 19.41000); // lejos (>1 km): no sale

        $r = app(PredioSeduviService::class)->cercanos(19.40001, -99.16);

        $this->assertCount(3, $r);
        $this->assertSame('999_001_02', $r[0]['cuenta']);
        $this->assertStringContainsString('sin número', $r[0]['direccion']);
        $this->assertLessThan(5, $r[0]['distancia']);
    }

    /** Caso Vértiz 1248: consultar sin interior llenó los m² de todo el predio; elegir el Depto 1 debe corregirlos. */
    public function test_elegir_departamento_corrige_los_m2_del_predio_pero_no_los_capturados(): void
    {
        $f = ['es_condominio' => true, 'terreno' => 304.42, 'terreno_seduvi' => 304.42, 'terreno_catastro' => 232, 'construccion_total' => 802, 'anio' => 1956];
        $u = ['interior' => 'DEPTO 1', 'construccion' => 166, 'terreno' => 48, 'anio' => 1956];

        $conPredio = new \App\Models\Property(['construction_area' => 802, 'lot_area' => 304.42, 'year_built' => 1956]);
        $this->assertSame(['lot_area' => 48.0, 'construction_area' => 166], \App\Services\PredioSeduviService::datosFisicos($conPredio, $f, $u));

        $aMano = new \App\Models\Property(['construction_area' => 150, 'lot_area' => 45, 'year_built' => 1956]);
        $this->assertSame([], \App\Services\PredioSeduviService::datosFisicos($aMano, $f, $u));

        // Sin unidad elegida no se toca lo que ya hay
        $this->assertSame([], \App\Services\PredioSeduviService::datosFisicos($conPredio, $f, null));

        $this->assertSame('DEPTO 1', \App\Services\PredioLookupService::buscarUnidad(
            [['interior' => 'DEPTO 10'], ['interior' => 'DEPTO 1'], ['interior' => 'DEPTO 2']], '1')['interior']);
    }

    public function test_html_que_no_es_ficha_devuelve_null(): void
    {
        $this->assertNull(PredioSeduviService::parsearFichaHtml('<html>Error 500</html>'));
    }
}
