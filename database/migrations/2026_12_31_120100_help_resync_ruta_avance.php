<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual: pedir avance, vencimientos y ventas en trámite (2026-12-31). Resync de ruta-a-la-escritura. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ruta-a-la-escritura.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'ruta-a-la-escritura')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
