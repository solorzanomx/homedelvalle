<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de Tareas: el clic lleva al contexto, ✎ para editar (2026-12-31). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/tareas.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'tareas-que-te-toca-hoy')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
