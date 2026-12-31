<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RentalAval;
use App\Support\SuIne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 🪪 Lo que dice su INE (docs/funcionalidades/verificacion-ine.md). Solo con el EJEMPLO público de la página del INE
 * (Gómez Velázquez Margarita) o datos ficticios: el repo es público, nunca datos de un cliente.
 */
class SuIneTest extends TestCase
{
    private const FRENTE = [
        'legible' => true, 'tipo_documento' => 'INE', 'caras' => 'ambas',
        'nombre_completo' => 'MARGARITA GOMEZ VELAZQUEZ', 'apellido_paterno' => 'GOMEZ', 'apellido_materno' => 'VELAZQUEZ', 'nombres' => 'MARGARITA',
        'sexo' => 'M', 'curp' => 'GOVM800705MCLMLR07', 'clave_elector' => 'GMVLMR80070501M100', 'fecha_nacimiento' => '1980-07-05',
        'vigencia_anio' => 2029, 'domicilio_texto' => 'C PITAGORAS 1253 INT 4, COL MORELOS 04800, CUAUHTEMOC, CDMX',
        'domicilio' => ['calle_numero' => 'C PITAGORAS 1253 INT 4', 'colonia' => 'MORELOS', 'codigo_postal' => '04800', 'alcaldia_municipio' => 'CUAUHTEMOC', 'estado' => 'CDMX'],
        'franja_linea1' => 'IDMEX1836577170<<0747116375842', 'franja_linea2' => '8007058M2912316MEX<03<<12345<8', 'franja_linea3' => 'GOMEZ<VELAZQUEZ<<MARGARITA<<<<',
        'modelo' => 'E_o_posterior',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('verificaciones_ine');
        Schema::create('verificaciones_ine', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('rental_aval_id')->nullable(); $t->unsignedBigInteger('rental_process_id')->nullable();
            $t->string('cic')->nullable(); $t->string('identificador')->nullable(); $t->string('resultado'); $t->unsignedBigInteger('document_id')->nullable();
            $t->unsignedBigInteger('verificado_por')->nullable(); $t->timestamp('verificado_at'); $t->timestamps();
        });
    }

    public function test_lee_los_tres_renglones_de_la_franja(): void
    {
        $f = SuIne::franja(self::FRENTE['franja_linea1'], self::FRENTE['franja_linea2'], self::FRENTE['franja_linea3']);
        $this->assertSame('183657717', $f['cic']);
        $this->assertSame('116375842', $f['identificador']);
        $this->assertSame('1980-07-05', $f['nacimiento']);
        $this->assertSame('M', $f['sexo']);
        $this->assertSame('2029-12-31', $f['vence']);
        $this->assertSame('GOMEZ VELAZQUEZ', $f['apellidos']);
        $this->assertSame('MARGARITA', $f['nombres']);
    }

    public function test_digito_verificador_del_curp(): void
    {
        $this->assertTrue(SuIne::curpDigitoOk('GOVM800705MCLMLR07'));    // ficticio con su dígito correcto
        $this->assertFalse(SuIne::curpDigitoOk('GOVM800705MCLMLR01'));   // el ejemplo del INE no trae un dígito real
        $this->assertNull(SuIne::curpDigitoOk('CORTO'));
    }

    public function test_la_ine_coherente_y_contra_una_ficha_vacia(): void
    {
        $i = SuIne::desdeLectura(self::FRENTE);
        $p = new Client(['first_name' => null]);
        $rows = SuIne::comprobaciones($p, null, $i);
        $ine = collect($rows)->where('grupo', 'ine');
        $this->assertSame([], $ine->where('estado', '!=', 'ok')->pluck('dato')->all(), 'la INE del ejemplo es coherente consigo misma');
        $this->assertGreaterThanOrEqual(5, $ine->count());
        // Ficha vacía: ⚠ con [Usar], nunca ✓
        $curp = collect($rows)->firstWhere('dato', 'CURP');
        $this->assertSame(['aviso', 'curp'], [$curp['estado'], $curp['usar']]);
        $this->assertTrue(SuIne::resumen($rows)['coherente']);
    }

    public function test_detecta_contradicciones_y_lo_distinto_de_la_ficha(): void
    {
        $i = SuIne::desdeLectura(['fecha_nacimiento' => '1981-07-05', 'curp' => 'GOVM800705MCLMLR07'] + self::FRENTE);
        $p = new Client(['curp' => 'PELJ900101HDFRPN09', 'first_name' => 'Margarita', 'last_name_paterno' => 'Gómez', 'last_name_materno' => 'Velázquez']);
        $rows = collect(SuIne::comprobaciones($p, null, $i));
        $this->assertSame('mal', $rows->firstWhere('dato', 'Fecha de nacimiento')['estado']);
        $this->assertSame('mal', $rows->where('grupo', 'ficha')->firstWhere('dato', 'CURP')['estado']);
        $this->assertSame('ok', $rows->firstWhere('dato', 'Nombre legal')['estado'], 'sin acentos en la INE sigue coincidiendo');
        $this->assertFalse(SuIne::resumen($rows->all())['coherente']);
    }

    /** Caso real 2026-12-30: la lectura trae solo el nombre completo en el orden de la INE (apellidos y luego nombre). */
    public function test_nombre_en_orden_de_la_ine_coincide_con_la_ficha(): void
    {
        $f = array_merge(self::FRENTE, ['nombre_completo' => 'GOMEZ VELAZQUEZ MARGARITA', 'apellido_paterno' => null, 'apellido_materno' => null, 'nombres' => null]);
        $p = new Client(['first_name' => 'Margarita', 'last_name_paterno' => 'Gómez', 'last_name_materno' => 'Velázquez']);
        $rows = collect(SuIne::comprobaciones($p, null, SuIne::desdeLectura($f)));
        $this->assertSame('ok', $rows->firstWhere('dato', 'Nombre legal')['estado']);
        // Otro nombre sí se marca
        $otro = new Client(['first_name' => 'Margarita', 'last_name_paterno' => 'Gómez', 'last_name_materno' => 'López']);
        $this->assertSame('mal', collect(SuIne::comprobaciones($otro, null, SuIne::desdeLectura($f)))->firstWhere('dato', 'Nombre legal')['estado']);
        $this->assertTrue(SuIne::mismasPalabras('OLIVAREZ URIBE ANDRES', 'Andrés Olivarez Uribe'));
    }

    public function test_llena_solo_lo_vacio_y_nunca_el_domicilio(): void
    {
        $vacio = new Client(['id_type' => 'INE']);
        $c = array_filter(SuIne::paraLlenar($vacio, self::FRENTE));
        $this->assertSame('Margarita', $c['first_name']);
        $this->assertSame('Gomez', $c['last_name_paterno']);
        $this->assertSame('GOVM800705MCLMLR07', $c['curp']);
        $this->assertSame('183657717', $c['id_number']);
        $this->assertSame('116375842', $c['ine_identificador']);
        $this->assertSame('2029-12-31', $c['id_expiry']);
        $this->assertSame('1980-07-05', $c['birth_date']);
        $this->assertArrayNotHasKey('address_street', $c);

        $lleno = new Client(['curp' => 'PELJ900101HDFRPN09', 'first_name' => 'Ana', 'clave_elector' => 'PRLPAN90010109M100']);
        $c = array_filter(SuIne::paraLlenar($lleno, self::FRENTE));
        $this->assertArrayNotHasKey('curp', $c);
        $this->assertArrayNotHasKey('first_name', $c);
        $this->assertArrayNotHasKey('clave_elector', $c);
    }

    public function test_usar_pone_lo_de_la_ine(): void
    {
        $i = SuIne::desdeLectura(self::FRENTE);
        $this->assertSame(['first_name' => 'Margarita', 'last_name_paterno' => 'Gomez', 'last_name_materno' => 'Velazquez'], SuIne::usar(new Client, 'nombre', $i));
        $this->assertSame('04800', SuIne::usar(new Client, 'domicilio', $i)['address_zip']);
        $this->assertSame(['name' => 'Margarita Gomez Velazquez'], SuIne::usar(new RentalAval, 'nombre', $i));
        $this->assertSame(['id_number' => '183657717'], SuIne::usar(new RentalAval, 'cic', $i));
    }
}
