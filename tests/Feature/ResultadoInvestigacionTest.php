<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\RentalAval;
use App\Models\RentalProcess;
use App\Models\TenantInvestigation;
use App\Support\RentalExpedienteStatus;
use App\Support\ResultadoInvestigacion;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Resultado de la investigación para la dueña (2026-12-27): cada ✓ sale de un documento aprobado o de una casilla
 * del asesor (antes «Identificación: Verificado ✓» era fijo), el aval aparece, y nunca el ingreso exacto.
 */
class ResultadoInvestigacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'curp', 'occupation', 'employer_name', 'phone', 'whatsapp'] as $c) {
                $t->string($c)->nullable();
            }
            $t->boolean('is_company')->default(false);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
        });
        Schema::create('rental_processes', function (Blueprint $t) {
            $t->id();
            foreach (['owner_client_id', 'tenant_client_id', 'property_id', 'obligado_client_id', 'co_tenant_client_id'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            foreach (['stage', 'guarantee_type', 'aval_nombre'] as $c) {
                $t->string($c)->nullable();
            }
            $t->boolean('tenant_has_aval')->nullable();
            $t->timestamp('tenant_approved_at')->nullable();
            $t->decimal('monthly_rent', 12, 2)->nullable();
            $t->decimal('deposit_amount', 12, 2)->nullable();
            $t->integer('deposit_months')->nullable();
            $t->timestamps();
        });
        Schema::create('tenant_investigations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rental_process_id');
            $t->unsignedBigInteger('tenant_client_id')->nullable();
            foreach (['occupation', 'employer', 'income_type', 'credit_status', 'asesor_recommendation', 'owner_decision'] as $c) {
                $t->string($c)->nullable();
            }
            $t->integer('employment_years')->nullable();
            $t->integer('references_count')->nullable();
            $t->decimal('monthly_income', 12, 2)->nullable();
            $t->text('owner_decision_notes')->nullable();
            $t->timestamp('owner_decision_at')->nullable();
            $t->timestamp('presented_at')->nullable();
            foreach (['income_verified', 'bureau_checked', 'references_ok', 'visible_to_owner'] as $c) {
                $t->boolean($c)->default(false);
            }
            $t->timestamps();
        });
        Schema::create('rental_avales', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rental_process_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            foreach (['name', 'curp', 'property_colony', 'property_municipality', 'property_address'] as $c) {
                $t->string($c)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            foreach (['client_id', 'rental_process_id', 'operation_id'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            foreach (['category', 'status', 'label', 'file_path', 'ai_verification_status', 'ai_verification_notes'] as $c) {
                $t->string($c)->nullable();
            }
            $t->json('ai_extracted_data')->nullable();
            $t->timestamps();
        });
        Schema::create('poliza_juridicas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('rental_process_id')->nullable(); $t->string('status')->nullable(); $t->timestamps();
        });
        Schema::dropIfExists('verificaciones_ine');
        Schema::create('verificaciones_ine', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('client_id')->nullable(); $t->unsignedBigInteger('rental_aval_id')->nullable(); $t->unsignedBigInteger('rental_process_id')->nullable();
            $t->string('cic')->nullable(); $t->string('identificador')->nullable(); $t->string('resultado'); $t->unsignedBigInteger('document_id')->nullable();
            $t->unsignedBigInteger('verificado_por')->nullable(); $t->timestamp('verificado_at'); $t->timestamps();
        });
    }

    private function trato(): RentalProcess
    {
        \DB::table('clients')->insert(['id' => 5, 'name' => 'Persona Inquilina']);
        $r = RentalProcess::forceCreate(['tenant_client_id' => 5, 'guarantee_type' => 'aval_pagares', 'monthly_rent' => 20000, 'stage' => 'investigacion']);
        TenantInvestigation::forceCreate(['rental_process_id' => $r->id, 'tenant_client_id' => 5, 'monthly_income' => 54000]);
        RentalAval::forceCreate(['rental_process_id' => $r->id, 'name' => 'Persona Aval', 'property_colony' => 'Del Valle', 'property_municipality' => 'Benito Juárez', 'property_address' => 'Calle Ficticia 123']);

        return $r->fresh();
    }

    public function test_sin_documentos_aprobados_nada_sale_verificado(): void
    {
        $res = ResultadoInvestigacion::para($this->trato());

        $this->assertFalse(collect($res['puntos'])->firstWhere('titulo', 'Identidad')['ok']);
        $this->assertFalse($res['listo']);
        $this->assertSame('Aval y garantía', $res['garantia']['titulo']);
        $this->assertFalse($res['garantia']['ok']);
        $this->assertContains('Identidad', $res['pendientes']);
    }

    public function test_la_identidad_pide_la_ine_vigente_en_la_lista_nominal(): void
    {
        $r = $this->trato();
        Document::forceCreate(['client_id' => 5, 'rental_process_id' => $r->id, 'category' => 'ine_ambas', 'status' => 'verified', 'label' => 'INE', 'file_path' => 'x']);
        $id = fn() => collect(ResultadoInvestigacion::para($r->fresh())['puntos'])->firstWhere('titulo', 'Identidad');
        $this->assertFalse($id()['ok']);
        $this->assertStringContainsString('falta verificarla en la Lista Nominal', $id()['detalle']);
        \App\Models\VerificacionIne::forceCreate(['client_id' => 5, 'rental_process_id' => $r->id, 'resultado' => 'vigente', 'document_id' => 77, 'verificado_at' => now()]);
        $this->assertTrue($id()['ok']);
        $this->assertSame(77, $id()['comprobante']);
    }

    public function test_con_todo_aprobado_queda_listo_y_sin_monto_ni_calle(): void
    {
        $r = $this->trato();
        $cats = array_merge(['ine_ambas', 'luz', 'nomina', 'nomina', 'nomina'], RentalExpedienteStatus::AVAL_REQUIRED);
        foreach ($cats as $c) {
            Document::forceCreate(['client_id' => 5, 'rental_process_id' => $r->id, 'category' => $c, 'status' => 'verified', 'label' => $c, 'file_path' => 'x']);
        }
        // INE del inquilino y del aval verificadas vigentes en la Lista Nominal (2026-12-29)
        \App\Models\VerificacionIne::forceCreate(['client_id' => 5, 'rental_process_id' => $r->id, 'resultado' => 'vigente', 'verificado_at' => now()]);
        \App\Models\VerificacionIne::forceCreate(['rental_aval_id' => $r->avales->first()->id, 'rental_process_id' => $r->id, 'resultado' => 'vigente', 'verificado_at' => now()]);
        $r->investigation->forceFill(['income_verified' => true, 'bureau_checked' => true, 'credit_status' => 'good', 'references_ok' => true, 'references_count' => 3, 'asesor_recommendation' => 'approve'])->save();

        $res = ResultadoInvestigacion::para($r->fresh());

        $this->assertTrue($res['listo'], implode(', ', $res['pendientes']));
        $this->assertTrue($res['garantia']['ok']);
        $this->assertSame(37.0, $res['ratio']);
        $todo = json_encode($res, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('54000', $todo);
        $this->assertStringNotContainsString('Calle Ficticia', $todo);
        $this->assertStringContainsString('Del Valle, Benito Juárez', $todo);
    }

    public function test_el_asesor_registra_la_respuesta_de_la_duena_que_no_entra_al_portal(): void
    {
        $r = $this->trato();
        $req = \Illuminate\Http\Request::create('/', 'POST', ['owner_decision' => 'approved', 'como' => 'en persona', 'owner_decision_notes' => 'Firmó el impreso']);
        $req->setLaravelSession(app('session.store'));
        app()->instance('request', $req);

        app(\App\Http\Controllers\ResultadoInvestigacionController::class)->respuesta($req, $r);

        $inv = $r->investigation->fresh();
        $this->assertSame('approved', $inv->owner_decision);
        $this->assertStringContainsString('respondió en persona', $inv->owner_decision_notes);
        $this->assertNotNull($inv->presented_at);
        $this->assertNotNull($r->fresh()->tenant_approved_at);
    }
}
