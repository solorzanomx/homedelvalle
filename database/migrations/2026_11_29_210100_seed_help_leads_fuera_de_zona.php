<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: leads de fuera de Benito Juárez. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/leads-fuera-de-zona.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'leads-fuera-de-zona'],
            [
                'help_category_id' => $catId,
                'title' => 'Leads de fuera de Benito Juárez',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'leads-fuera-de-zona')->delete();
    }
};
