<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: editar la respuesta sugerida y que la IA aprenda tu estilo (2026-12-27). Junto a los artículos de leads. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/estilo-respuestas.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%leads%')->orderBy('id')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'estilo-respuestas'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Editar la respuesta sugerida (y que la IA aprenda tu estilo)',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'estilo-respuestas')->delete();
    }
};
