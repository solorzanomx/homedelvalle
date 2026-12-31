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

    public function test_cotejo_de_la_captura_contra_la_persona(): void
    {
        // Datos del EJEMPLO público de la página del INE (Gómez Velázquez Margarita), nunca de un cliente: el repo es público
        $C = \App\Support\CotejoIne::class;
        $this->assertSame(['iniciales' => 'GMVLMR', 'nacimiento' => '1980-07-05', 'entidad' => '01', 'sexo' => 'M'], $C::desarmarClave('GMVLMR80070501M100'));
        $this->assertSame('GMVLMR', $C::iniciales('Gómez', 'Velázquez', 'Margarita'));
        $this->assertSame('PRLPJN', $C::iniciales('Pérez', 'López', 'Juan Carlos'));   // ficticio: primer nombre de un nombre compuesto
        $this->assertSame('SMMZER', $C::iniciales('Smith', 'Muñoz', 'Eric'));   // ficticio: la Ñ interna no cuenta (MUÑOZ → MZ), como lo arma el INE
        $this->assertSame('PXPXAN', $C::iniciales('Peña', 'Piña', 'Ana'));   // sin otra consonante interna: X
        $p = new \App\Models\Client(['first_name' => 'Margarita', 'last_name_paterno' => 'Gómez', 'last_name_materno' => 'Velázquez',
            'curp' => 'GOVM800705MCLMLR01', 'id_number' => '183657717', 'clave_elector' => 'GMVLMR80070501M100']);
        $ok = $C::cotejar(['vigente' => true, 'cic' => '183657717', 'clave_elector' => 'GMVLMR80070501M100'], $p);
        $this->assertTrue($C::corroborada($ok));
        $mal = $C::cotejar(['vigente' => true, 'cic' => '111111111', 'clave_elector' => 'GMVLMR80070501M100'], $p);
        $this->assertFalse($C::corroborada($mal));
        $this->assertContains('mal', array_column($mal, 1));
        $no = $C::cotejar(['vigente' => false], $p);
        $this->assertSame('mal', $no[0][1]);
    }

    public function test_el_cic_son_9_digitos_despues_de_idmex(): void
    {
        // Ejemplo público del INE: franja «IDMEX1836577170<<…» → CIC 183657717 (el 10.º dígito es verificador)
        $this->assertSame('183657717', VerificarIne::cic('IDMEX1836577170'));
        $this->assertSame('183657717', VerificarIne::cic('IDMEX 183657717'));
        $this->assertSame('183657717', VerificarIne::cic('1836577170'));
        $this->assertSame('183657717', VerificarIne::cic('183657717'));
        $this->assertNull(VerificarIne::cic('G12345678'));
        $this->assertSame('G12345678', VerificarIne::normalizarIdNumber('G12345678'));   // pasaporte: tal cual
        $c = new \App\Models\Client(['id_type' => 'INE', 'id_number' => 'IDMEX1836577170']);
        $this->assertSame('183657717', $c->id_number);
        // La ficha con el dígito verificador ya no sale «CIC distinto»
        $p = new \App\Models\Client(['first_name' => 'Margarita', 'last_name_paterno' => 'Gómez', 'last_name_materno' => 'Velázquez']);
        $p->setRawAttributes(['id_number' => 'IDMEX1836577170'] + $p->getAttributes());
        $this->assertSame(['CIC coincide con su INE', 'ok'], collect(\App\Support\CotejoIne::cotejar(['vigente' => true, 'cic' => '183657717'], $p))->firstWhere(0, 'CIC coincide con su INE'));
    }
}
