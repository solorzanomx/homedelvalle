<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de "INE con frente y vuelta en un solo archivo" (aprobar desde la ficha, expediente del vendedor). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ine-frente-y-vuelta.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'ine-frente-y-vuelta')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
