<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del Manual: material de apoyo del blog (docs/funcionalidades/blog-material-apoyo.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/material-de-apoyo-blog.md');
        if (! file_exists($file)) {
            return;
        }
        $base = DB::table('help_articles')->where('slug', 'campanas-blog-ia')->first()
            ?? DB::table('help_articles')->orderBy('id')->first();
        if (! $base) {
            return;   // base vacía (tests): no hay categoría donde sembrarlo
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'material-de-apoyo-blog'],
            [
                'help_category_id' => $base->help_category_id,
                'title' => 'Material de apoyo: artículos para resolver dudas antes de la exclusiva',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1,
                'is_published' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'material-de-apoyo-blog')->delete();
    }
};
