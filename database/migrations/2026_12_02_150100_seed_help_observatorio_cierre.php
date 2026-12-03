<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: cierre mensual del Observatorio v3 (docs/funcionalidades/observatorio-y-valuacion.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/observatorio-cierre-mensual.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'observatorio-cierre-mensual'],
            [
                'help_category_id' => $catId,
                'title' => 'Observatorio de precios: cierre del mes y revisión',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 20, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'observatorio-cierre-mensual')->delete();
    }
};
