<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: reportes de Inmuebles24 (docs/funcionalidades/inmuebles24-reportes.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/inmuebles24-reportes.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'inmuebles24-reportes'], [
            'help_category_id' => $catId, 'title' => 'Reportes de Inmuebles24',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 4, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'inmuebles24-reportes')->delete();
    }
};
