<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Estrategia del anuncio y venta + renta a la vez. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/estrategia-anuncio.md');
        if (! file_exists($file)) {
            return;
        }
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id');
        if (! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'estrategia-anuncio'],
            [
                'help_category_id' => $catId,
                'title'            => 'Estrategia del anuncio y venta + renta a la vez',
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
        DB::table('help_articles')->where('slug', 'estrategia-anuncio')->delete();
    }
};
