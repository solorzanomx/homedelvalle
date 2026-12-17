<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «No le gustó este inmueble» ≠ «ya no busca» (2026-12-16, docs/funcionalidades/leads-seguimiento.md). Cada rechazo con su
 * motivo: no se le vuelve a ofrecer ese inmueble, afina sus coincidencias (precio / zona) y se suma en la ficha del inmueble.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inmueble_rechazos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->string('inmueble_texto')->nullable();   // si no es nuestro (anuncio de portal) o no está dado de alta
            $t->decimal('precio', 14, 2)->nullable();    // precio del inmueble cuando lo rechazó (para afinar «muy caro»)
            $t->string('colonia')->nullable();
            $t->string('motivo', 30);
            $t->string('nota', 500)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['property_id', 'motivo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inmueble_rechazos');
    }
};
