<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: «Modo llamada y Panorama de tu caso» — dos personas a la vez y juicio en curso (docs/funcionalidades/panorama-legal.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/panorama-de-tu-caso.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'panorama-de-tu-caso')->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
