<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: cartas de casa como residencia y de departamentos en «Captar exclusivas por carta» (docs/funcionalidades/prospeccion-predios.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/captar-exclusivas-por-carta.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'captar-exclusivas-por-carta')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
