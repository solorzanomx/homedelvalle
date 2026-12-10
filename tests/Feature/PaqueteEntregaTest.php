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
}
