<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Índice SHF de Precios de la Vivienda (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/indice-shf.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id')
            ?? DB::table('help_categories')->where('slug', 'venta')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'indice-shf'],
            [
                'help_category_id' => $catId,
                'title'            => 'Índice SHF: cuánto sube el valor de la vivienda en Benito Juárez',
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
        DB::table('help_articles')->where('slug', 'indice-shf')->delete();
    }
};
