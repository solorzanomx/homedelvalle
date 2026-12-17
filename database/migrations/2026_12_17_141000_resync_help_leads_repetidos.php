<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: «Todas sus consultas en un solo lead» (docs/funcionalidades/leads-repetidos.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/leads-repetidos.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'leads-repetidos')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
