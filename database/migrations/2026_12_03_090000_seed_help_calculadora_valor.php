<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: calculadora "¿Cuánto vale tu inmueble?" (docs/funcionalidades/calculadora-valor.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/calculadora-valor.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'calculadora-valor'], [
            'help_category_id' => $catId, 'title' => 'Calculadora «¿Cuánto vale tu inmueble?»',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 9, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'calculadora-valor')->delete();
    }
};
