<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: datos de la familia (👪) en la Ruta de la herencia (docs/funcionalidades/herencias-seguimiento.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/herencias-seguimiento.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'herencias-seguimiento')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
