<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de campañas de blog: captar exclusivas por carta: paquete de entrega. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/captar-exclusivas-por-carta.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'captar-exclusivas-por-carta')->update([
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
