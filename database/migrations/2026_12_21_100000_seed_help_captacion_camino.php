<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «La ficha de captación: en qué va y qué sigue» (docs/funcionalidades/captacion-camino.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/captacion-camino.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%captac%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'captacion-camino'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'La ficha de captación: en qué va y qué sigue',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'captacion-camino')->delete();
    }
};
