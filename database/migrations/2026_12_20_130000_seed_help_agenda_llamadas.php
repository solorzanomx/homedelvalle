<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Agendar llamadas y videollamadas, y tu calendario de la semana» (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/agenda-llamadas-y-calendario.md');
        $base = DB::table('help_articles')->where('slug', 'recordatorios')->first() ?? DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'agenda-llamadas-y-calendario'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Agendar llamadas y videollamadas, y tu calendario de la semana',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'agenda-llamadas-y-calendario')->delete();
    }
};
