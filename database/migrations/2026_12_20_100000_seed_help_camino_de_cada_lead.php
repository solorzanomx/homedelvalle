<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «El camino de cada lead» + resync del manual de procedimientos con el paso a paso (docs/funcionalidades/camino-del-lead.md). */
return new class extends Migration
{
    public function up(): void
    {
        $proc = database_path('seeders/help-articles/procedimientos-por-tipo-de-lead.md');
        if (file_exists($proc)) {
            DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($proc), 1), 'updated_at' => now(),
            ]);
        }
        $file = database_path('seeders/help-articles/camino-de-cada-lead.md');
        $base = DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'camino-de-cada-lead'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'El camino de cada lead: qué toca ahora',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'camino-de-cada-lead')->delete();
    }
};
