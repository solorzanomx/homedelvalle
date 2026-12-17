<?php

namespace Tests\Feature;

use Tests\TestCase;

/** OV-00033 (2026-12-17): el precio autorizado no llegaba al PDF y un comparable repetido en el mismo portal pesaba doble. */
class OpinionValorPrecioAutorizadoTest extends TestCase
{
    public function test_pdf_y_repetidos(): void
    {
        $d = file_get_contents(resource_path('views/admin/valuations/_pdf_datos.php'));
        $this->assertStringContainsString('$valuation->final_price', $d);                 // portada, rango y recomendación
        $this->assertStringContainsString("price_override_notes", $d);                    // la recomendación de la IA se reemplaza
        $r = file_get_contents(app_path('Support/OpinionValorReporte.php'));
        $this->assertStringContainsString("\$precios[\$i]['recomendado'] = true", $r);    // la opción más cercana al autorizado
        $p = file_get_contents(app_path('Services/Market/PrecioMercado.php'));
        $this->assertStringContainsString('(int) $b->age_years === (int) $c->age_years', $p);   // mismo portal, mismo depa = repetido
    }
}
