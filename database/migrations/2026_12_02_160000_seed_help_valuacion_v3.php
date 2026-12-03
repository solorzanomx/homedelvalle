<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: cómo calcula la Opinión de Valor con la Valuación v3 (docs/funcionalidades/observatorio-y-valuacion.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/valuacion-v3.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'valuacion-v3'],
            [
                'help_category_id' => $catId,
                'title' => 'Cómo calcula la Opinión de Valor (desde diciembre 2026)',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 21, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'valuacion-v3')->delete();
    }
};
