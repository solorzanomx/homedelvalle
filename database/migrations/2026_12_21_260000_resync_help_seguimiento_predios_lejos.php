<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: quien vive lejos (videollamada), predio que vale por terreno y análisis completo en línea. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seguimiento-de-predios.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'seguimiento-de-predios')->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
