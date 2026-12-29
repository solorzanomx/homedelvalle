<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: pagarés con el aval «por aval de» y «solidariamente» (2026-12-29). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/pagares.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'pagares')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
