<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: alta y edición de propiedades, "capturar una vez" (docs/funcionalidades/propiedades-captura.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/propiedades-captura.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'propiedades-captura'], [
            'help_category_id' => $catId, 'title' => 'Dar de alta y editar una propiedad',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 1, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'propiedades-captura')->delete();
    }
};
