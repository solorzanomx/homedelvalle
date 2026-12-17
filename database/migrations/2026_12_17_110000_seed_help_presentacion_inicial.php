<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Presentación Inicial: qué le contesta al dueño» (docs/funcionalidades/presentacion-datos-reales.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/presentacion-inicial.md');
        $base = DB::table('help_articles')->where('slug', 'compradores-que-acepta')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'presentacion-inicial'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Presentación Inicial: qué le contesta al dueño',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'presentacion-inicial')->delete();
    }
};
