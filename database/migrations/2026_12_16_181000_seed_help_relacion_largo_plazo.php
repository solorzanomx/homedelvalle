<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Relación a largo plazo» (docs/funcionalidades/relacion-largo-plazo.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/relacion-largo-plazo.md');
        $base = DB::table('help_articles')->where('slug', 'leads-intentos-y-seguimiento')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'relacion-largo-plazo'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Relación a largo plazo: que nunca se olviden de nosotros',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'relacion-largo-plazo')->delete();
    }
};
