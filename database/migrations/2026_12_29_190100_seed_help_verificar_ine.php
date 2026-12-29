<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: verificar la INE en la Lista Nominal (2026-12-29). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/verificar-ine-lista-nominal.md');
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'verificar-ine-lista-nominal'],
            [
                'help_category_id' => $catId,
                'title'            => 'Verificar la INE en la Lista Nominal del INE',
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
        DB::table('help_articles')->where('slug', 'verificar-ine-lista-nominal')->delete();
    }
};
