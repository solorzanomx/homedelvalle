<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🗺 Ruta a la escritura (2026-12-31, docs/funcionalidades/ruta-a-la-escritura.md): los pasos salen de la plantilla
 * (`RutaEscritura::PLANTILLAS`); aquí solo se guarda lo que hace una persona: marcar hecho, cambiar la fecha, una nota.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tramite_pasos')) {
            return;
        }
        Schema::create('tramite_pasos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('operation_id')->constrained()->cascadeOnDelete();
            $t->string('clave', 40);
            $t->timestamp('hecho_at')->nullable();
            $t->foreignId('hecho_por')->nullable()->constrained('users')->nullOnDelete();
            $t->date('fecha')->nullable();   // fecha puesta a mano (si no, la calcula la plantilla)
            $t->string('nota', 500)->nullable();
            $t->timestamps();
            $t->unique(['operation_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tramite_pasos');
    }
};
