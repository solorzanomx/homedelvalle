<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: Brokers externos sin recordatorios por correo, tarea de WhatsApp (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/brokers-externos.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'brokers-externos')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
