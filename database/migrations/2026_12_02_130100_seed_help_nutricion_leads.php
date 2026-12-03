<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: pedir datos y nutrición de leads (docs/funcionalidades/nutricion-leads.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/nutricion-leads.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'nutricion-leads'],
            [
                'help_category_id' => $catId,
                'title' => 'Pedir nombre y correo, y nutrir a los leads que todavía no deciden',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 8, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'nutricion-leads')->delete();
    }
};
