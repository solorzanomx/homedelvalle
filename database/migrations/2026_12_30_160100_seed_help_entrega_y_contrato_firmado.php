<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: entrega de llaves con días de gracia y contrato firmado en papel (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/entrega-y-contrato-firmado.md');
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'entrega-y-contrato-firmado'],
            [
                'help_category_id' => $catId,
                'title'            => 'Entrega de llaves con días de gracia y contrato firmado en papel',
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
        DB::table('help_articles')->where('slug', 'entrega-y-contrato-firmado')->delete();
    }
};
