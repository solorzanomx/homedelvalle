<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: el artículo de la Opinión de Valor describe el nuevo PDF (Fase 2) — docs/funcionalidades/observatorio-y-valuacion.md. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/valuacion-v3.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'valuacion-v3')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void {}
};
