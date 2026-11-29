<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Enviar a interesados (docs/funcionalidades/enviar-a-interesados.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/enviar-a-interesados.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'enviar-a-interesados'],
            [
                'help_category_id' => $catId,
                'title' => 'Enviar a interesados',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 3, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'enviar-a-interesados')->delete();
    }
};
