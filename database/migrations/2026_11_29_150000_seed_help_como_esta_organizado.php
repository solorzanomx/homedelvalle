<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: "Cómo está organizado el CRM" (menú en el orden del trabajo, 2026-11-29). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/como-esta-organizado-el-crm.md');
        $catId = DB::table('help_categories')->where('slug', 'primeros-pasos')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'como-esta-organizado-el-crm'],
            [
                'help_category_id' => $catId,
                'title' => 'Cómo está organizado el CRM',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'como-esta-organizado-el-crm')->delete();
    }
};
