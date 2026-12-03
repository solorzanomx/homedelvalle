<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: la respuesta sugerida lee la situación del lead (docs/funcionalidades/ai-respuesta-situacion.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/respuesta-sugerida-situacion.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'respuesta-sugerida-situacion'],
            [
                'help_category_id' => $catId,
                'title' => 'La respuesta sugerida primero entiende en qué situación está el lead',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 7, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'respuesta-sugerida-situacion')->delete();
    }
};
