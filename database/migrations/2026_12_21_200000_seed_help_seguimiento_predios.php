<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Cómo dar seguimiento a los leads de Analiza tu predio» + resync del manual (docs/funcionalidades/secuencias-predio.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seguimiento-de-predios.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%predio%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'seguimiento-de-predios'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Cómo dar seguimiento a los leads de «Analiza tu predio»',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $man = database_path('seeders/help-articles/procedimientos-por-tipo-de-lead.md');
        if (file_exists($man)) {
            DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($man), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'seguimiento-de-predios')->delete();
    }
};
