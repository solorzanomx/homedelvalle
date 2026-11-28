<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: herramienta pública "Analiza tu predio". */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/analiza-tu-predio.md');
        $catId = DB::table('help_categories')->where('slug', 'predios')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'analiza-tu-predio'],
            [
                'help_category_id' => $catId,
                'title' => '"Analiza tu predio": la herramienta pública que capta dueños de predios en Benito Juárez',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'analiza-tu-predio')->delete();
    }
};
