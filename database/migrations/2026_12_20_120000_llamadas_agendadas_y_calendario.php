<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Llamadas y videollamadas con hora + hora en tareas + feed de calendario por usuario (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            if (! Schema::hasColumn('interactions', 'modalidad')) {
                $t->string('modalidad', 20)->nullable();          // telefono | video (solo type = llamada)
                $t->string('meeting_url', 500)->nullable();       // liga de la videollamada
                $t->unsignedSmallInteger('duracion_min')->nullable();
            }
        });
        Schema::table('tasks', function (Blueprint $t) {
            if (! Schema::hasColumn('tasks', 'hora')) {
                $t->string('hora', 5)->nullable();                // «HH:MM»; null = todo el día
            }
        });
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'calendario_token')) {
                $t->string('calendario_token', 64)->nullable()->unique();   // feed .ics privado (se puede renovar)
            }
        });
    }

    public function down(): void
    {
        Schema::table('interactions', fn (Blueprint $t) => $t->dropColumn(['modalidad', 'meeting_url', 'duracion_min']));
        Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn('hora'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('calendario_token'));
    }
};
