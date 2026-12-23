<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La biografía del equipo (página Nosotros) se cortaba a 200 caracteres: la de Simone terminaba en «para que cada pro»
 * (2026-12-23). Se amplía a 600, igual que la de colaboradores; formularios y validación también.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'bio')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('bio', 600)->nullable()->change());
        }
    }

    public function down(): void
    {
        // Sin reducir: regresar a 200 volvería a cortar biografías ya guardadas.
    }
};
