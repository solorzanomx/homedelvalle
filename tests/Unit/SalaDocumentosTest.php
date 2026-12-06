<?php

namespace Tests\Unit;

use App\Support\SalaDocumentos;
use Tests\TestCase;

/** Sala de documentos de la oferta (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md). */
class SalaDocumentosTest extends TestCase
{
    public function test_solo_documentos_del_inmueble(): void
    {
        foreach (['ine_frente', 'ine_ambas', 'pasaporte', 'curp', 'rfc', 'acta_nacimiento', 'acta_matrimonio', 'estado_cuenta', 'comprobante_domicilio'] as $personal) {
            $this->assertNotContains($personal, SalaDocumentos::CATEGORIAS);
        }
        $this->assertContains('escritura', SalaDocumentos::CATEGORIAS);
        $this->assertContains('libertad_gravamen', SalaDocumentos::CATEGORIAS);
    }

    public function test_dias_habiles_sin_fin_de_semana(): void
    {
        $viernes = \Carbon\Carbon::parse('2026-12-04 10:00');   // viernes
        $this->assertSame('2026-12-07', SalaDocumentos::diasHabiles(1, $viernes)->toDateString());   // lunes
        $this->assertSame('2026-12-18', SalaDocumentos::diasHabiles(10, $viernes)->toDateString());
    }

    public function test_clausulas_solo_con_revision_digital_y_protocolo_completo(): void
    {
        $v = file_get_contents(resource_path('views/pdf/oferta-compra.blade.php'));
        $this->assertStringContainsString('@if($offer->revision_digital)', $v);
        $this->assertArrayHasKey('registro_publico', \App\Services\PurchaseOfferGeneratorService::DEFAULT_CLAUSES);
        $c = file_get_contents(app_path('Http/Controllers/OfertaSalaController.php'));
        $this->assertStringContainsString('SalaDocumentos::lista($o)', $c);
        $this->assertStringContainsString('clausulasValidadas()', file_get_contents(app_path('Http/Controllers/OperationController.php')));
    }
}
