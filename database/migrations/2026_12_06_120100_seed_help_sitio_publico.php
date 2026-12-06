<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: sitio público y reseñas (docs/funcionalidades/sitio-publico-revision-2026-12.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/sitio-publico-y-resenas.md');
        $catId = DB::table('help_categories')->where('slug', 'marketing')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'sitio-publico-y-resenas'], [
            'help_category_id' => $catId, 'title' => 'El sitio público: qué ve el cliente y cómo pedir reseñas',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 20, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'sitio-publico-y-resenas')->delete();
    }
};
