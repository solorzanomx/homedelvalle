<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-11-27 — Pestaña "Estrategia" de la propiedad + "Publicar también en renta/venta".
 * Ver docs/funcionalidades/estrategia-anuncio.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'linked_property_id')) {
                // La misma propiedad publicada en la otra operación (venta ↔ renta). Lo que suceda primero
                // cierra la otra (PropertyObserver).
                $table->unsignedBigInteger('linked_property_id')->nullable()->after('client_id')->index();
                $table->string('archived_reason', 255)->nullable()->after('status');
            }
        });

        Schema::create('property_listing_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('generating'); // generating | ready | error | applied
            $table->json('diagnosis')->nullable();   // calculado por el CRM (precio vs mercado, faltantes…)
            $table->json('result')->nullable();      // personas, SEO, títulos, descripciones (IA)
            $table->text('error')->nullable();
            $table->string('model', 60)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('applied_previous')->nullable(); // título/descripcion que había antes de aplicar
            $table->timestamps();
        });

        DB::table('ai_agent_configs')->updateOrInsert(['key' => 'marketing.listing'], [
            'label'       => 'Estrategia de anuncio (propiedad)',
            'description' => 'Público objetivo, palabras clave, títulos por canal y descripción del anuncio de una propiedad.',
            'provider'    => 'anthropic',
            'model'       => 'claude-opus-5-5',
            'max_tokens'  => 16000,
            'temperature' => 0.7, // no se envía a modelos 5.x
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ai_agent_configs')->where('key', 'marketing.listing')->delete();
        Schema::dropIfExists('property_listing_strategies');
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['linked_property_id', 'archived_reason']);
        });
    }
};
