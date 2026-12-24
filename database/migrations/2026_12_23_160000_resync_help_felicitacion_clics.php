<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: clics, bajas y «suppressed» en la felicitación de temporada (2026-12-23). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/felicitacion-temporada.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'felicitacion-temporada')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
