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

    public function test_rubricas_en_todas_menos_la_ultima(): void
    {
        $hoja = function (int $n): string {
            $p = new \setasign\Fpdi\Fpdi();
            for ($i = 0; $i < $n; $i++) {
                $p->AddPage('P', [215.9, 279.4]);
            }

            return $p->Output('S');
        };
        $una = $hoja(1);
        $this->assertSame($una, PdfMarco::rubricarMenosUltima($una, ['Arrendador', 'Arrendatario']));   // una hoja: sin rúbricas
        $tres = PdfMarco::rubricarMenosUltima($hoja(3), ['Arrendador', 'Arrendatario']);
        // el texto vive en los streams comprimidos de cada hoja: se descomprimen y se cuenta
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $tres, $m);
        $texto = implode("\n", array_map(fn($x) => @gzuncompress($x) ?: $x, $m[1]));
        $this->assertSame(2, substr_count($texto, 'BRICA ARRENDADOR'));   // hojas 1 y 2, no la 3 (la de firmas)
    }

    public function test_borrar_y_regenerar_y_pestanas_recordadas(): void
    {
        $show = file_get_contents(resource_path('views/rentals/show.blade.php'));
        $this->assertStringContainsString("route('rentals.inventario-entrega.pdf', [\$rental->id, 'documento' => \$doc->id])", $show);   // cada renglón abre SU inventario
        $this->assertGreaterThanOrEqual(2, substr_count($show, "route('documents.destroy', \$doc->id)"));   // borrar pagarés e inventarios
        foreach (['rentals/show', 'operations/show'] as $v) {
            $this->assertStringContainsString("var HDV_TAB_KEY = 'hdv-tab:' + location.pathname;", file_get_contents(resource_path("views/{$v}.blade.php")), $v);
        }
        $this->assertStringContainsString("storage_path('app') . '/'", file_get_contents(app_path('Http/Controllers/RentalDocumentController.php')));   // borra el PDF de ruta absoluta
    }

    public function test_los_documentos_usan_el_marco(): void
    {
        foreach (['Services/InventarioEntregaGeneratorService.php', 'Services/InventarioFotograficoService.php'] as $f) {
            $src = file_get_contents(app_path($f));
            $this->assertStringContainsString('PdfMarco::MARGENES', $src, $f);
            $this->assertStringContainsString('Frases::direccionInmueble($rental->property)', $src, $f);   // con número interior
            $this->assertStringContainsString('PdfMarco::rubricarMenosUltima(', $src, $f);   // la hoja de firmas no lleva rúbricas
        }
        $this->assertStringContainsString('PdfMarco::encabezado(', file_get_contents(app_path('Services/ContractService.php')));
        $this->assertStringNotContainsString('<div class="page-header-inner">', file_get_contents(resource_path('views/pdf/inventario-entrega.blade.php')));
        $this->assertStringNotContainsString('<div class="doc-hd">', file_get_contents(resource_path('views/pdf/inventario-fotografico.blade.php')));
    }
}
