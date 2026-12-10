<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual: protocolo para atender los leads de «Vende a desarrolladora» (descargable en PDF). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/atender-leads-vende-a-desarrolladora.md');
        $catId = DB::table('help_categories')->where('slug', 'predios')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'atender-leads-vende-a-desarrolladora'],
            [
                'help_category_id' => $catId,
                'title' => 'Atender los leads de «Vende a desarrolladora»: el protocolo',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'atender-leads-vende-a-desarrolladora')->delete();
    }
};
