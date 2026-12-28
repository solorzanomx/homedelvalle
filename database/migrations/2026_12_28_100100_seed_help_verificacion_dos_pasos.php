<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: verificación en dos pasos y alertas de acceso (2026-12-28). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/verificacion-dos-pasos.md');
        $catId = DB::table('help_categories')->where('slug', 'configuracion')->value('id')
            ?? DB::table('help_categories')->where('slug', 'primeros-pasos')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'verificacion-dos-pasos'],
            [
                'help_category_id' => $catId,
                'title'            => 'Verificación en dos pasos y alertas de acceso',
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
        DB::table('help_articles')->where('slug', 'verificacion-dos-pasos')->delete();
    }
};
