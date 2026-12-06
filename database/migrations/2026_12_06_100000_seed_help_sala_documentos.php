<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: revisión de documentos en digital (docs/funcionalidades/sala-documentos-oferta.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/sala-documentos-oferta.md');
        $catId = DB::table('help_categories')->where('slug', 'operaciones')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'sala-documentos-oferta'], [
            'help_category_id' => $catId, 'title' => 'Revisión de documentos en digital (Sala de documentos)',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 8, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'sala-documentos-oferta')->delete();
    }
};
