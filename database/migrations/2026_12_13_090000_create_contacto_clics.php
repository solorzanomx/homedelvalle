<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clics a WhatsApp y a «Llamar» desde la ficha de un inmueble del sitio (2026-12-13,
 * docs/funcionalidades/contacto-desde-ficha-inmueble.md): contactar sin formulario y que se pueda medir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacto_clics', function (Blueprint $t) {
            $t->id();
            $t->string('code', 8)->nullable()->unique();      // solo WhatsApp: va en el mensaje (ref: inm12-K7Q4)
            $t->string('canal', 20);                           // whatsapp | telefono
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $t->string('ubicacion', 40)->nullable();           // lateral | movil | ...
            $t->string('referrer', 255)->nullable();
            $t->string('utm_source', 100)->nullable();
            $t->string('utm_campaign', 150)->nullable();
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();   // el lead que resultó (si se liga)
            $t->timestamps();
            $t->index(['property_id', 'canal', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacto_clics');
    }
};
