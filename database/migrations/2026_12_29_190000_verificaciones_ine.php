<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verificación de la INE en la Lista Nominal del INE (2026-12-29): la consulta la hace una persona (la página tiene
 * reCAPTCHA: nunca se automatiza), el CRM deja listos CIC e identificador, guarda el resultado, quién y cuándo, y la
 * captura como comprobante para entregarla a la dueña.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verificaciones_ine', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->unsignedBigInteger('rental_aval_id')->nullable()->index();
            $table->foreignId('rental_process_id')->nullable()->constrained('rental_processes')->nullOnDelete();
            $table->string('cic', 9)->nullable();
            $table->string('identificador', 13)->nullable();
            $table->string('resultado', 20);   // vigente | no_vigente | no_aparece
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();   // la captura
            $table->foreignId('verificado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verificado_at');
            $table->timestamps();
        });
        foreach (['clients', 'rental_avales'] as $tabla) {
            Schema::table($tabla, fn(Blueprint $t) => $t->string('ine_identificador', 13)->nullable()->after('clave_elector'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('verificaciones_ine');
        foreach (['clients', 'rental_avales'] as $tabla) {
            Schema::table($tabla, fn(Blueprint $t) => $t->dropColumn('ine_identificador'));
        }
    }
};
