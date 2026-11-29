<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Vender — qué sigue en cada captación y en cada venta. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/vender-captar-en-venta.md');
        $catId = DB::table('help_categories')->where('slug', 'captacion')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'vender-captar-en-venta'],
            [
                'help_category_id' => $catId,
                'title' => 'Vender: qué sigue en cada captación y en cada venta',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'vender-captar-en-venta')->delete();
    }
};
