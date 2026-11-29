<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: "Para escriturar te falta" (docs/funcionalidades/vender-fase3.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/para-escriturar-te-falta.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'para-escriturar-te-falta'],
            [
                'help_category_id' => $catId,
                'title' => 'En venta: "Para escriturar te falta"',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 5, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'para-escriturar-te-falta')->delete();
    }
};
