<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Ruta a la escritura (2026-12-31). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ruta-a-la-escritura.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'ruta-a-la-escritura'],
            [
                'help_category_id' => $catId,
                'title'            => 'Ruta a la escritura: que la venta llegue a tiempo a la notaría',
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
        DB::table('help_articles')->where('slug', 'ruta-a-la-escritura')->delete();
    }
};
