<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Ficha del inmueble en PDF. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ficha-inmueble-pdf.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'ficha-inmueble-pdf'],
            [
                'help_category_id' => $catId,
                'title' => 'Ficha del inmueble en PDF',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'ficha-inmueble-pdf')->delete();
    }
};
