<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: Embudo por canal hasta la comisión (docs/funcionalidades/embudo-canales.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/embudo-por-canal.md');
        $catId = DB::table('help_categories')->where('slug', 'negocio')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'embudo-por-canal'],
            [
                'help_category_id' => $catId,
                'title' => 'Embudo por canal: qué canal trae dinero',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'embudo-por-canal')->delete();
    }
};
