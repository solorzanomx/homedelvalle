<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: publicar en Facebook e Instagram (docs/funcionalidades/redes-publicar.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/publicar-en-redes.md');
        $catId = DB::table('help_categories')->where('slug', 'cms')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'publicar-en-redes'],
            [
                'help_category_id' => $catId,
                'title' => 'Publicar en Facebook e Instagram desde el CRM',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 6, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'publicar-en-redes')->delete();
    }
};
