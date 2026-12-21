<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «La primera llamada: cómo la hacemos todos» (la misma estructura para cualquiera del equipo). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/primera-llamada.md');
        $base = DB::table('help_articles')->where('slug', 'seguimiento-de-predios')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'primera-llamada'], [
                'help_category_id' => $base->help_category_id, 'title' => 'La primera llamada: cómo la hacemos todos',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => max(0, ($base->sort_order ?? 1) - 1), 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'primera-llamada')->delete();
    }
};
