<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: galería de fotos de la propiedad (docs/funcionalidades/galeria-fotos.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/galeria-fotos.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'galeria-fotos'], [
            'help_category_id' => $catId, 'title' => 'Galería de fotos de la propiedad',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 2, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'galeria-fotos')->delete();
    }
};
