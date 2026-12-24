<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: felicitación de temporada a todos (2026-12-23). Junto al artículo de cumpleaños. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/felicitacion-temporada.md');
        $base = DB::table('help_articles')->where('slug', 'cumpleanos')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'felicitacion-temporada'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Felicitación de temporada: un correo a todos',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'felicitacion-temporada')->delete();
    }
};
