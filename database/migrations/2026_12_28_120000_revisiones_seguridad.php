<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Revisión automática de seguridad (archivos contra Git, dependencias, configuración…), 2026-12-28. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisiones_seguridad', function (Blueprint $t) {
            $t->id();
            $t->string('estado', 10);          // ok | aviso | alerta
            $t->json('resultado');
            $t->unsignedInteger('duracion_ms')->default(0);
            $t->timestamp('created_at')->nullable()->index();
        });
        // Archivos que una persona revisó y aceptó (p. ej. el .user.ini que crea aaPanel). Si su contenido cambia, vuelve a avisar.
        Schema::create('seguridad_aceptados', function (Blueprint $t) {
            $t->id();
            $t->string('ruta', 500);
            $t->string('huella', 64)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index('ruta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguridad_aceptados');
        Schema::dropIfExists('revisiones_seguridad');
    }
};
