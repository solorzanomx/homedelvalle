<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: entregar a la dueña el resultado de la investigación del inquilino (2026-12-27). Junto a los de renta. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/resultado-investigacion-duena.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%renta%')->orderBy('id')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'resultado-investigacion-duena'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Entregar a la dueña el resultado de la investigación',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'resultado-investigacion-duena')->delete();
    }
};
