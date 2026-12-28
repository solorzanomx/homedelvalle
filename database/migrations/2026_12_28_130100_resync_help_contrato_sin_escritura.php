<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: contrato sin escritura, declaración bajo protesta con cuenta catastral (2026-12-28). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/contrato-arrendamiento-2027.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'contrato-arrendamiento-2027')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
