<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\RentalProcess;
use App\Support\Contratos\CondicionesClausula;
use App\Support\Contratos\DocxSimple;
use App\Support\Contratos\PlantillaVivienda2027;
use Tests\TestCase;

/**
 * Contrato de arrendamiento «Vivienda CDMX 2027» (2026-12-27): cláusulas según el trato, sin corchetes para editar a
 * mano, numeración sin huecos y Word para la revisión legal.
 */
class ContratoVivienda2027Test extends TestCase
{
    private function trato(array $r, array $p = []): RentalProcess
    {
        $rental = new RentalProcess($r);
        $rental->setRelation('property', new Property($p + ['property_type' => 'Apartment']));
        $rental->setRelation('avales', collect());

        return $rental;
    }

    public function test_las_clausulas_aplican_segun_la_garantia_del_trato(): void
    {
        $aval = $this->trato(['guarantee_type' => 'aval_pagares', 'deposit_amount' => 20000]);
        $this->assertTrue(CondicionesClausula::aplica('garantia:aval', $aval));
        $this->assertTrue(CondicionesClausula::aplica('pagares', $aval));
        $this->assertTrue(CondicionesClausula::aplica('deposito', $aval));
        $this->assertFalse(CondicionesClausula::aplica('obligado', $aval));
        $this->assertFalse(CondicionesClausula::aplica('garantia:poliza', $aval));
        $this->assertTrue(CondicionesClausula::aplica('vivienda', $aval));
        $this->assertTrue(CondicionesClausula::aplica('', $aval));
        $this->assertFalse(CondicionesClausula::aplica('vivienda,!deposito', $aval));
        $this->assertFalse(CondicionesClausula::aplica('aval_conyuge', $aval));
        $aval->setRelation('avales', collect([new \App\Models\RentalAval(['estado_civil' => 'casado', 'regimen_matrimonial' => 'sociedad_conyugal'])]));
        $this->assertTrue(CondicionesClausula::aplica('aval_conyuge', $aval));
        $aval->setRelation('avales', collect([new \App\Models\RentalAval(['estado_civil' => 'casado', 'regimen_matrimonial' => 'separacion_bienes'])]));
        $this->assertFalse(CondicionesClausula::aplica('aval_conyuge', $aval));

        $local = $this->trato(['guarantee_type' => 'poliza_juridica'], ['property_type' => 'Commercial']);
        $this->assertTrue(CondicionesClausula::aplica('garantia:poliza', $local));
        $this->assertFalse(CondicionesClausula::aplica('vivienda', $local));
    }

    public function test_numeracion_sin_huecos(): void
    {
        $this->assertSame('PRIMERA', CondicionesClausula::ordinal(1));
        $this->assertSame('DÉCIMA', CondicionesClausula::ordinal(10));
        $this->assertSame('DÉCIMA OCTAVA', CondicionesClausula::ordinal(18));
        $this->assertSame('VIGÉSIMA', CondicionesClausula::ordinal(20));
        $this->assertSame('VIGÉSIMA OCTAVA', CondicionesClausula::ordinal(28));
        $this->assertSame('IV', CondicionesClausula::romano(4));
    }

    public function test_la_plantilla_no_trae_corchetes_ni_variables_inexistentes(): void
    {
        $conocidas = array_keys(\App\Models\ContractTemplate::DEFAULT_VARIABLES + array_flip([
            '{{propiedad_direccion_completa}}', '{{propiedad_acredita}}', '{{renta_letras}}', '{{deposito_letras}}', '{{iva_texto}}',
            '{{estacionamiento_texto}}', '{{objeto_complemento}}', '{{pagares_numero}}', '{{aval_inmueble}}', '{{aval_acredita}}',
        ]));
        // Revisión jurídica 2026-12-27: sin penas excesivas, sin la renuncia de mejoras, oposición a la tácita reconducción
        $todoTxt = implode(' ', array_column(PlantillaVivienda2027::clausulas(), 3));
        $this->assertStringNotContainsString('1% (uno por ciento) diario', $todoTxt);
        $this->assertStringNotContainsString('el triple', $todoTxt);
        $this->assertStringNotContainsString('no condicionará el pago de rentas', $todoTxt);
        $this->assertStringNotContainsString('2478', $todoTxt);
        $this->assertStringNotContainsString('2846', $todoTxt);
        $this->assertStringContainsString('2487', $todoTxt);
        $this->assertStringContainsString('no negociables', $todoTxt);
        $this->assertStringContainsString('{{fecha_firma}}', $todoTxt);
        $this->assertStringNotContainsString('{{fecha_actual}}', $todoTxt);
        $claves = array_keys(\App\Services\ContractService::variablesContrato2027(tap($this->trato([]), fn($r) => $r->setRelation('avales', collect()))));

        foreach (PlantillaVivienda2027::clausulas() as [$sec, $titulo, $aplica, $body]) {
            $this->assertStringNotContainsString('[', strip_tags($body), "«{$titulo}» trae corchetes para editar a mano");
            $this->assertStringNotContainsStringIgnoringCase('ajustar', $body);
            $this->assertStringNotContainsString('Distrito Federal', $body);
            preg_match_all('/\{\{[a-z_]+\}\}/', $body, $m);
            foreach ($m[0] as $v) {
                $this->assertContains($v, array_merge($conocidas, $claves), "«{$titulo}» usa {$v}, que nadie llena");
            }
            foreach (array_filter(explode(',', (string) $aplica)) as $c) {
                $this->assertArrayHasKey(ltrim($c, '!'), CondicionesClausula::CONDICIONES, "condición desconocida {$c}");
            }
        }
        // Rentas Justas: incremento sin «salvo pacto en contrario», prórroga, no discriminación, registro
        $todo = implode(' ', array_column(PlantillaVivienda2027::clausulas(), 3));
        $this->assertStringNotContainsString('salvo pacto en contrario', $todo);
        $this->assertStringContainsString('2448-C', $todo);
        $this->assertStringContainsString('animales de compañía', $todo);
        $this->assertStringContainsString('registro digital', $todo);
    }

    public function test_el_word_es_un_docx_valido(): void
    {
        $ruta = sys_get_temp_dir() . '/prueba-' . uniqid() . '.docx';
        (new DocxSimple())->titulo('Qué revisar')->parrafo([['Garantía: ', true], ['aval & pagarés <ok>']])
            ->html('<p>Uno <strong>dos</strong></p><p>tres</p>')->saltoDePagina()->guardar($ruta);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ruta) === true);
        $xml = $zip->getFromName('word/document.xml');
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml debe ser XML válido');
        $this->assertStringContainsString('aval &amp; pagarés &lt;ok&gt;', $xml);
        $this->assertStringContainsString('<w:b/>', $xml);
        $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
        $zip->close();
        @unlink($ruta);
    }

    public function test_armar_contrato_solo_deja_editar_campos_de_la_lista(): void
    {
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('owner.bank_clabe'));
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('aval.conyuge_nombre'));
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('rental.mantenimiento_a_cargo'));
        $this->assertNull(\App\Support\Contratos\DatosContrato::regla('owner.password'));
        $this->assertNull(\App\Support\Contratos\DatosContrato::regla('tenant.role'));
        $this->assertNull(\App\Support\Contratos\DatosContrato::regla('rental.stage'));
        $this->assertNull(\App\Support\Contratos\DatosContrato::regla('nada'));
        // Toda variable que usa la plantilla está ligada a sus campos (o se declara sin campos a propósito)
        foreach (PlantillaVivienda2027::clausulas() as [, $titulo, , $body]) {
            preg_match_all('/\{\{[a-z_]+\}\}/', $body, $m);
            foreach ($m[0] as $v) {
                $this->assertArrayHasKey($v, \App\Support\Contratos\DatosContrato::TOKENS, "«{$titulo}»: {$v} no está ligado al panel");
            }
        }
    }

    public function test_el_contrato_usa_el_nombre_legal_y_se_completa_en_el_panel(): void
    {
        // la ficha tiene un nombre corto; sus datos legales, el nombre completo (datos ficticios)
        $c = new \App\Models\Client(['name' => 'Ana Pérez', 'first_name' => 'ANA LUCÍA', 'last_name_paterno' => 'PÉREZ', 'last_name_materno' => 'GÓMEZ']);
        $this->assertSame('Ana Lucía Pérez Gómez', \App\Support\PartesOperacion::nombre($c));
        $this->assertSame('Ana Pérez', \App\Support\PartesOperacion::nombre(new \App\Models\Client(['name' => 'Ana Pérez'])));   // sin datos legales: el de la ficha
        $this->assertStringContainsString('PartesOperacion::nombre', file_get_contents(app_path('Services/ContractService.php')));
        foreach (['owner', 'tenant'] as $m) {
            $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla($m . '.first_name'));
            $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla($m . '.last_name_paterno'));
        }
        $this->assertContains('owner.first_name', \App\Support\Contratos\DatosContrato::TOKENS['{{propietario_nombre}}']);
        $this->assertSame([], \App\Support\Contratos\DatosContrato::nombreLegal('owner', new \App\Models\Client(['is_company' => true])));
    }

    public function test_sin_escritura_la_duena_declara_bajo_protesta(): void
    {
        $d = \App\Services\ContractService::declaraSinEscritura();
        $this->assertSame(' Que lo manifiesta bajo protesta de decir verdad.', $d);
        $this->assertStringNotContainsString('escritura', $d);   // nunca dice que no hay escritura
        $this->assertStringContainsString('?: self::declaraSinEscritura()', file_get_contents(app_path('Services/ContractService.php')));
    }

    public function test_la_renta_dice_si_incluye_el_mantenimiento_o_es_mas_mantenimiento(): void
    {
        $C = \App\Services\ContractService::class;
        $this->assertStringContainsString('incluye la cuota de mantenimiento del condominio, que a la fecha de firma del presente contrato es de $1,500.00 (', $C::rentaMantenimiento('arrendador', 1500));
        $this->assertStringStartsWith(', más la cuota de mantenimiento del condominio, que a la fecha de firma del presente contrato es de $1,500.00', $C::rentaMantenimiento('arrendatario', 1500));
        $this->assertStringContainsString('$______________', $C::rentaMantenimiento('arrendatario', null));   // sin monto: se llena a mano
        foreach (['arrendador', 'arrendatario'] as $quien) {
            $this->assertStringContainsString('incremento en la cuota de mantenimiento del condominio durante el período de vigencia del presente contrato, "EL ARRENDATARIO" estará obligado a cubrirlo', $C::rentaMantenimiento($quien, 1500));
        }
        $this->assertSame('', $C::rentaMantenimiento('no_aplica', 1500));
        $this->assertSame('', $C::rentaMantenimiento(null, 1500));
        $renta = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'RENTA');
        $this->assertStringContainsString('{{iva_texto}}{{renta_mantenimiento}}.', $renta[3]);
        $this->assertArrayHasKey('{{renta_mantenimiento}}', \App\Support\Contratos\DatosContrato::TOKENS);
    }

    public function test_ver_pdf_abre_el_pdf_real_y_dice_si_es_borrador(): void
    {
        $v = new \App\Models\ContractVersion(['version_number' => 3, 'es_borrador' => true]);
        $v->setRelation('contract', new \App\Models\Contract(['title' => 'Contrato de arrendamiento']));
        $this->assertSame('Contrato_de_arrendamiento-v3-BORRADOR.pdf', \App\Http\Controllers\ContractController::nombrePdf($v));
        $v->es_borrador = false;
        $v->generation_note = 'Versión para firma (Armar contrato)';
        $this->assertSame('Contrato_de_arrendamiento-v3-PARA-FIRMA.pdf', \App\Http\Controllers\ContractController::nombrePdf($v));
        // Armar contrato abre el PDF real (portada, paginado, rúbricas), no la vista previa HTML
        $vista = file_get_contents(resource_path('views/rentals/contrato.blade.php'));
        $this->assertStringContainsString("route('contracts.versions.pdf'", $vista);
        $this->assertStringNotContainsString("route('contracts.versions.preview'", $vista);
        $this->assertStringContainsString("'es_borrador' => \$borrador", file_get_contents(app_path('Services/ContractService.php')));
    }

    public function test_pagares_con_aval_y_solidarios(): void
    {
        // contrato: con aval, el aval firma los pagarés por aval y la frase de garantía se ajusta
        $pag = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'PAGARÉS')[3];
        $this->assertStringContainsString('«no a la orden»{{pagares_aval}}', $pag);
        $this->assertStringContainsString('{{pagares_garantia}}', $pag);
        $sinAval = \App\Services\ContractService::pagaresAval(new \App\Models\RentalProcess(['guarantee_type' => 'pagares']));
        $this->assertSame('', $sinAval[0]);
        $this->assertStringContainsString('no constituyen una garantía distinta ni adicional', $sinAval[1]);
        $obl = \App\Services\ContractService::pagaresAval(new \App\Models\RentalProcess(['guarantee_type' => 'obligado_pagares', 'obligado_client_id' => 9]));
        $this->assertStringContainsString('"EL OBLIGADO SOLIDARIO" firma por aval', $obl[0]);
        $this->assertStringContainsString('cláusula OBLIGADO SOLIDARIO', $obl[1]);
        // pagaré: solidariamente (nunca «mancomunadamente»), el aval registrado firma «por aval de», dirección con interior
        $vista = file_get_contents(resource_path('views/pdf/pagares.blade.php'));
        $this->assertStringContainsString('INCONDICIONAL Y SOLIDARIAMENTE', $vista);
        // moratorio del pagaré: 2% mensual (5% = 60% anual, lo reducen los jueces por usura)
        $this->assertStringContainsString('2% (DOS POR CIENTO) MENSUAL', \App\Services\PagaresGeneratorService::DEFAULT_CLAUSES['aceleracion']);
        $this->assertStringNotContainsString('CINCO POR CIENTO', \App\Services\PagaresGeneratorService::DEFAULT_CLAUSES['aceleracion']);
        $this->assertStringNotContainsString('MANCOMUNADAMENTE', $vista);
        $this->assertStringContainsString('Por aval de {{ $deudorNombre }}', $vista);
        $this->assertStringContainsString('padding: 14mm 18mm 14mm 20mm', $vista);   // zona segura (medida: 14.2 mm)
        // dos pagarés (media carta) por hoja carta para imprimir: 3 pagarés → 2 hojas carta
        $mc = new \setasign\Fpdi\Fpdi('P', 'mm', [215.9, 139.7]);
        for ($i = 0; $i < 3; $i++) {
            $mc->AddPage('P', [215.9, 139.7]);
        }
        $carta = \App\Services\PagaresGeneratorService::dosPorHojaCarta($mc->Output('S'));
        $lee = new \setasign\Fpdi\Fpdi();
        $this->assertSame(2, $lee->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($carta)));
        $tam = $lee->getTemplateSize($lee->importPage(1));
        $this->assertEqualsWithDelta(279.4, $tam['height'], 0.5);
        $svc = file_get_contents(app_path('Services/PagaresGeneratorService.php'));
        $this->assertStringContainsString('$avalReg = $rental->avales->first();', $svc);
        $this->assertStringContainsString('Frases::direccionInmueble($rental->property)', $svc);
    }

    public function test_la_ine_se_cita_por_clave_de_elector(): void
    {
        $F = \App\Support\Contratos\Frases::class;
        $this->assertSame('quien se identifica con credencial para votar expedida por el Instituto Nacional Electoral, con clave de elector GOMLCR85010109M300',
            $F::identificacion('INE', '123456789', 'gomlcr85010109m300'));
        $this->assertSame('quien se identifica con credencial para votar número 123456789', $F::identificacion('INE', '123456789', null));   // sin clave: como antes
        $this->assertSame('quien se identifica con pasaporte número G1234567', $F::identificacion('pasaporte', 'G1234567', 'X'));
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('owner.clave_elector'));
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('aval.clave_elector'));
        $this->assertContains('tenant.clave_elector', \App\Support\Contratos\DatosContrato::TOKENS['{{inquilino_generales}}']);
        $c = new \App\Models\Client(['clave_elector' => ' gomlcr 85010109m300 ']);
        $this->assertSame('GOMLCR85010109M300', $c->clave_elector);
        $this->assertStringContainsString('Frases::identificacion($idTipo, $idNum, $clave)', file_get_contents(app_path('Services/ContractService.php')));
        $this->assertStringContainsString('"clave_elector"', file_get_contents(app_path('Services/IdDocumentAIVerificationService.php')));   // la IA la lee
    }

    public function test_deslinde_de_home_del_valle(): void
    {
        $D = \App\Support\Contratos\DeslindeHdv::class;
        foreach ([\App\Support\Contratos\PlantillaVivienda2027::clausulas(), \App\Support\Contratos\PlantillaPromesa2027::clausulas()] as $cl) {
            $c = collect($cl)->first(fn($c) => $c[1] === 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE');
            $this->assertNotNull($c);
            $this->assertStringContainsString('nombre comercial de Ana Laura Monsivais Flores', $c[3]);
            $this->assertStringContainsString($D::MARCA, $c[3]);   // el candado la reconoce
            $this->assertStringContainsString('BORRADOR PARA REVISIÓN DE LA ABOGADA', $c[5]);   // va a «Qué revisar»
            $this->assertSame('intermediacion', \Illuminate\Support\Str::slug('INTERMEDIACIÓN', '_'));   // la clave que conserva la migración
        }
        $renta = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE')[3];
        $this->assertStringContainsString('no constituye garantía de solvencia', $renta);
        $this->assertSame(2, substr_count($renta, '<p>'));   // renta: solo los dos primeros párrafos (2026-12-29)
        $this->assertStringNotContainsString('{{deslinde_pagos}}', $renta);
        // el registro de contratos sale solo desde la entrada en vigor de la Ley de Rentas Justas
        $registro = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'REGISTRO DEL CONTRATO');
        $this->assertSame('vivienda,rentas_justas', $registro[2]);
        $rj = new \App\Models\RentalProcess();
        $rj->setRelation('property', new \App\Models\Property(['property_type' => 'Apartment']));
        $rj->setRelation('avales', collect());
        $this->travelTo('2027-06-18');
        $this->assertFalse(\App\Support\Contratos\CondicionesClausula::aplica('rentas_justas', $rj));
        $this->travelTo('2027-06-19');
        $this->assertTrue(\App\Support\Contratos\CondicionesClausula::aplica('rentas_justas', $rj));
        $this->travelBack();
        $r = new \App\Models\RentalProcess(['apartado_amount' => 10000, 'management_contracted' => false]);
        $this->assertSame('', $D::recibido($r));   // sin pagar, no dice nada
        $r->apartado_paid_at = now();
        $this->assertStringContainsString('$10,000.00 (DIEZ MIL PESOS', $D::recibido($r));
        $this->assertStringContainsString('directamente a "EL ARRENDADOR"', $D::pagos($r));
        $this->assertStringContainsString('contrato de administración', $D::pagos(new \App\Models\RentalProcess(['management_contracted' => true])));
        $this->assertStringContainsString('DeslindeHdv::validada()', file_get_contents(app_path('Http/Controllers/ArmarContratoController.php')));
    }

    public function test_portada_del_contrato(): void
    {
        $P = \App\Support\Contratos\PortadaContrato::class;
        $this->assertSame('PÉREZ LÓPEZ', $P::apellidos(new \App\Models\Client(['name' => 'Ana', 'last_name_paterno' => 'Pérez', 'last_name_materno' => 'López'])));
        $this->assertSame('INMOBILIARIA EJEMPLO SA DE CV', $P::apellidos(new \App\Models\Client(['name' => 'Rep', 'is_company' => true, 'company_name' => 'Inmobiliaria Ejemplo SA de CV'])));
        $this->assertSame('ANA PÉREZ', $P::apellidos(new \App\Models\Client(['name' => 'Ana Pérez'])));   // sin datos legales: nombre completo
        $this->assertSame('2027', $P::vigencia('2027-01-01', '2027-12-31'));
        $this->assertSame('2026–2027', $P::vigencia('2026-06-01', '2027-05-31'));
        $this->assertSame('55 1234 5678', $P::telefono('+52 5512345678'));
        // la vista se dibuja de verdad (un @if pegado a una palabra la tumbaba y salía el contrato sin portada)
        $html = view('pdf.contract-portada', ['d' => ['tipo' => ['CONTRATO DE', 'ARRENDAMIENTO'], 'partes' => ['PÉREZ LÓPEZ', 'RUIZ GARCÍA'],
            'vigencia' => '2027', 'calle' => 'ADOLFO PRIETO 1754', 'colonia' => 'Colonia Del Valle Sur', 'ciudad' => 'Ciudad de México',
            'control' => 'Folio CT-1  ·  Versión 2', 'asesor' => ['nombre' => 'Asesor', 'telefono' => '55 0000 0000', 'correo' => 'a@homedelvalle.mx'],
            'hdv' => ['telefono' => '55 1111 2222', 'correo' => 'contacto@homedelvalle.mx', 'web' => 'www.homedelvalle.mx'], 'logo' => '/no/existe.jpg']])->render();
        $this->assertStringContainsString('RUIZ GARCÍA', $html);
        $this->assertStringContainsString('VIGENCIA 2027', $html);
        $this->assertStringContainsString('Pocos inmuebles · Más control · Mejores resultados', $html);   // el eslogan, no «firma boutique»
        $this->assertStringNotContainsString('BOUTIQUE', mb_strtoupper($html));
        // zona segura de impresión: encabezado y pie a 14 mm del borde (medido: 16.5 / 19.2 mm de tinta)
        $svc = app(\App\Services\ContractService::class);
        $this->assertStringContainsString('padding:14mm 20mm 0 25mm', $svc->headerHtml('CT-1'));
        $this->assertStringContainsString('padding:0 20mm 14mm 25mm', $svc->footerHtml('CT-1', false, 'Aval', 2));
        $this->assertStringContainsString('RÚBRICA AVAL', $svc->footerHtml('CT-1', false, 'Aval', 2));
        $this->assertStringContainsString('->margins(32, 20, 44, 25)', file_get_contents(app_path('Services/ContractService.php')));
        $this->assertSame('Para casa habitación', $svc::subtituloUso((new \App\Models\RentalProcess)->setRelation('property', new \App\Models\Property(['property_type' => 'Apartment']))));
        // la hoja 2 ya no trae la carátula vieja, pero sí el párrafo de apertura
        $vista = file_get_contents(resource_path('views/pdf/contract.blade.php'));
        $this->assertStringNotContainsString('class="caratula-block"', $vista);
        $this->assertStringContainsString("@if(!empty(\$borrador))<div class=\"borrador\">BORRADOR</div>@endif", $vista);   // solo en revisión
        $this->assertStringNotContainsString('border-left: 2.5px', $vista);
        // líneas divisorias en el azul del logo (los títulos siguen en marino)
        $this->assertStringContainsString('border-bottom: .75pt solid #2588C6', $vista);
        $this->assertStringContainsString('0.75pt solid #2588C6', $svc->headerHtml('CT-1'));
        // firma al calce y rúbrica en cada hoja (las rúbricas van al pie, nunca «al margen» en las plantillas 2027)
        $firmaRenta = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[0] === 'firma')[3];
        $this->assertStringContainsString('lo firman al calce y lo rubrican en cada una de sus hojas', $firmaRenta);
        $firmaVenta = collect(\App\Support\Contratos\PlantillaPromesa2027::clausulas())->first(fn($c) => $c[0] === 'firma')[3];
        $this->assertStringNotContainsString('al margen', $firmaVenta);
        $this->assertStringContainsString('que celebran, por una parte', $vista);
        $this->assertStringContainsString('$this->conPortada($contract,', file_get_contents(app_path('Services/ContractService.php')));
    }

    public function test_plantilla_por_caso_de_garantia(): void
    {
        $P = \App\Support\Contratos\PlantillaPorCaso::class;
        $this->assertSame('RENTA', $P::sinNumero('SEGUNDA.- RENTA'));
        $this->assertSame('MANTENIMIENTO Y PREDIAL', $P::sinNumero('DÉCIMA PRIMERA.- MANTENIMIENTO Y PREDIAL'));
        $this->assertSame('DE "EL ARRENDADOR"', $P::sinNumero('IV.- DE "EL ARRENDADOR"'));
        $this->assertSame('MANTENIMIENTO Y PREDIAL', $P::sinNumero('MANTENIMIENTO Y PREDIAL'));
        $this->assertStringEndsWith('· Aval + Pagarés', $P::nombre('aval_pagares'));
        $src = file_get_contents(app_path('Support/Contratos/PlantillaPorCaso.php'));
        $this->assertStringContainsString("where('section', '!=', 'caratula')", $src);   // la carátula lleva nombres: nunca a la plantilla
        $this->assertStringContainsString('PlantillaPorCaso::de($this->r->guarantee_type)', file_get_contents(app_path('Support/Contratos/FuenteRenta.php')));
        $this->assertStringContainsString('datosEscritos($contrato, $rental)', file_get_contents(app_path('Http/Controllers/ArmarContratoController.php')));
    }

    public function test_la_clausula_de_mejoras_tiene_la_redaccion_nueva(): void
    {
        $c = collect(\App\Support\Contratos\PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'MEJORAS');
        $this->assertStringStartsWith('<p>Todas las mejoras, modificaciones y adaptaciones', $c[3]);
        $this->assertStringContainsString('conforme al inventario escrito y fotográfico', $c[3]);
        $this->assertStringNotContainsString('«', $c[3]);   // comillas iguales al resto del contrato
        $m = file_get_contents(database_path('migrations/2026_12_28_180000_clausula_mejoras_nueva_redaccion.php'));
        $this->assertStringContainsString("->where('body', self::ANTES)", $m);   // solo lo no editado a mano
    }

    public function test_el_estacionamiento_dice_donde_estan_los_cajones(): void
    {
        $C = \App\Services\ContractService::class;
        $this->assertSame(', ubicados en sótano 4, marcados con el número A-201,', $C::ubicacionCajones('sótano 4, marcados con el número A-201', 2));
        $this->assertSame(', ubicado en sótano 4 marcado con el número A-201,', $C::ubicacionCajones('Está ubicado en sótano 4 marcado con el número A-201.', 1));
        $this->assertSame('', $C::ubicacionCajones('  ', 1));
        $this->assertContains('property.parking_ubicacion', \App\Support\Contratos\DatosContrato::TOKENS['{{estacionamiento_texto}}']);
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('property.parking_ubicacion'));
        $this->assertContains('parking_ubicacion', (new \App\Models\Property)->getFillable());
    }

    public function test_la_direccion_del_inmueble_lleva_el_numero_interior(): void
    {
        $F = \App\Support\Contratos\Frases::class;
        $p = new \App\Models\Property(['address' => 'Pilares 1104', 'interior_number' => '302', 'colony' => 'Del Valle Sur', 'city' => 'CDMX', 'zipcode' => '03104']);
        $this->assertSame('Pilares 1104, interior 302, colonia Del Valle Sur, Ciudad de México, C.P. 03104', $F::direccionInmueble($p));
        $this->assertSame('Pilares 1104, Depto. 4', $F::calleConInterior(new \App\Models\Property(['address' => 'Pilares 1104', 'interior_number' => 'Depto. 4'])));
        // ya escrito en la calle: no se repite
        $this->assertSame('Pilares 1104 Int. 302', $F::calleConInterior(new \App\Models\Property(['address' => 'Pilares 1104 Int. 302', 'interior_number' => '302'])));
        $this->assertSame('Pilares 1104', $F::calleConInterior(new \App\Models\Property(['address' => 'Pilares 1104'])));
        $this->assertContains('property.interior_number', \App\Support\Contratos\DatosContrato::TOKENS['{{propiedad_direccion_completa}}']);
        $this->assertNotNull(\App\Support\Contratos\DatosContrato::regla('property.interior_number'));
        $this->assertStringContainsString('Frases::calleConInterior($p)', file_get_contents(app_path('Services/ContractService.php')));
    }

    public function test_la_vista_previa_marca_lo_que_viene_del_trato_y_lo_que_falta(): void
    {
        $html = \App\Support\Contratos\VistaPreviaContrato::marcar('<p>Que es persona física{{propietario_generales}}. CLABE{{pago_cuenta}}. Fecha {{fecha_firma}}. {{aval_domicilio}}</p>', [
            '{{propietario_generales}}' => ', de nacionalidad mexicana, mayor de edad',
            '{{pago_cuenta}}' => ' a la cuenta 012',
            '{{fecha_firma}}' => '____ de ____',
            '{{aval_domicilio}}' => '',
        ]);
        $this->assertStringContainsString('física, <mark class="cv-tok" data-campos="owner.nationality', $html);
        $this->assertStringContainsString('cv-mano', $html);
        $this->assertStringContainsString('falta: domicilio del aval', $html);
        $this->assertStringContainsString('data-campos="aval.domicilio"', $html);
    }

    public function test_la_promesa_no_trae_corchetes_y_sus_condiciones_existen(): void
    {
        $f = new \ReflectionClass(\App\Support\Contratos\FuenteVenta::class);
        $conocidas = ['{{vendedores_texto}}', '{{compradores_texto}}', '{{apoderado_texto}}', '{{vendedor_conyuges_texto}}', '{{propiedad_direccion_completa}}',
            '{{propiedad_acredita}}', '{{precio_promesa}}', '{{pagos_texto}}', '{{cuenta_vendedor}}', '{{cuenta_clabe}}', '{{notaria_texto}}',
            '{{fecha_limite_escrituracion}}', '{{pena_texto}}', '{{gastos_texto}}', '{{plazo_credito}}', '{{credito_tipo}}', '{{contactos_texto}}', '{{fecha_firma}}',
            '{{situacion_gravamen}}', '{{momento_posesion}}', '{{oferta_texto}}', '{{credito_infonavit_texto}}'];
        $fuente = file_get_contents($f->getFileName());
        foreach (\App\Support\Contratos\PlantillaPromesa2027::clausulas() as [, $titulo, $aplica, $body]) {
            $this->assertStringNotContainsString('[', strip_tags($body), "«{$titulo}» trae corchetes");
            $this->assertStringNotContainsString('CONFIRMAR', $body);
            preg_match_all('/\{\{[a-z_]+\}\}/', $body, $m);
            foreach ($m[0] as $v) {
                $this->assertContains($v, $conocidas, "«{$titulo}» usa {$v}, que nadie llena");
                $this->assertStringContainsString("'{$v}' =>", $fuente, "{$v} no está en FuenteVenta::variables");
            }
            foreach (array_filter(explode(',', (string) $aplica)) as $c) {
                $this->assertArrayHasKey(ltrim($c, '!'), CondicionesClausula::CONDICIONES, "condición desconocida {$c}");
            }
        }
        $todo = implode(' ', array_column(\App\Support\Contratos\PlantillaPromesa2027::clausulas(), 3));
        $this->assertStringNotContainsString('persona física o moral que ésta designe', $todo);
        $this->assertStringNotContainsString('Código de Comercio', $todo);
        $this->assertStringContainsString('no recibe pagos del precio', $todo);
    }

    /** Compra con crédito Infonavit (2026-12-30): cláusulas propias, borrador con candado, sin pisar la cláusula general. */
    public function test_la_promesa_trae_las_clausulas_de_infonavit_como_borrador(): void
    {
        $cl = collect(\App\Support\Contratos\PlantillaPromesa2027::clausulas())->keyBy(1);
        foreach (['CRÉDITO DEL INFONAVIT', 'AVALÚO Y DICTAMEN TÉCNICO', 'TRÁMITE DEL CRÉDITO INFONAVIT', 'DOCUMENTOS Y CUENTA DEL VENDEDOR'] as $t) {
            $this->assertSame('credito_infonavit', $cl[$t][2], "{$t} solo con crédito Infonavit");
        }
        // Con Infonavit no salen la cláusula general de crédito ni la de cuenta (las reemplazan las propias)
        $this->assertSame('credito,!credito_infonavit', $cl['CRÉDITO'][2]);
        $this->assertSame('infonavit,!credito_infonavit', $cl['CUENTA PARA EL CRÉDITO'][2]);
        $this->assertSame('hipoteca', $cl['INMUEBLE CON HIPOTECA'][2]);
        $this->assertSame('jornada_notarial', $cl['ESCRITURACIÓN EN JORNADA NOTARIAL'][2]);
        // Continuidad con la carta oferta aceptada: antecedente y SOLO los dos casos de devolución sin pena de la carta
        $this->assertSame('oferta_aceptada', $cl['ANTECEDENTE: CARTA OFERTA ACEPTADA'][2]);
        $this->assertStringContainsString('{{oferta_texto}}', $cl['ANTECEDENTE: CARTA OFERTA ACEPTADA'][3]);
        $this->assertSame('credito_infonavit', $cl['TERMINACIÓN SIN PENA'][2]);
        $this->assertStringContainsString('impedimento jurídico', $cl['TERMINACIÓN SIN PENA'][3]);
        $this->assertStringContainsString('no dará derecho a la terminación sin pena', $cl['TERMINACIÓN SIN PENA'][3]);
        // Decisión de Alejandro: con Infonavit hay pena si no se cumple; el crédito no es condición ni el avalúo bajo da salida
        $this->assertStringContainsString('no es condición', $cl['TRÁMITE DEL CRÉDITO INFONAVIT'][3]);
        $this->assertStringNotContainsString('sin pena', $cl['TRÁMITE DEL CRÉDITO INFONAVIT'][3]);
        $this->assertStringNotContainsString('sin pena', $cl['AVALÚO Y DICTAMEN TÉCNICO'][3]);

        // La marca del candado solo está en cláusulas de Infonavit
        $conMarca = $cl->filter(fn($c) => str_contains($c[3], \App\Support\Contratos\PromesaInfonavit::MARCA))->pluck(2)->unique()->values()->all();
        $this->assertSame(['credito_infonavit'], $conMarca);

        // Posesión y gravamen salen de la operación; sin efectivo; la pena no aplica en las terminaciones sin pena
        $this->assertStringContainsString('{{momento_posesion}}', $cl['PROPIEDAD Y POSESIÓN'][3]);
        $this->assertStringContainsString('{{momento_posesion}}', $cl['ENTREGA DEL INMUEBLE'][3]);
        $this->assertStringContainsString('{{situacion_gravamen}}', $cl['DECLARA "EL PROMITENTE VENDEDOR"'][3]);
        $this->assertStringContainsString('Ningún pago del precio se hará en efectivo', $cl['PRECIO Y FORMA DE PAGO'][3]);
        $this->assertStringContainsString('causas sin pena', $cl['INCUMPLIMIENTO'][3]);
    }

    /** La primera versión de un contrato siempre es borrador (2026-12-30): si salía limpia, se saltaba los candados de la abogada. */
    public function test_la_primera_version_siempre_es_borrador(): void
    {
        $armar = file_get_contents(app_path('Http/Controllers/ArmarContratoController.php'));
        $this->assertStringContainsString("generateVersion(\$contrato, 'Borrador de revisión (Armar promesa)', true)", $armar);
        $auto = file_get_contents(app_path('Http/Controllers/ContractController.php'));
        $this->assertStringContainsString("generateVersion(\$contract, 'Borrador de revisión', true)", $auto);
    }
}
