<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Felicitación de temporada (2026-12-23, docs/funcionalidades/felicitacion-temporada.md): una fila por correo y campaña. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_temporada', function (Blueprint $t) {
            $t->id();
            $t->string('campana', 40);
            $t->string('email');
            $t->string('tipo', 30);           // equipo, cliente, broker, constructora, proveedor, comisionista, lead
            $t->string('estado', 20);         // enviado, detenido, fallo
            $t->string('error')->nullable();
            $t->timestamps();
            $t->unique(['campana', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_temporada');
    }
};
