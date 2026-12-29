<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: contrato con lo permanente de otro trato sirve en el siguiente (2026-12-29). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/documentos-por-inmueble.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'documentos-por-inmueble')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
