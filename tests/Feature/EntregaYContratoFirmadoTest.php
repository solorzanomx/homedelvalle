<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractVersion;
use App\Models\RentalProcess;
use App\Support\RentaResumen;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 🔑 Entrega de llaves con días de gracia y 📎 contrato firmado en papel (2026-12-30, trato-renta-pendientes-y-cobros.md). */
class EntregaYContratoFirmadoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['rental_processes', 'contracts', 'contract_versions', 'rental_cobros', 'documents'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('rental_processes', fn (Blueprint $t) => [$t->id(), $t->string('stage')->nullable(), $t->date('lease_start_date')->nullable(), $t->date('lease_end_date')->nullable(), $t->timestamps()]);
        Schema::create('contracts', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('rental_process_id')->nullable(), $t->unsignedBigInteger('operation_id')->nullable(),
            $t->unsignedBigInteger('current_version_id')->nullable(), $t->unsignedBigInteger('final_version_id')->nullable(), $t->string('type')->default('rental'), $t->string('title')->nullable(),
            $t->string('pdf_path')->nullable(), $t->string('source')->default('generated'), $t->string('signature_status')->default('unsigned'), $t->json('signature_data')->nullable(),
            $t->timestamp('signed_at')->nullable(), $t->unsignedBigInteger('signed_by')->nullable(), $t->timestamps()]);
        Schema::create('contract_versions', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('contract_id'), $t->unsignedInteger('version_number')->default(1),
            $t->string('signature_status')->default('unsigned'), $t->json('signature_data')->nullable(), $t->timestamp('signed_at')->nullable(), $t->unsignedBigInteger('signed_by')->nullable(), $t->timestamps()]);
        Schema::create('rental_cobros', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('rental_process_id'), $t->string('concepto'), $t->decimal('monto', 12, 2), $t->date('fecha'),
            $t->string('metodo')->nullable(), $t->string('recibe')->nullable(), $t->string('nota')->nullable(), $t->unsignedBigInteger('document_id')->nullable(), $t->unsignedBigInteger('registered_by')->nullable(), $t->timestamps()]);
        Schema::create('documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('rental_process_id')->nullable(), $t->unsignedBigInteger('client_id')->nullable(), $t->unsignedBigInteger('uploaded_by')->nullable(),
            $t->string('category')->nullable(), $t->string('label')->nullable(), $t->string('file_path')->nullable(), $t->string('file_name')->nullable(), $t->string('mime_type')->nullable(),
            $t->unsignedBigInteger('file_size')->nullable(), $t->string('status')->nullable(), $t->timestamps()]);
        (require database_path('migrations/2026_12_30_160000_entrega_y_contrato_firmado_en_papel.php'))->up();
        (require database_path('migrations/2026_12_30_170000_comprobante_en_rental_cobros.php'))->up();
        $this->admin = new \App\Models\User(['name' => 'Ana', 'role' => 'admin']);
        $this->admin->id = 1;
    }

    private \App\Models\User $admin;

    /** Sin los candados de rol/2FA/CSRF, pero con route model binding (withoutMiddleware() a secas lo quita). */
    private const SIN = [\App\Http\Middleware\CheckViewerRole::class, \App\Http\Middleware\DosPasosObligatorio::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class];

    public function test_entrega_antes_del_contrato_cuenta_dias_de_gracia(): void
    {
        $r = RentalProcess::create(['stage' => 'entrega', 'lease_start_date' => today()->addDays(2)]);
        $this->actingAs($this->admin)->withoutMiddleware()->post(route('rentals.entrega', $r->id), ['accion' => 'hoy'])->assertRedirect();
        $r->refresh();

        $this->assertTrue($r->fecha_entrega->isToday());
        $this->assertNotNull($r->entregado_at);
        $this->assertSame(2, $r->diasDeGracia());
        $this->assertSame(0, RentaResumen::diasParaEntrega($r), 'la franja usa la entrega de llaves, no el inicio del contrato');
        $this->assertTrue($r->lease_start_date->isSameDay(today()->addDays(2)), 'el contrato no se mueve');

        $this->actingAs($this->admin)->withoutMiddleware()->post(route('rentals.entrega', $r->id), ['accion' => 'deshacer']);
        $this->assertNull($r->fresh()->entregado_at);
    }

    public function test_contrato_firmado_en_papel_queda_firmado_con_su_escaneo(): void
    {
        Storage::fake('local');
        $r = RentalProcess::create(['stage' => 'contrato', 'lease_start_date' => '2027-01-01']);
        $c = Contract::create(['rental_process_id' => $r->id, 'title' => 'Contrato', 'type' => 'rental']);
        $v = ContractVersion::create(['contract_id' => $c->id, 'version_number' => 1]);
        $c->update(['current_version_id' => $v->id]);
        $this->assertFalse($c->fresh()->is_signed);

        $this->actingAs($this->admin)->withoutMiddleware()->post(route('contracts.firmado-papel', $c->id), [
            'archivo' => UploadedFile::fake()->create('contrato firmado.pdf', 900, 'application/pdf'),
            'fecha_firma' => today()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $c = $c->fresh();
        $this->assertTrue($c->is_signed);
        $this->assertSame('signed', $c->signature_status, 'RentaResumen y el camino del inquilino leen este estado');
        $this->assertSame('papel', $c->signature_data['method']);
        $this->assertSame($v->id, $c->final_version_id);
        Storage::disk('local')->assertExists($c->firmado_path);
        $this->actingAs($this->admin)->withoutMiddleware()->get(route('contracts.firmado', $c->id))->assertOk();

        // fecha futura no
        $c2 = Contract::create(['rental_process_id' => $r->id, 'title' => 'Otro', 'type' => 'rental']);
        $this->actingAs($this->admin)->withoutMiddleware()->post(route('contracts.firmado-papel', $c2->id), [
            'archivo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'), 'fecha_firma' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('fecha_firma');
    }

    public function test_cada_cobro_guarda_su_comprobante_y_se_puede_reemplazar(): void
    {
        Storage::fake('local');
        $r = RentalProcess::create(['stage' => 'entrega', 'lease_start_date' => '2027-01-01']);
        $co = \App\Models\RentalCobro::create(['rental_process_id' => $r->id, 'concepto' => 'deposito', 'monto' => 15000, 'fecha' => today(), 'metodo' => 'transferencia', 'recibe' => 'propietario']);

        $subir = fn ($nombre) => $this->actingAs($this->admin)->withoutMiddleware(self::SIN)->post(route('rentals.cobros.comprobante', [$r, $co]), [
            'comprobante' => UploadedFile::fake()->create($nombre, 200, 'application/pdf'),
        ]);
        $subir('transferencia.pdf')->assertRedirect()->assertSessionHasNoErrors();
        $primero = $co->fresh()->comprobante;
        $this->assertSame('comprobante_pago_renta', $primero->category);
        Storage::disk('local')->assertExists($primero->file_path);
        $this->actingAs($this->admin)->withoutMiddleware(self::SIN)->get(route('rentals.cobros.comprobante.ver', [$r, $co]))->assertOk();

        $subir('transferencia-bien.pdf');
        $this->assertSame('transferencia-bien.pdf', $co->fresh()->comprobante->file_name);
        Storage::disk('local')->assertMissing($primero->file_path);
        $this->assertSame(1, \App\Models\Document::where('category', 'comprobante_pago_renta')->count(), 'reemplazar no deja copias');

        $this->actingAs($this->admin)->withoutMiddleware(self::SIN)->post(route('rentals.cobros.comprobante', [$r, $co]), [])->assertSessionHasErrors('comprobante');
    }
}
