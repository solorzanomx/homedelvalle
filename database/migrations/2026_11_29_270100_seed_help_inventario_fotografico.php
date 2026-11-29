<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Inventario fotográfico de entrega. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/inventario-fotografico.md');
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'inventario-fotografico'],
            [
                'help_category_id' => $catId,
                'title' => 'Inventario fotográfico de entrega',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'inventario-fotografico')->delete();
    }
};
