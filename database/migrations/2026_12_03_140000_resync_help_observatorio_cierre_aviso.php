<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo del cierre mensual del Observatorio: aviso cuando algo espera revisión. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/observatorio-cierre-mensual.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'observatorio-cierre-mensual')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
