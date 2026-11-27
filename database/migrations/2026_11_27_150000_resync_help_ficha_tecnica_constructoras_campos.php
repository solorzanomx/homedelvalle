<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Ficha técnica para constructoras" — guía de restricciones/colindancias/servicios/situación legal. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ficha-tecnica-constructoras.md');
        if (! file_exists($file)) {
            return;
        }
        $content = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);
        DB::table('help_articles')->where('slug', 'ficha-tecnica-constructoras')->update([
            'content'    => $content,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
