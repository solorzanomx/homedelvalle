<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 🗺 Ruta a la escritura: contacto de quien tiene cada paso (valuador, notaría…) para «💬 Pedir avance» (2026-12-31). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tramite_pasos', function (Blueprint $t) {
            if (! Schema::hasColumn('tramite_pasos', 'contacto_nombre')) {
                $t->string('contacto_nombre', 120)->nullable();
                $t->string('contacto_tel', 30)->nullable();
                $t->string('contacto_correo', 150)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tramite_pasos', fn(Blueprint $t) => $t->dropColumn(['contacto_nombre', 'contacto_tel', 'contacto_correo']));
    }
};
