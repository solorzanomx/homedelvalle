<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo del modo prueba: pausar envíos a un solo cliente (2026-12-07). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/modo-prueba-correos.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'modo-prueba-correos')->update([
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
