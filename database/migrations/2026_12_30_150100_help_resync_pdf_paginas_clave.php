<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo «páginas clave»: esperar a que aparezcan las páginas y aviso si no se sube (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/pdf-paginas-clave.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'pdf-paginas-clave')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
