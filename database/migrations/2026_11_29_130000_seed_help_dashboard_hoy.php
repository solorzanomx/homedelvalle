<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: el dashboard "qué hacer hoy". */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/dashboard-hoy.md');
        $catId = DB::table('help_categories')->where('slug', 'primeros-pasos')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'dashboard-hoy'],
            [
                'help_category_id' => $catId,
                'title' => 'El dashboard: qué hacer hoy',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'dashboard-hoy')->delete();
    }
};
