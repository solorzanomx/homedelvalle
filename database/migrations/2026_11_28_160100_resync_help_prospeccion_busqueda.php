<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Prospección de predios" (buscar una casa: número, vecinos, ubicación, notas). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/prospeccion-predios.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'prospeccion-predios')->update([
            'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
