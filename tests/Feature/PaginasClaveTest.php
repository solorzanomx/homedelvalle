<?php

namespace Tests\Feature;

use Tests\TestCase;

/** ✂️ Solo las páginas clave: el script y sus librerías locales existen y el CRM lo carga (documentos-y-revision.md). */
class PaginasClaveTest extends TestCase
{
    public function test_el_crm_carga_el_recorte_y_sus_librerias_son_locales(): void
    {
        $this->assertStringContainsString("js/paginas-clave.js", file_get_contents(resource_path('views/layouts/app-sidebar.blade.php')));
        $js = file_get_contents(public_path('js/paginas-clave.js'));
        foreach (['/vendor/pdfjs/pdf.min.js', '/vendor/pdfjs/pdf.worker.min.js', '/vendor/jspdf/jspdf.umd.min.js'] as $f) {
            $this->assertStringContainsString($f, $js);
            $this->assertFileExists(public_path(ltrim($f, '/')));
        }
        $this->assertStringNotContainsString('cdn.jsdelivr', $js, 'el worker de pdf.js no arranca desde otro dominio');
        $this->assertStringContainsString('data-sin-paginas-clave', $js);
    }
}
