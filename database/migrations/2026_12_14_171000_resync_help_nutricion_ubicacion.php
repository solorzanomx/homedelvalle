<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: nutrición según la ubicación del inmueble (docs/funcionalidades/nutricion-leads.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/nutricion-leads.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'nutricion-leads')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
