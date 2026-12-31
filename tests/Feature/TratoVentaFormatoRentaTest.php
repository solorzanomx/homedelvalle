<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * La compraventa usa el MISMO formato que el trato de renta (2026-12-30, docs/funcionalidades/trato-venta-formato-renta.md):
 * mismas piezas (franja .rr-* en hdv-ui.css + partials._trato_falta), mismas pestañas en el mismo orden.
 */
class TratoVentaFormatoRentaTest extends TestCase
{
    private function vista(string $rel): string
    {
        return file_get_contents(resource_path('views/' . $rel));
    }

    public function test_renta_y_venta_usan_la_misma_barra_y_la_misma_franja(): void
    {
        $this->assertStringContainsString("@include('partials._trato_falta'", $this->vista('rentals/show.blade.php'));
        $this->assertStringContainsString("@include('partials._trato_falta'", $this->vista('operations/_venta_encabezado.blade.php'));
        $this->assertStringContainsString('class="rr-franja"', $this->vista('operations/_venta_encabezado.blade.php'));

        // Los estilos viven en el sistema de diseño, no copiados en cada vista
        $css = file_get_contents(public_path('css/hdv-ui.css'));
        $this->assertStringContainsString('.rr-franja', $css);
        $this->assertStringContainsString('.rr-falta', $css);
        $this->assertStringNotContainsString('.rr-franja {', $this->vista('rentals/show.blade.php'));
    }

    public function test_renta_y_venta_usan_la_misma_tarjeta_de_contrato(): void
    {
        $this->assertStringContainsString("@include('contracts._tarjeta'", $this->vista('rentals/show.blade.php'));
        $this->assertStringContainsString("@include('contracts._tarjeta'", $this->vista('operations/show.blade.php'));
        $t = $this->vista('contracts/_tarjeta.blade.php');
        foreach (['Revisar y editar cláusulas', 'Word para revisión legal', 'Ya se firmó en papel', 'Firma digital', 'contracts.firmado-papel'] as $b) {
            $this->assertStringContainsString($b, $t);
        }
        $this->assertStringNotContainsString('$rental', $t, 'la tarjeta solo depende de $contract');
    }

    public function test_pestanas_de_la_venta_en_el_orden_de_renta(): void
    {
        $v = $this->vista('operations/show.blade.php');
        $ini = strpos($v, '@if($esVenta)', strpos($v, '<div class="tab-bar">'));
        $fin = strpos($v, '@else', $ini);
        $bloque = substr($v, $ini, $fin - $ini);
        preg_match_all("/switchTab\\('(\\w+)'/", $bloque, $m);
        $this->assertSame(['timeline', 'documents', 'oferta', 'contracts', 'tasks'], $m[1]);
        $this->assertStringContainsString('id="tab-oferta"', $v);
    }

    public function test_la_barra_muestra_lo_que_falta_o_listo(): void
    {
        $html = Blade::render("@include('partials._trato_falta', ['titulo' => 'Para escriturar te falta:', 'pend' => \$p, 'listo' => 'Todo listo'])",
            ['p' => [['Escritura', '#tab-documents', 'ambar', 'Falta subirla'], ['Notaría elegida', '#panel-trato', 'rojo']]]);
        $this->assertStringContainsString('Para escriturar te falta:', $html);
        $this->assertStringContainsString("switchTab('documents')", $html);
        $this->assertStringContainsString('href="#panel-trato"', $html);
        $this->assertStringContainsString('title="Falta subirla"', $html);
        $this->assertStringNotContainsString('Todo listo', $html);

        $listo = Blade::render("@include('partials._trato_falta', ['titulo' => 'X', 'pend' => [], 'listo' => '✓ Todo listo para escriturar.'])");
        $this->assertStringContainsString('rr-falta listo', $listo);

        $nada = Blade::render("@include('partials._trato_falta', ['titulo' => 'X', 'pend' => [], 'listo' => null])");
        $this->assertSame('', trim($nada));
    }
}
