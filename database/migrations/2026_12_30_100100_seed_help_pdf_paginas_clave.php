<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: subir solo las páginas clave de un PDF largo (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/pdf-paginas-clave.md');
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id')
            ?? DB::table('help_categories')->where('slug', 'portal-cliente')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'pdf-paginas-clave'],
            [
                'help_category_id' => $catId,
                'title'            => 'Subir solo las páginas clave de un PDF largo (escrituras)',
                'content'          => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order'       => 0,
                'is_published'     => true,
                'view_count'       => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'pdf-paginas-clave')->delete();
    }
};
