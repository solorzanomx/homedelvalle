<?php

namespace Tests\Unit;

use App\Support\VerificarIne;
use Tests\TestCase;

/** Verificación de la INE en la Lista Nominal — docs/funcionalidades/verificacion-ine.md */
class VerificarIneTest extends TestCase
{
    public function test_lee_cic_e_identificador_de_la_franja(): void
    {
        $this->assertSame(['cic' => '138252844', 'identificador' => '033366874'], VerificarIne::deFranja('IDMEX1382528441<<3904033366874'));
        $this->assertSame(['cic' => '183657717', 'identificador' => '116375842'], VerificarIne::deFranja('IDMEX 1836577170 << 0747116375842'));
        $this->assertSame('0747116375842', VerificarIne::deFranja('IDMEX1836577170<<0747116375842', 'D')['identificador']);   // modelo D: OCR completo
        $this->assertSame(['cic' => null, 'identificador' => null], VerificarIne::deFranja('ILEGIBLE'));
    }

    public function test_reglas_de_la_verificacion(): void
    {
        $this->assertArrayHasKey('verificacion_ine', \App\Models\Document::CATEGORIES);
        $this->assertArrayHasKey('aval_verificacion_ine', \App\Models\Document::CATEGORIES);
        $this->assertStringStartsWith('https://listanominal.ine.mx/', VerificarIne::URL);
        // la dueña ve solo la captura de la verificación, no la INE
        $portal = file_get_contents(app_path('Http/Controllers/Portal/PortalDocumentController.php'));
        $this->assertStringContainsString("['verificacion_ine', 'aval_verificacion_ine']", $portal);
        $this->assertStringContainsString('VerificarIne::ultima($r->tenantClient)', file_get_contents(app_path('Support/ResultadoInvestigacion.php')));
        $this->assertStringContainsString('"franja_linea1"', file_get_contents(app_path('Services/IdDocumentAIVerificationService.php')));
        // la página del INE tiene reCAPTCHA: la tarjeta solo abre la página, nunca consulta sola
        $tarjeta = file_get_contents(resource_path('views/partials/_verificar_ine.blade.php'));
        $this->assertStringContainsString('target="_blank"', $tarjeta);
        $this->assertStringNotContainsString('Http::', file_get_contents(app_path('Support/VerificarIne.php')));
    }
}
