<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo «Plan del mes en redes»: fechas importantes y días festivos (docs/funcionalidades/redes-plan-mensual.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/plan-mensual-redes.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'plan-mensual-redes')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
