<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: manual de procedimientos — heredero que usó «Analiza tu predio» se atiende por su predio (lead 386). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/procedimientos-por-tipo-de-lead.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
