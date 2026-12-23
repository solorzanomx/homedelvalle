<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: fuentes oficiales en el blog (docs/funcionalidades/blog-fuentes-oficiales.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/blog-fuentes-oficiales.md');
        $catId = DB::table('help_articles')->where('slug', 'campanas-blog-ia')->value('help_category_id')
            ?? DB::table('help_categories')->where('slug', 'marketing')->value('id')
            ?? DB::table('help_categories')->orderBy('id')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'blog-fuentes-oficiales'], [
            'help_category_id' => $catId, 'title' => 'Fuentes oficiales en el blog',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 50, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'blog-fuentes-oficiales')->delete();
    }
};
