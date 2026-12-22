<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Videollamadas con liga de Google Meet automática: el evento vive en el Google Calendar de quien la atiende (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            if (! Schema::hasColumn('interactions', 'google_event_id')) {
                $t->string('google_event_id', 200)->nullable();
                $t->string('google_calendar', 190)->nullable();   // correo del calendario donde quedó el evento
            }
        });
    }

    public function down(): void
    {
        Schema::table('interactions', fn (Blueprint $t) => $t->dropColumn(['google_event_id', 'google_calendar']));
    }
};
