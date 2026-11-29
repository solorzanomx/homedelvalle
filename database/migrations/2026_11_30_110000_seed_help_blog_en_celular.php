<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: el blog en celular (docs/funcionalidades/blog-movil-conversion.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/blog-en-celular.md');
        $catId = DB::table('help_categories')->where('slug', 'cms')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'blog-en-celular'],
            [
                'help_category_id' => $catId,
                'title' => 'El blog en celular: barra fija y cómo medirlo',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 5, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'blog-en-celular')->delete();
    }
};
