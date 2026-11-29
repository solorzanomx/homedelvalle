<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de "Trato de renta: qué falta para entregar y cobros" (garantía obligado solidario + pagarés). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/trato-renta-cobros.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'trato-renta-cobros')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
