<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual: «Captar exclusivas por carta» (método paso a paso + qué hacer en el CRM; descargable en PDF). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/captar-exclusivas-por-carta.md');
        $catId = DB::table('help_categories')->where('slug', 'predios')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'captar-exclusivas-por-carta'],
            [
                'help_category_id' => $catId,
                'title' => 'Captar exclusivas por carta: el método paso a paso',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'captar-exclusivas-por-carta')->delete();
    }
};
