<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visitas (2026-12-13, docs/funcionalidades/agendar-visitas.md): aviso para llamar si no ha confirmado (una vez por visita). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', fn (Blueprint $t) => $t->timestamp('aviso_sin_confirmar_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('interactions', fn (Blueprint $t) => $t->dropColumn('aviso_sin_confirmar_at'));
    }
};
