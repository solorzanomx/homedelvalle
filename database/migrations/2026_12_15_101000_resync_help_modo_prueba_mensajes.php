<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: modo prueba — «Detenido» vs «Fallido» en Mensajes y la cartera en espera (revisión de Marketing 2026-12-15). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/modo-prueba-correos.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'modo-prueba-correos')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
