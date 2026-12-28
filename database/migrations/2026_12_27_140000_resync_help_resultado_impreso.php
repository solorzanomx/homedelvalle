<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: resultado impreso para la dueña que no entra al Portal y su respuesta registrada (2026-12-27). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/resultado-investigacion-duena.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'resultado-investigacion-duena')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
