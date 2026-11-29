<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Observatorio de precios y Opinión de Valor. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/observatorio-y-valuacion.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'observatorio-y-valuacion'],
            [
                'help_category_id' => $catId,
                'title' => 'Observatorio de precios y Opinión de Valor',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'observatorio-y-valuacion')->delete();
    }
};
