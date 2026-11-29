<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: agentes de IA (modelo y razonamiento). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/agentes-ia.md');
        $catId = DB::table('help_categories')->where('slug', 'configuracion')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'agentes-ia-modelo-razonamiento'],
            [
                'help_category_id' => $catId,
                'title' => 'Agentes de IA: modelo y razonamiento',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 5, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'agentes-ia-modelo-razonamiento')->delete();
    }
};
