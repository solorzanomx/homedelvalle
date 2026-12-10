<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Paquete de entrega para el dueño (2026-12-09). Protege: de «usted», con comisión de 5 %, valor casa vs terreno y
 * permuta; y NUNCA el análisis interno de la constructora (ROI, incidencia, oferta máxima, residual).
 */
class PaqueteEntregaTest extends TestCase
{
    public function test_el_pdf_le_habla_al_dueno_y_nunca_muestra_el_analisis_interno(): void
    {
        // _brand_data.php lee el logo de site_settings
        \Illuminate\Support\Facades\Schema::create('site_settings', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->id(); $t->string('logo_path')->nullable(); $t->string('logo_path_dark')->nullable(); $t->string('logo_type')->nullable();
            $t->string('site_name')->nullable(); $t->string('primary_color')->nullable(); $t->string('secondary_color')->nullable(); $t->timestamps();
        });
        $predio = ['colonia' => 'Del Valle Centro', 'clave' => 'H 4/20', 'niveles' => 4, 'area_libre' => 20, 'terreno' => 474, 'frente' => 15,
            'fondo' => 31.6, 'fondo_aprox' => true, 'construible' => 1517, 'construccion_existente' => 510, 'anio_existente' => 1985,
            'seduvi_fecha' => now()->toDateTimeString()];
        $html = view('pdf.paquete-entrega', [
            'p' => null, 'v' => null, 'predio' => $predio, 'dueno' => 'Persona Prueba', 'direccion' => 'Calle Ficticia 100',
            'casa' => ['bajo' => 14850000, 'medio' => 16320000, 'alto' => 17790000],
            'terreno' => ['bajo' => 20930000, 'medio' => 23000000, 'alto' => 25070000],
            'condominio' => false, 'diferencia' => 6680000, 'diferencia_pct' => 41, 'permuta_m2' => 295, 'precio_nuevo_m2' => 78000,
            'viviendas' => 9, 'mejor' => 'terreno', 'neto' => ['precio' => 23000000, 'comision' => 1150000, 'antes_isr' => 21850000],
            'fecha' => '9 de diciembre de 2026', 'folio' => 'PE-1-261209', 'asesor' => ['nombre' => 'Asesor', 'tel' => null, 'email' => 'contacto@homedelvalle.mx'],
        ])->render();

        $this->assertStringContainsString('El análisis de su propiedad', $html);          // de usted
        $this->assertStringContainsString('$6,680,000 más', $html);
        $this->assertStringContainsString('(5 %, solo si se vende)', $html);
        $this->assertStringContainsString('unos 295 m²', $html);
        $this->assertStringContainsString('Todo es confidencial', $html);
        foreach (['ROI', 'incidencia', 'Incidencia', 'oferta máxima', 'residual', 'utilidad'] as $interno) {
            $this->assertStringNotContainsString($interno, strip_tags($html), "El paquete del dueño no debe mostrar «{$interno}».");
        }
    }

    /** Condominio (Sánchez Azcona, 2026-12-09): nunca recomienda vender como terreno; avisa que se necesita a todos. */
    public function test_condominio_no_recomienda_terreno(): void
    {
        $src = file_get_contents(app_path('Support/PaqueteEntrega.php'));
        $this->assertStringContainsString("\$condominio && \$casa => 'casa'", $src);
        $this->assertStringContainsString('Requiere el acuerdo de todos los condóminos', file_get_contents(resource_path('views/pdf/paquete-entrega.blade.php')));
    }

    /** Departamento (2026-12-09): valor, 3 precios, neto con 5 %; nunca nombres de portales ni la ruta de constructora. */
    public function test_paquete_de_departamento(): void
    {
        \Illuminate\Support\Facades\Schema::create('site_settings', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->id(); $t->string('logo_path')->nullable(); $t->string('logo_path_dark')->nullable(); $t->string('logo_type')->nullable();
            $t->string('site_name')->nullable(); $t->string('primary_color')->nullable(); $t->string('secondary_color')->nullable(); $t->timestamps();
        });
        $html = view('pdf.paquete-entrega-depto', [
            'p' => null, 'v' => null, 'dueno' => 'Persona Prueba', 'direccion' => 'Calle Ficticia 100', 'colonia' => 'Narvarte Poniente',
            'valor' => ['bajo' => 4390000, 'medio' => 4680000, 'alto' => 4960000], 'm2' => 85, 'recamaras' => 2, 'banos' => 2, 'cajones' => 1,
            'posicion' => ['donde' => 'Narvarte Poniente', 'n' => 40, 'p25' => 50000, 'p50' => 54000, 'p75' => 58000, 'pm2' => 55000, 'percentil' => 55, 'frase' => 'Su precio por m² está arriba de la mitad de Narvarte Poniente'],
            'precios' => [['titulo' => 'Precio de mercado', 'publicar' => 4980000, 'cierre' => 4680000, 'plazo' => '60–120 días', 'texto' => 'Lo recomendado.', 'recomendado' => true]],
            'renta' => ['mensual' => 22000, 'bajo' => 20000, 'alto' => 24000, 'rendimiento' => 5.6],
            'neto' => ['precio' => 4680000, 'comision' => 234000, 'antes_isr' => 4450000],
            'fecha' => '9 de diciembre de 2026', 'folio' => 'PE-1-261209', 'asesor' => ['nombre' => 'Asesor', 'tel' => null, 'email' => 'contacto@homedelvalle.mx'],
        ])->render();
        $texto = strip_tags($html);
        $this->assertStringContainsString('El análisis de su departamento', $texto);
        $this->assertStringContainsString('(5 %, solo si se vende)', $texto);
        $this->assertStringContainsString('22,000 al mes', $texto);
        $this->assertStringContainsString('Recomendado', $texto);
        foreach (['Inmuebles24', 'Lamudi', 'Propiedades.com', 'Vivanuncios', 'constructora', 'permuta'] as $x) {
            $this->assertStringNotContainsString($x, $texto);
        }
    }
}
