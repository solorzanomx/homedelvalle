<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual: la promesa da continuidad a la carta oferta aceptada (2026-12-30). Resync de promesa-compraventa-2027. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/promesa-compraventa-2027.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'promesa-compraventa-2027')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
