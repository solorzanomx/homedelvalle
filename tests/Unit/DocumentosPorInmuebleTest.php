<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Support\ClienteInmuebles;
use App\Support\DocumentoOrigen;
use App\Support\RentalDocumentChecklist;
use Tests\TestCase;

/**
 * Documentos por inmueble y subir desde el trato (2026-11-30, docs/funcionalidades/documentos-por-inmueble.md).
 * Datos ficticios, sin base de datos (modelos en memoria).
 */
class DocumentosPorInmuebleTest extends TestCase
{
    private function doc(array $a): Document
    {
        return (new Document())->forceFill($a + ['status' => 'received']);
    }

    public function test_checklist_es_por_inmueble_no_mezcla_otros(): void
    {
        // Solo los documentos de ESE inmueble: una escritura de otro no marca ✓ (bug de antes)
        $c = collect(ClienteInmuebles::checklist(collect([$this->doc(['category' => 'escritura', 'status' => 'verified'])])))->keyBy('label');
        $this->assertSame('ok', $c['Escritura']['estado']);
        $this->assertSame('falta', $c['Predial']['estado']);
        $this->assertSame('predial', $c['Predial']['categoria']);   // la categoría con la que se sube desde el chip

        $vacio = collect(ClienteInmuebles::checklist(collect()))->keyBy('label');
        $this->assertSame('falta', $vacio['Escritura']['estado']);

        $rechazado = collect(ClienteInmuebles::checklist(collect([$this->doc(['category' => 'escritura', 'status' => 'rejected'])])))->keyBy('label');
        $this->assertSame('rechazado', $rechazado['Escritura']['estado']);
    }

    public function test_origen_en_el_trato(): void
    {
        $r = (new RentalProcess())->forceFill(['id' => 12]);
        $op = (new Operation())->forceFill(['id' => 7]);

        $this->assertNull(DocumentoOrigen::enTrato($this->doc(['rental_process_id' => 12, 'client_id' => 3]), $r));
        $this->assertSame('📁 De su ficha', DocumentoOrigen::enTrato($this->doc(['client_id' => 3]), $r));
        $this->assertSame('🏠 Del inmueble', DocumentoOrigen::enTrato($this->doc(['property_id' => 9]), null, $op));
        $this->assertNull(DocumentoOrigen::enTrato($this->doc(['operation_id' => 7]), null, $op));
        $this->assertNull(DocumentoOrigen::enTrato($this->doc(['client_id' => 3])));   // fuera de un trato no se marca
    }

    public function test_lo_permanente_de_otro_trato_sirve_en_el_siguiente(): void
    {
        $r = (new RentalProcess())->forceFill(['id' => 20]);
        // INE aprobada en la renta 13: en la renta 20 sale como de su ficha, con de dónde viene (2026-12-29)
        $this->assertSame('📁 De su ficha · Renta #13', DocumentoOrigen::enTrato($this->doc(['rental_process_id' => 13, 'client_id' => 3]), $r));
        $this->assertSame('📁 De su ficha · Trato #7', DocumentoOrigen::enTrato($this->doc(['operation_id' => 7, 'client_id' => 3]), $r));
        $this->assertContains('ine_frente', DocumentoOrigen::PERMANENTES);
        $this->assertContains('curp', DocumentoOrigen::PERMANENTES);
        // el CURP de cada parte va en su sección, no en «Otros documentos»
        $this->assertContains('curp', \App\Support\RentalDocumentChecklist::PROPIETARIO);
        $this->assertContains('curp', \App\Support\RentalDocumentChecklist::INQUILINO);
        foreach (['nomina', 'estado_cuenta', 'comprobante_domicilio', 'luz'] as $caduca) {
            $this->assertNotContains($caduca, DocumentoOrigen::PERMANENTES);
        }
        $this->assertStringContainsString("->where('status', 'verified')", file_get_contents(app_path('Support/DocumentoOrigen.php')));
    }

    public function test_agua_del_inmueble_no_se_cuela_como_domicilio_del_inquilino(): void
    {
        $this->assertNotContains('agua', DocumentoOrigen::DEL_INMUEBLE);
        $this->assertContains('ine_ambas', DocumentoOrigen::IDENTIFICACION);
    }

    public function test_co_arrendatario_tiene_su_seccion_y_su_persona(): void
    {
        $r = (new RentalProcess())->forceFill(['id' => 1, 'tenant_client_id' => 10, 'owner_client_id' => 20, 'co_tenant_client_id' => 30]);
        foreach (['tenantClient', 'ownerClient', 'coTenant', 'obligado'] as $rel) { $r->setRelation($rel, null); }   // sin base de datos
        $keys = collect(RentalDocumentChecklist::sections($r))->pluck('key')->all();
        $this->assertContains('co_tenant', $keys);

        $sec = collect(RentalDocumentChecklist::sections($r))->firstWhere('key', 'co_tenant');
        $this->assertTrue(RentalDocumentChecklist::belongs($this->doc(['client_id' => 30]), $sec, $r));
        $this->assertFalse(RentalDocumentChecklist::belongs($this->doc(['client_id' => 10]), $sec, $r));
        $this->assertSame(30, RentalDocumentChecklist::persona($sec, $r)[0]);

        $inq = collect(RentalDocumentChecklist::sections($r))->firstWhere('key', 'inquilino');
        $this->assertFalse(RentalDocumentChecklist::belongs($this->doc(['client_id' => 30]), $inq, $r));
    }

    public function test_vistas_tienen_visor_y_subir(): void
    {
        $v = fn ($f) => file_get_contents(__DIR__ . '/../../resources/views/' . $f);
        $cli = $v('clients/show.blade.php');
        $this->assertStringContainsString("@include('rentals._doc_viewer')", $cli);
        $this->assertStringContainsString("@include('documents._quick_upload')", $cli);
        $this->assertStringContainsString("@include('clients._documentos_por_inmueble')", $cli);
        $this->assertStringContainsString("'#documentos'", $cli);
        foreach (['rentals/show.blade.php', 'operations/show.blade.php'] as $f) {
            $this->assertStringContainsString("@include('documents._quick_upload')", $v($f));
            $this->assertStringContainsString('doc-falta-chip', $v($f));
        }
        // @json no aguanta arreglos con paréntesis dentro de onclick (rompía la vista): siempre json_encode
        foreach (['clients/show.blade.php', 'clients/_documentos_por_inmueble.blade.php', 'rentals/show.blade.php', 'operations/show.blade.php'] as $f) {
            $this->assertStringNotContainsString('hdvSubir(@json', $v($f));
        }
    }

    public function test_subidas_aceptan_a_todas_las_personas_del_trato(): void
    {
        $c = file_get_contents(__DIR__ . '/../../app/Http/Controllers/RentalDocumentController.php');
        $this->assertStringContainsString('$rental->co_tenant_client_id, $rental->obligado_client_id', $c);
        // 2026-12-14: además de cliente y comprador, en ventas las demás partes (PartesOperacion)
        $this->assertStringContainsString("'client_id' => ['nullable', Rule::in(array_values(array_filter(array_merge([\$operation->client_id, \$operation->secondary_client_id],", $c);
        $this->assertStringContainsString('PartesOperacion::vendedores($operation)', $c);
        $cc = file_get_contents(__DIR__ . '/../../app/Http/Controllers/ClientController.php');
        $this->assertStringContainsString('ClienteInmuebles::inmueblesPermitidos($client)', $cc);   // solo SUS inmuebles
    }
}
