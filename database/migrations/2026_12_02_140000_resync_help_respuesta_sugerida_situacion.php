<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: la respuesta sugerida ahora es corta y dice de dónde viene (docs/funcionalidades/ai-respuesta-situacion.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/respuesta-sugerida-situacion.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'respuesta-sugerida-situacion')
            ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
    }

    public function down(): void {}
};
