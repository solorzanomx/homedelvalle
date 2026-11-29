<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyDevelopmentProfile;
use App\Services\ConstructorValuationService;
use App\Services\SeduviFichaPdfService;
use App\Support\FichaPredioData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Ficha técnica para constructoras (2026-11-27). Protege:
 *  - "sin número exterior": el número no aparece en título, dirección ni correo;
 *  - nunca se manda análisis interno (ROI, veredicto, oferta sugerida);
 *  - viviendas con redondeo de la Norma 11 y construcción máxima igual a la ficha oficial;
 *  - la calculadora de constructor respeta la densidad;
 *  - solo se descargan ligas del dominio de SEDUVI y se quita el recuadro de trámites caído.
 */
class FichaTecnicaConstructorasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('address')->nullable();
            $t->string('colony')->nullable();
            $t->unsignedBigInteger('market_colonia_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            $t->decimal('price', 14, 2)->nullable();
            $t->decimal('lot_area', 10, 2)->nullable();
            $t->decimal('construction_area', 10, 2)->nullable();
            $t->string('status')->default('available');
            $t->timestamps();
        });
        Schema::create('property_photos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('property_id');
            $t->string('path');
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('property_development_profiles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('property_id');
            $t->decimal('frente', 8, 2)->nullable();
            $t->decimal('fondo', 8, 2)->nullable();
            $t->string('forma_terreno')->nullable();
            $t->string('uso_suelo')->nullable();
            $t->string('zonificacion_key')->nullable();
            $t->decimal('cos', 5, 2)->nullable();
            $t->decimal('cus', 5, 2)->nullable();
            $t->unsignedTinyInteger('niveles_permitidos')->nullable();
            $t->text('restricciones')->nullable();
            $t->text('colindancias')->nullable();
            $t->text('servicios')->nullable();
            $t->boolean('libre_gravamen')->nullable();
            $t->text('situacion_legal')->nullable();
            $t->text('notes')->nullable();
            $t->string('seduvi_calle')->nullable();
            $t->string('seduvi_numero')->nullable();
            $t->json('seduvi_data')->nullable();
            $t->unsignedBigInteger('seduvi_document_id')->nullable();
            $t->boolean('ocultar_numero')->default(true);
            $t->string('entre_calles')->nullable();
            $t->decimal('superficie_escritura', 10, 2)->nullable();
            $t->json('esquemas')->nullable();
            $t->text('entorno')->nullable();
            $t->decimal('precio_venta_m2', 12, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('property_id')->nullable();
            $t->string('category')->nullable();
            $t->timestamps();
        });
    }

    private function predio(bool $ocultar = true): Property
    {
        $p = Property::forceCreate([
            'title' => 'Casa Calle Mérida 120', 'address' => 'Calle Mérida 120',
            'colony' => 'Colonia Ejemplo', 'price' => 12000000,
        ]);
        PropertyDevelopmentProfile::create([
            'property_id' => $p->id, 'frente' => 12, 'ocultar_numero' => $ocultar,
            'entre_calles' => 'Calle A y Calle B', 'esquemas' => ['contado', 'permuta'],
            'precio_venta_m2' => 70000,
            'seduvi_data' => ['encontrado' => true, 'consultado_at' => '2026-11-27 10:00:00', 'ficha' => [
                'direccion' => 'CALLE MERIDA 120', 'colonia' => 'COLONIA EJEMPLO', 'cp' => '03000',
                'uso' => 'Habitacional', 'niveles' => 4, 'area_libre' => 20, 'densidad' => '1 Viv c/50 m2 de terreno',
                'm2_por_vivienda' => 50, 'minimo_viv' => 60, 'terreno' => 330, 'terreno_seduvi' => 330,
                'terreno_catastro' => 330, 'construccion_total' => 450, 'anio' => 1970,
            ]],
        ]);
        return $p->fresh();
    }

    public function test_sin_numero_exterior_en_titulo_direccion_y_correo(): void
    {
        $d = FichaPredioData::build($this->predio(true));

        $this->assertStringNotContainsString('120', $d['titulo_publico']);
        $this->assertStringNotContainsString('120', $d['direccion_publica']);
        $this->assertSame('Calle Mérida, entre Calle A y Calle B', $d['direccion_publica']);

        $mail = view('emails.ficha-tecnica-envio', [
            'contact' => (object) ['name' => 'Ana'], 'property' => $this->predio(true), 'd' => $d, 'message' => null,
        ])->render();
        $this->assertStringNotContainsString('Mérida 120', $mail);
    }

    public function test_con_numero_visible_si_se_desmarca(): void
    {
        $this->assertSame('Calle Mérida 120', FichaPredioData::build($this->predio(false))['direccion_publica']);
    }

    public function test_cifras_cuadran_con_la_ficha_oficial_de_seduvi(): void
    {
        $d = FichaPredioData::build($this->predio());

        $this->assertEquals(1056, $d['construible']);   // 330 × 0.80 × 4
        $this->assertSame(7, $d['viviendas']);          // Norma 11: 330/50 = 6.6 → 7
        $this->assertSame('H 4/20', $d['clave']);
        $this->assertEquals(845, $d['vendibles']);
        $this->assertEquals(121, $d['m2_por_unidad']);
        $this->assertEquals(round(12000000 / 845), $d['incidencia']);
        $this->assertEqualsWithDelta(27.5, $d['fondo'], 0.05);
        $this->assertTrue($d['fondo_aprox']);
    }

    public function test_el_pdf_no_lleva_analisis_interno(): void
    {
        $p = $this->predio();
        $html = view('properties.partials.ficha-tecnica', [
            'property' => $p, 'd' => FichaPredioData::build($p), 'folio' => 'FT-00001', 'fecha' => 'hoy',
        ])->render();

        foreach (['ROI', 'Precio de oferta sugerido', 'Negocia', 'Descarta', 'Valor residual', 'Mérida 120'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $html, "La ficha no debe mostrar: {$prohibido}");
        }
        $this->assertStringContainsString('7 departamentos', $html);
        // Servicios vacío no se afirma ni deja una fila "Por confirmar" que se ve descuidada (2026-11-29)
        $this->assertStringNotContainsString('<td>Servicios</td>', $html);
        $this->assertStringNotContainsString('red municipal', $html);
        // El % de incidencia no va en el indicador de portada (el constructor lo usaba para negociar), solo por m²
        $this->assertStringNotContainsString('% del precio de venta', $html);
    }

    public function test_libre_de_gravamen_sin_certificado_queda_por_confirmar(): void
    {
        $p = $this->predio();
        $p->developmentProfile()->update(['libre_gravamen' => true]);
        $render = fn () => view('properties.partials.ficha-tecnica', [
            'property' => $p->fresh(), 'd' => FichaPredioData::build($p->fresh()), 'folio' => 'FT-00001', 'fecha' => 'hoy',
        ])->render();

        $this->assertStringContainsString('Libre de gravamen según el propietario; certificado por confirmar', $render());

        \App\Models\Document::forceCreate(['property_id' => $p->id, 'category' => 'libertad_gravamen']);
        $this->assertStringContainsString('Libre de gravamen (certificado disponible para revisión)', $render());
    }

    public function test_sin_esquemas_no_afirma_venta_de_contado(): void
    {
        $p = $this->predio();
        $p->developmentProfile()->update(['esquemas' => null]);
        $html = view('properties.partials.ficha-tecnica', [
            'property' => $p->fresh(), 'd' => FichaPredioData::build($p->fresh()), 'folio' => 'FT-00001', 'fecha' => 'hoy',
        ])->render();
        $this->assertStringContainsString('A platicar con el propietario', $html);
    }

    public function test_calculadora_respeta_densidad(): void
    {
        $r = (new ConstructorValuationService())->calculate(
            m2Terreno: 330, cos: 0.8, cus: 3.2, pisos: 4, precioTerreno: 12000000,
            precioVentaM2: 70000, viviendasMax: 7,
        );
        $this->assertSame(7, $r['deptos_estimados']);
        $this->assertTrue($r['limitado_densidad']);
        $this->assertEqualsWithDelta(120.7, $r['m2_promedio_depto'], 0.1);
    }

    public function test_solo_ligas_de_seduvi_y_se_quita_recuadro_de_tramites(): void
    {
        $this->assertTrue(SeduviFichaPdfService::ligaValida('http://ciudadmx.cdmx.gob.mx:8080/seduvi/fichasReporte/fichaInformacion.jsp?cuentaCatastral=1'));
        $this->assertFalse(SeduviFichaPdfService::ligaValida('http://evil.example.com/seduvi/fichasReporte/x'));
        $this->assertFalse(SeduviFichaPdfService::ligaValida('http://ciudadmx.cdmx.gob.mx:8080/otra/cosa'));
        $this->assertFalse(SeduviFichaPdfService::ligaValida(null));

        $html = '<html><head></head><body>Normatividad<iframe src="mapaReporte.jsp"></iframe>'
              . '<iframe frameborder="0" src="http://x:9080/tramitesSiteF/tramites.jsp?c=1"></iframe></body></html>';
        $limpio = (new SeduviFichaPdfService())->limpiarHtml($html);
        $this->assertStringNotContainsString('tramites.jsp', $limpio);
        $this->assertStringContainsString('mapaReporte.jsp', $limpio);
        $this->assertStringContainsString('<base href="http://ciudadmx.cdmx.gob.mx:8080/seduvi/fichasReporte/">', $limpio);
    }

    public function test_circulo_de_zona_contiene_el_predio_sin_centrarse_en_el(): void
    {
        [$lat, $lng] = [19.40, -99.16]; // punto ficticio en Benito Juárez
        foreach (range(1, 300) as $semilla) {
            [$cLat, $cLng] = \App\Services\ZonaMapaService::centroDesplazado($lat, $lng, $semilla);
            $d = \App\Services\ZonaMapaService::distancia($lat, $lng, $cLat, $cLng);
            $this->assertGreaterThanOrEqual(30, $d, "semilla {$semilla}: el centro no debe caer sobre el predio");
            $this->assertLessThanOrEqual(\App\Services\ZonaMapaService::RADIO_M / 2, $d, "semilla {$semilla}: el predio debe quedar dentro del círculo con holgura");
        }
        // Misma propiedad → mismo círculo siempre (si cambiara, comparando dos fichas se triangularía el predio)
        $this->assertSame(
            \App\Services\ZonaMapaService::centroDesplazado($lat, $lng, 42),
            \App\Services\ZonaMapaService::centroDesplazado($lat, $lng, 42)
        );
    }
}
