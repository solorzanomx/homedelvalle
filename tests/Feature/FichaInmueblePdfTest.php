<?php

namespace Tests\Feature;

use App\Support\FichaInmuebleData;
use Tests\TestCase;

/** Ficha del inmueble en PDF (2026-11-29, docs/funcionalidades/ficha-inmueble-pdf.md). Datos ficticios. */
class FichaInmueblePdfTest extends TestCase
{
    public function test_nunca_muestra_el_numero_exterior(): void
    {
        foreach ([
            'calle ejemplo 120 int 3' => 'Calle Ejemplo',
            'Av. Siempre Viva #742' => 'Av. Siempre Viva',
            'Calle Mérida No. 120, Roma' => 'Calle Mérida',
            'PROLONGACIÓN UNO 45-B' => 'Prolongación Uno',
        ] as $entrada => $esperado) {
            $calle = FichaInmuebleData::calleSinNumero($entrada);
            $this->assertSame($esperado, $calle, $entrada);
            $this->assertDoesNotMatchRegularExpression('/\d/', (string) $calle);
        }
        $this->assertNull(FichaInmuebleData::calleSinNumero('120'));
    }

    public function test_mayusculas_y_ciudad(): void
    {
        $this->assertSame('Del Valle Centro', FichaInmuebleData::bonito('del valle centro'));
        $this->assertSame('Narvarte Poniente', FichaInmuebleData::bonito('Narvarte Poniente'));   // bien capturado: no se toca
        $this->assertSame('Ciudad de México', FichaInmuebleData::ciudad('mexico'));
        $this->assertSame('Ciudad de México', FichaInmuebleData::ciudad('CDMX'));
    }

    public function test_plantilla_no_usa_la_direccion_completa_y_registro_de_marca(): void
    {
        $tpl = file_get_contents(resource_path('views/pdf/ficha-inmueble.blade.php'));
        $this->assertStringNotContainsString('->address', $tpl);         // todo sale de FichaInmuebleData (calle sin número)
        $this->assertStringContainsString('_brand_data.php', $tpl);
        $this->assertArrayHasKey('ficha_inmueble', config('document_registry'));
        $ctrl = file_get_contents(app_path('Http/Controllers/PropertyFichaController.php'));
        $this->assertStringContainsString('pdf.ficha-inmueble', $ctrl);
        $this->assertStringNotContainsString('properties.partials.ficha', $ctrl);
    }
}
