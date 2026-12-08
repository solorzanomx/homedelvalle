<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Oferta desde el Portal": quien ya visitó oferta solo y apartado opcional (2026-12-08). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/oferta-desde-portal.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'oferta-desde-portal')->update([
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
