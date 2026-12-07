<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: documentos legales del sitio y privacidad (docs/funcionalidades/proteccion-legal.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/documentos-legales-del-sitio.md');
        $catId = DB::table('help_categories')->where('slug', 'configuracion')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'documentos-legales-del-sitio'], [
            'help_category_id' => $catId, 'title' => 'Documentos legales del sitio y privacidad',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 9, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'documentos-legales-del-sitio')->delete();
    }
};
