<?php

namespace Tests\Unit;

use App\Support\PdfMarco;
use Tests\TestCase;

/** Encabezado y pie de impresión comunes (contrato, inventarios) — 2026-12-29 */
class PdfMarcoTest extends TestCase
{
    public function test_marco_de_impresion_con_zona_segura(): void
    {
        $this->assertSame([32, 20, 44, 25], PdfMarco::MARGENES);
        $enc = PdfMarco::encabezado('Inventario de entrega', 'INV-00013');
        $this->assertStringContainsString('padding:14mm 20mm 0 25mm', $enc);
        $this->assertStringContainsString('0.75pt solid #2588C6', $enc);   // línea del azul del logo, sin barra de color
        $this->assertStringNotContainsString('background', $enc);
        $pie = PdfMarco::pie('INV-00013', ['Arrendador', 'Arrendatario', null]);
        $this->assertStringContainsString('padding:0 20mm 14mm 25mm', $pie);
        $this->assertSame(2, substr_count($pie, 'RÚBRICA'));
        $this->assertStringContainsString('class="pageNumber"', $pie);
    }

    public function test_los_documentos_usan_el_marco(): void
    {
        foreach (['Services/InventarioEntregaGeneratorService.php', 'Services/InventarioFotograficoService.php'] as $f) {
            $src = file_get_contents(app_path($f));
            $this->assertStringContainsString('PdfMarco::MARGENES', $src, $f);
            $this->assertStringContainsString('Frases::direccionInmueble($rental->property)', $src, $f);   // con número interior
        }
        $this->assertStringContainsString('PdfMarco::encabezado(', file_get_contents(app_path('Services/ContractService.php')));
        $this->assertStringNotContainsString('<div class="page-header-inner">', file_get_contents(resource_path('views/pdf/inventario-entrega.blade.php')));
        $this->assertStringNotContainsString('<div class="doc-hd">', file_get_contents(resource_path('views/pdf/inventario-fotografico.blade.php')));
    }
}
