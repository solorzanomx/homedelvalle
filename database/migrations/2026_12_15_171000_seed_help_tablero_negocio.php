<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Negocio: cómo va Home del Valle» (docs/funcionalidades/tablero-negocio.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/tablero-negocio.md');
        $base = DB::table('help_articles')->where('slug', 'como-esta-organizado-el-crm')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'tablero-negocio'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Negocio: cómo va Home del Valle',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'tablero-negocio')->delete();
    }
};
