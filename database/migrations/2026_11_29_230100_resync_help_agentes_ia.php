<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de "Agentes de IA: modelo y razonamiento" (sección Para gastar poco). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/agentes-ia.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'agentes-ia-modelo-razonamiento')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
