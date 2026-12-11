<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: Qué compradores acepta el dueño (docs/funcionalidades/compradores-que-acepta.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/compradores-que-acepta.md');
        $catId = DB::table('help_categories')->where('slug', 'venta')->value('id') ?? DB::table('help_categories')->where('slug', 'captacion')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'compradores-que-acepta'],
            [
                'help_category_id' => $catId,
                'title' => 'Qué compradores acepta el dueño (y qué tiene que tener listo)',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 2, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'compradores-que-acepta')->delete();
    }
};
