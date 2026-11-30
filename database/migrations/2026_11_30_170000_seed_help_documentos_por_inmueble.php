<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: documentos del cliente por inmueble y subir desde el trato (docs/funcionalidades/documentos-por-inmueble.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/documentos-por-inmueble.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'documentos-por-inmueble'],
            [
                'help_category_id' => $catId,
                'title' => 'Documentos del cliente por inmueble y subir lo que falta desde el trato',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 6, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'documentos-por-inmueble')->delete();
    }
};
