<?php

namespace Tests\Unit;

use App\Support\SubirVarios;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Varios archivos de una vez (recibos de nómina) — 2026-12-29, docs/funcionalidades/documentos-y-revision.md */
class SubirVariosTest extends TestCase
{
    public function test_toma_files_o_el_file_de_siempre(): void
    {
        $a = UploadedFile::fake()->create('oct.pdf', 10, 'application/pdf');
        $b = UploadedFile::fake()->create('nov1.pdf', 10, 'application/pdf');
        $varios = Request::create('/x', 'POST', [], [], ['files' => [$a, $b]]);
        $this->assertCount(2, SubirVarios::archivos($varios));
        $uno = Request::create('/x', 'POST', [], [], ['file' => $a]);
        $this->assertCount(1, SubirVarios::archivos($uno));
    }

    public function test_desde_el_crm_tambien_se_lee_la_nomina_con_ia(): void
    {
        foreach (['Http/Controllers/RentalDocumentController.php', 'Http/Controllers/ClientController.php'] as $f) {
            $this->assertStringContainsString('LecturaIA::alSubir(', file_get_contents(app_path($f)), $f);
        }
        $l = file_get_contents(app_path('Support/LecturaIA.php'));
        $this->assertStringContainsString('StatementDocumentAIExtractionService', $l);
        $this->assertStringContainsString('AddressDocumentAIExtractionService', $l);
        $svc = new \App\Services\StatementDocumentAIExtractionService();
        $this->assertTrue($svc->shouldExtract(new \App\Models\Document(['category' => 'nomina'])));
        [$st, $notas] = $svc->evaluate(['legible' => true, 'tipo_correcto' => true, 'titular' => 'Juan Pérez López', 'periodo_fin' => now()->toDateString()],
            'nomina', new \App\Models\Client(['name' => 'Juan Pérez López']));
        $this->assertSame('match', $st);
        $this->assertStringContainsString('Titular coincide', $notas);
        [$st] = $svc->evaluate(['legible' => true, 'tipo_correcto' => true, 'titular' => 'María Gómez Ruiz'], 'nomina', new \App\Models\Client(['name' => 'Juan Pérez López']));
        $this->assertSame('mismatch', $st);
    }

    public function test_etiqueta_numerada_solo_si_son_varios(): void
    {
        $this->assertSame('Recibo de Nómina (2 de 4)', SubirVarios::etiqueta('Recibo de Nómina', 1, 4));
        $this->assertSame('Recibo de Nómina', SubirVarios::etiqueta('Recibo de Nómina', 0, 1));
    }

    public function test_los_tres_puntos_de_subida_aceptan_varios(): void
    {
        $this->assertSame(2, substr_count(file_get_contents(app_path('Http/Controllers/RentalDocumentController.php')), 'SubirVarios::archivos($request)'));
        $this->assertStringContainsString('SubirVarios::archivos($request)', file_get_contents(app_path('Http/Controllers/ClientController.php')));
        $this->assertStringContainsString('name="files[]" multiple', file_get_contents(resource_path('views/documents/_quick_upload.blade.php')));
        $this->assertStringContainsString('+ Agregar otro', file_get_contents(resource_path('views/rentals/_doc_category.blade.php')));
        $this->assertContains('nomina', SubirVarios::VARIOS);
    }
}
