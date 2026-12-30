<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalProcess;
use App\Support\FirmaDocumento;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** ✍️ Firma híbrida del Inventario de Entrega: a mano (se sube) o electrónica en el Portal (2026-12-30). Datos ficticios. */
class FirmaDocumentoTest extends TestCase
{
    private const SIN = [\App\Http\Middleware\CheckViewerRole::class, \App\Http\Middleware\DosPasosObligatorio::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['rental_processes', 'documents', 'clients', 'notifications'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('rental_processes', fn (Blueprint $t) => [$t->id(), $t->string('stage')->nullable(), $t->unsignedBigInteger('owner_client_id')->nullable(), $t->unsignedBigInteger('tenant_client_id')->nullable(),
            $t->unsignedBigInteger('broker_id')->nullable(), $t->unsignedBigInteger('user_id')->nullable(), $t->timestamps()]);
        Schema::create('clients', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('first_name')->nullable(), $t->string('last_name_paterno')->nullable(), $t->string('last_name_materno')->nullable(), $t->timestamps()]);
        Schema::create('notifications', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id'), $t->string('type')->nullable(), $t->string('title')->nullable(), $t->text('body')->nullable(), $t->json('data')->nullable(), $t->timestamp('read_at')->nullable(), $t->timestamps()]);
        Schema::create('documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('rental_process_id')->nullable(), $t->unsignedBigInteger('client_id')->nullable(), $t->unsignedBigInteger('uploaded_by')->nullable(),
            $t->string('category')->nullable(), $t->string('label')->nullable(), $t->string('file_path')->nullable(), $t->string('file_name')->nullable(), $t->string('mime_type')->nullable(),
            $t->unsignedBigInteger('file_size')->nullable(), $t->string('status')->nullable(), $t->timestamps()]);
        (require database_path('migrations/2026_12_30_180000_firma_de_documentos.php'))->up();
    }

    private function trato(): array
    {
        Storage::fake('local');
        $duena = Client::forceCreate(['name' => 'Dueña Ficticia', 'first_name' => 'María', 'last_name_paterno' => 'Pérez', 'last_name_materno' => 'López']);
        $inq = Client::forceCreate(['name' => 'Inquilino Ficticio']);
        $r = RentalProcess::create(['stage' => 'entrega', 'owner_client_id' => $duena->id, 'tenant_client_id' => $inq->id, 'user_id' => 1]);
        Storage::disk('local')->put('inv/inventario.pdf', '%PDF-1.4 ficticio');
        $doc = Document::create(['rental_process_id' => $r->id, 'category' => 'inventario_entrega', 'label' => 'Inventario de Entrega', 'file_path' => 'inv/inventario.pdf', 'status' => 'verified']);

        return [$r, $doc, $duena, $inq];
    }

    public function test_a_mano_se_sube_el_escaneo_y_queda_firmado(): void
    {
        [$r, $doc] = $this->trato();
        $admin = new \App\Models\User(['name' => 'Ana', 'role' => 'admin']);
        $admin->id = 1;
        $this->actingAs($admin)->withoutMiddleware(self::SIN)->post(route('rentals.inventario-entrega.firma', [$r, $doc]), [
            'accion' => 'papel', 'archivo' => UploadedFile::fake()->create('inventario firmado.pdf', 500, 'application/pdf'), 'fecha_firma' => today()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('papel', $doc->firma_metodo);
        $this->assertNotNull($doc->firmado_at);
        Storage::disk('local')->assertExists($doc->firmado_path);
        $this->actingAs($admin)->withoutMiddleware(self::SIN)->get(route('rentals.inventario-entrega.firmado', [$r, $doc]))->assertOk();

        // ↺ quitar borra el escaneo y vuelve a «sin firmar»
        $path = $doc->firmado_path;
        $this->actingAs($admin)->withoutMiddleware(self::SIN)->post(route('rentals.inventario-entrega.firma', [$r, $doc]), ['accion' => 'quitar']);
        $this->assertNull($doc->fresh()->firma_metodo);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_en_el_portal_firma_cada_parte_con_su_nombre_y_huella_del_pdf(): void
    {
        [$r, $doc, $duena, $inq] = $this->trato();
        FirmaDocumento::pedirEnPortal($doc);
        $r->load('documents', 'ownerClient', 'tenantClient');
        $this->assertCount(1, FirmaDocumento::pendientesDe($r, 'inquilino'));

        $this->assertFalse(FirmaDocumento::nombreCoincide('Otra Persona', $duena));
        $this->assertTrue(FirmaDocumento::nombreCoincide('maria perez lopez', $duena), 'sin acentos ni mayúsculas');

        $doc = $doc->fresh();
        $doc->setRelation('rentalProcess', $r);
        $req = Request::create('/', 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.7', 'HTTP_USER_AGENT' => 'Prueba']);
        $this->assertFalse(FirmaDocumento::firmarEnPortal($doc, 'inquilino', $inq, 'Inquilino Ficticio', $req));
        $this->assertNull($doc->fresh()->firmado_at, 'falta la dueña');
        $this->assertSame(hash('sha256', '%PDF-1.4 ficticio'), $doc->fresh()->firmas['inquilino']['sha256']);
        $this->assertSame('203.0.113.7', $doc->fresh()->firmas['inquilino']['ip']);

        $r->load('documents');
        $this->assertCount(0, FirmaDocumento::pendientesDe($r, 'inquilino'));
        $this->assertCount(1, FirmaDocumento::pendientesDe($r, 'propietario'));

        $doc = $doc->fresh();
        $doc->setRelation('rentalProcess', $r);
        $this->assertTrue(FirmaDocumento::firmarEnPortal($doc, 'propietario', $duena, 'María Pérez López', $req));
        $this->assertNotNull($doc->fresh()->firmado_at);
        $this->assertSame(2, \App\Models\Notification::count(), 'aviso al asesor por cada firma');
    }

    public function test_el_portal_solo_deja_firmar_a_las_partes(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/Portal/PortalRentalController.php'));
        $this->assertStringContainsString("abort_unless(\$rol, 403", $c);
        $this->assertStringContainsString("->where('firma_metodo', 'portal')", $c, 'solo documentos que el asesor mandó a firmar en el Portal');
        $this->assertStringContainsString('nombreCoincide', $c);
    }
}
