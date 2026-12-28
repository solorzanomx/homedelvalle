<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalAval;
use App\Models\TenantInvestigation;
use App\Services\IdDocumentAIVerificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Incidente 2026-12-27 (renta #13): la INE del aval se comparaba contra el inquilino, un CURP corregido dejaba
 * «no coincide» para siempre, y lo que el inquilino llenó en su Portal no salía en la investigación del trato.
 */
class IneAvalYRecompararTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'curp', 'occupation', 'employer_name', 'job_seniority', 'income_type', 'employer_phone', 'employer_address', 'other_income_description'] as $c) {
                $t->string($c)->nullable();
            }
            $t->decimal('income_amount', 12, 2)->nullable();
            $t->decimal('other_income_amount', 12, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            foreach (['client_id', 'rental_process_id', 'property_id', 'uploaded_by'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            foreach (['category', 'label', 'file_path', 'file_name', 'mime_type', 'ai_verification_status', 'ai_verification_notes'] as $c) {
                $t->string($c)->nullable();
            }
            $t->json('ai_extracted_data')->nullable();
            $t->string('status')->default('received');
            $t->timestamps();
        });
        Schema::create('rental_avales', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rental_process_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            $t->string('name')->nullable();
            $t->string('curp')->nullable();
            $t->timestamps();
        });
        Schema::create('rental_processes', function (Blueprint $t) {
            $t->id(); $t->string('aval_nombre')->nullable(); $t->timestamps();
        });
    }

    private function ine(int $clientId, string $cat, string $nombre, string $curp, ?int $rental = null): Document
    {
        return Document::create([
            'client_id' => $clientId, 'rental_process_id' => $rental, 'category' => $cat, 'label' => 'INE',
            'file_path' => 'x', 'file_name' => 'ine.jpg', 'mime_type' => 'image/jpeg',
            'ai_extracted_data' => ['legible' => true, 'caras' => 'frente', 'nombre_completo' => $nombre, 'curp' => $curp],
        ]);
    }

    public function test_la_ine_del_aval_se_compara_contra_el_aval_y_no_contra_el_inquilino(): void
    {
        $inq = Client::create(['name' => 'Persona Inquilina Ficticia', 'curp' => 'AAAA000000HDFAAA01']);
        \DB::table('rental_processes')->insert(['id' => 13]);
        RentalAval::create(['rental_process_id' => 13, 'client_id' => $inq->id, 'name' => 'Persona Aval Ficticia']);
        $d = $this->ine($inq->id, 'aval_ine_frente', 'PERSONA AVAL FICTICIA', 'BBBB000000HDFBBB02', 13);

        [$status, $notes] = app(IdDocumentAIVerificationService::class)->compararConAval($d->ai_extracted_data, $d, $inq);

        $this->assertSame('match', $status);
        $this->assertStringStartsWith('Aval:', $notes);
        $this->assertStringNotContainsString('AAAA000000HDFAAA01', $notes);
        // El aval no tenía CURP: se toma el de su INE
        $this->assertSame('BBBB000000HDFBBB02', RentalAval::first()->curp);
    }

    public function test_sin_datos_del_aval_no_dice_no_coincide(): void
    {
        $inq = Client::create(['name' => 'Persona Inquilina Ficticia']);
        $d = $this->ine($inq->id, 'aval_ine_frente', 'PERSONA AVAL FICTICIA', 'BBBB000000HDFBBB02');

        [$status, $notes] = app(IdDocumentAIVerificationService::class)->compararConAval($d->ai_extracted_data, $d, $inq);

        $this->assertNull($status);
        $this->assertStringContainsString('Captura los datos del aval', $notes);
    }

    public function test_corregir_el_curp_quita_el_no_coincide_viejo(): void
    {
        $c = Client::create(['name' => 'Persona Ficticia', 'curp' => 'MAL0000000HDFAAA01']);
        $d = $this->ine($c->id, 'ine_frente', 'PERSONA FICTICIA', 'BIEN000000HDFAAA01');
        [$s, $n] = app(IdDocumentAIVerificationService::class)->compare($d->ai_extracted_data, $c);
        $d->update(['ai_verification_status' => $s, 'ai_verification_notes' => $n]);
        $this->assertSame('mismatch', $d->fresh()->ai_verification_status);

        $c->update(['curp' => 'BIEN000000HDFAAA01']);   // el evento updated recompara

        $this->assertSame('match', $d->fresh()->ai_verification_status);
        $this->assertStringContainsString('CURP coincide', $d->fresh()->ai_verification_notes);
    }

    public function test_la_investigacion_toma_lo_que_declaro_en_su_portal(): void
    {
        $c = new Client(['occupation' => 'Abogado', 'employer_name' => 'Empresa Ficticia', 'job_seniority' => '14 años', 'income_type' => 'empleado', 'income_amount' => 54000]);

        $this->assertSame([
            'occupation' => 'Abogado', 'employer' => 'Empresa Ficticia', 'employment_years' => 14,
            'income_type' => 'employed', 'monthly_income' => 54000.0,
        ], TenantInvestigation::declarado($c));
        $this->assertSame([], TenantInvestigation::declarado(null));
    }

    public function test_la_constancia_de_curp_tambien_se_recompara(): void
    {
        $c = Client::create(['name' => 'Persona Ficticia', 'curp' => 'MAL0000000HDFAAA01']);
        $d = $this->ine($c->id, 'curp', 'PERSONA FICTICIA', 'BIEN000000HDFAAA01');
        $d->update(['ai_extracted_data' => $d->ai_extracted_data + ['es_constancia_curp' => true], 'ai_verification_status' => 'mismatch']);

        $c->update(['curp' => 'BIEN000000HDFAAA01']);

        $this->assertSame('match', $d->fresh()->ai_verification_status);
    }

    public function test_la_constancia_de_curp_va_en_la_seccion_del_inquilino(): void
    {
        $this->assertContains('curp', \App\Support\RentalDocumentChecklist::INQUILINO);
    }
}
