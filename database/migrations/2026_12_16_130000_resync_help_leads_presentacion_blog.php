<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: presentación tranquila para leads del blog en «Leads: intentos y seguimiento» (docs/funcionalidades/leads-seguimiento.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/leads-intentos-y-seguimiento.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'leads-intentos-y-seguimiento')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
