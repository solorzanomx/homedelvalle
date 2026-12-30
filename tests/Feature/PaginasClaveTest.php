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

    /** 2026-12-30: la escritura del aval «no se subía» y nadie veía por qué. */
    public function test_el_motivo_de_una_subida_rechazada_sale_en_espanol(): void
    {
        $bolsa = fn (array $m) => (new \Illuminate\Support\ViewErrorBag())->put('default', new \Illuminate\Support\MessageBag($m));
        $this->assertStringContainsString('pesa más de 10 MB', \App\Support\SubirVarios::motivo($bolsa(['files.0' => ['The files.0 field must not be greater than 10240 kilobytes.']])));
        $this->assertStringContainsString('formato', \App\Support\SubirVarios::motivo($bolsa(['file' => ['The file field must be a file of type: pdf, jpg.']])));
        $this->assertNull(\App\Support\SubirVarios::motivo($bolsa(['label' => ['The label field is required.']])));
        $this->assertStringContainsString('$errors->any()', file_get_contents(resource_path('views/layouts/app-sidebar.blade.php')));
        $js = file_get_contents(public_path('js/paginas-clave.js'));
        $this->assertStringContainsString('_hdvRevisando', $js, 'no se envía mientras se revisa el PDF');
    }

    public function test_un_archivo_mas_grande_que_el_servidor_regresa_con_aviso(): void
    {
        $base = rtrim(url('/'), '/');
        $r = $this->call('POST', '/rentals/1/documents', [], [], [], [
            'CONTENT_LENGTH' => 60 * 1024 * 1024 * 1024, 'HTTP_REFERER' => $base . '/rentals/1#documentos',
        ]);
        $r->assertRedirect($base . '/rentals/1?subida=grande#documentos');

        $this->call('POST', '/rentals/1/documents', [], [], [], ['CONTENT_LENGTH' => 60 * 1024 * 1024 * 1024, 'HTTP_REFERER' => 'https://otro.sitio/x'])
            ->assertStatus(413);
    }
}
