<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: «Si el propietario teme quedar atado a la exclusiva» (red de asesores y salida a los 60 días, 2026-12-27). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/flujo-captacion-exclusiva.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'flujo-captacion-exclusiva')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
