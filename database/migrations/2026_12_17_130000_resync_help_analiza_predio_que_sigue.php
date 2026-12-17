<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Analiza tu predio" (correo con resumen, todo como estimado preliminar). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/analiza-tu-predio.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'analiza-tu-predio')->update([
            'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
