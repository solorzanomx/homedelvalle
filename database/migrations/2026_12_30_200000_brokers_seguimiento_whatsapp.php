<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Brokers Externos (2026-12-30): sin recordatorios por correo; a los 7 días una tarea de WhatsApp (una por ciclo). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('brokers', 'cuestionario_tarea_at')) {
            Schema::table('brokers', fn (Blueprint $t) => $t->timestamp('cuestionario_tarea_at')->nullable()->after('cuestionario_recordatorios'));
        }
    }

    public function down(): void
    {
        Schema::table('brokers', fn (Blueprint $t) => $t->dropColumn('cuestionario_tarea_at'));
    }
};
