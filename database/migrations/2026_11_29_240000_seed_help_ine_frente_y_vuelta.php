<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: INE con frente y vuelta en un solo archivo. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ine-frente-y-vuelta.md');
        $catId = DB::table('help_categories')->where('slug', 'portal-cliente')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'ine-frente-y-vuelta'],
            [
                'help_category_id' => $catId,
                'title' => 'INE con frente y vuelta en un solo archivo',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'ine-frente-y-vuelta')->delete();
    }
};
