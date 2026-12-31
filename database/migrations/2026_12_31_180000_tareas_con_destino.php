<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tareas que llevan a su contexto (2026-12-31, docs/funcionalidades/tareas.md): broker y contacto histórico como
 * relaciones propias, y las tareas que solo traían la liga del lead en el texto («Lead: …/form-submissions/12») quedan
 * ligadas a ese lead. Solo llena lo vacío; no cambia títulos, fechas ni responsables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            if (! Schema::hasColumn('tasks', 'broker_id')) {
                $t->unsignedBigInteger('broker_id')->nullable()->index();
            }
            if (! Schema::hasColumn('tasks', 'contacto_historico_id')) {
                $t->unsignedBigInteger('contacto_historico_id')->nullable()->index();
            }
        });

        DB::table('tasks')->whereNull('form_submission_id')->where('description', 'like', '%form-submissions/%')
            ->select('id', 'description')->orderBy('id')->chunk(500, function ($lote) {
                foreach ($lote as $t) {
                    if (preg_match('~/form-submissions/(\d+)~', (string) $t->description, $m) && DB::table('form_submissions')->where('id', $m[1])->exists()) {
                        DB::table('tasks')->where('id', $t->id)->update(['form_submission_id' => (int) $m[1]]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn(['broker_id', 'contacto_historico_id']));
    }
};
