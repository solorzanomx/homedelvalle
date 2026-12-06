<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Revisión de documentos en digital con protocolo (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_offers', function (Blueprint $t) {
            $t->boolean('revision_digital')->default(false);         // la oferta incluye las cláusulas de confidencialidad y Registro Público
            $t->unsignedSmallInteger('plazo_revision_dias')->nullable();
            $t->json('revision_checks')->nullable();                  // requisitos confirmados por el asesor: {clave: {por, at}}
            $t->string('sala_token', 48)->nullable()->unique();
            $t->timestamp('sala_abierta_at')->nullable();
            $t->timestamp('sala_expira_at')->nullable();
            $t->json('sala_documentos')->nullable();                  // ids de Document que se comparten
        });
        Schema::create('purchase_offer_sala_vistas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_offer_id')->constrained('purchase_offers')->cascadeOnDelete();
            $t->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $t->string('ip_hash', 64)->nullable();
            $t->string('user_agent', 150)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        // Las cláusulas nuevas solo se pueden usar cuando el notario las validó
        Schema::table('site_settings', function (Blueprint $t) {
            $t->boolean('clausulas_revision_validadas')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_offer_sala_vistas');
        Schema::table('purchase_offers', function (Blueprint $t) {
            $t->dropColumn(['revision_digital', 'plazo_revision_dias', 'revision_checks', 'sala_token', 'sala_abierta_at', 'sala_expira_at', 'sala_documentos']);
        });
        Schema::table('site_settings', function (Blueprint $t) {
            $t->dropColumn('clausulas_revision_validadas');
        });
    }
};
