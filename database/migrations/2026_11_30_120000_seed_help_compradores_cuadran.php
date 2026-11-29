<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Compradores e inmuebles que le cuadran (docs/funcionalidades/vender-fase2.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/compradores-inmuebles-que-le-cuadran.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'compradores-inmuebles-que-le-cuadran'],
            [
                'help_category_id' => $catId,
                'title' => 'Compradores: su búsqueda y los inmuebles que le cuadran',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 4, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'compradores-inmuebles-que-le-cuadran')->delete();
    }
};
