<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Visitas (2026-12-03, docs/funcionalidades/visitas-opinion-y-promocion.md): marca de cuándo se pidió la opinión
 * (la pide sola `visits:pedir-opinion` ~2 h después) y avisos al dueño de visita agendada/confirmada prendidos por
 * default (antes apagados: el dueño no se enteraba). Solo se prenden en preferencias que nadie ha tocado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            $table->timestamp('feedback_requested_at')->nullable()->after('feedback_submitted_at');
        });
        // Las visitas pasadas no se piden de golpe al desplegar: se marcan como ya pedidas
        DB::table('interactions')->where('type', 'visit')->where('scheduled_at', '<', now()->subHours(2))->update(['feedback_requested_at' => now()]);

        if (Schema::hasTable('portal_notification_preferences')) {
            DB::table('portal_notification_preferences')->whereColumn('created_at', 'updated_at')
                ->update(['notify_visit_scheduled' => true, 'notify_visit_confirmed' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            $table->dropColumn('feedback_requested_at');
        });
    }
};
