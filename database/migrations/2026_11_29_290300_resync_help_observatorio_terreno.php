<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: Observatorio y Opinión de Valor (valor por terreno). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/observatorio-y-valuacion.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'observatorio-y-valuacion')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
