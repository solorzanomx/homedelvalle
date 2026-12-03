<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: la Opinión de Valor ahora homologa por comparable (método SHF) — docs/funcionalidades/observatorio-y-valuacion.md. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/valuacion-v3.md');
        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'valuacion-v3'], [
            'help_category_id' => $catId, 'title' => 'Cómo calcula la Opinión de Valor (desde diciembre 2026)',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 21, 'is_published' => true, 'updated_at' => now(), 'created_at' => now(),
        ]);
    }

    public function down(): void {}
};
