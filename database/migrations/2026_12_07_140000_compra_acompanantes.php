<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acompañante de una compra (2026-12-07, docs/funcionalidades/oferta-desde-portal.md): un familiar (p. ej. el papá que
 * le compra a su hija) o su abogado entra a SU propio Portal y ve el proceso de compra del comprador, sin poder
 * firmar, confirmar ni ofertar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra_acompanantes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('acompanante_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('comprador_id')->constrained('clients')->cascadeOnDelete();
            $t->string('relacion', 40)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['acompanante_id', 'comprador_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_acompanantes');
    }
};
