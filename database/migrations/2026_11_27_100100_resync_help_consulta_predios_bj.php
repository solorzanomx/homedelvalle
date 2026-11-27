<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Consulta de predios" — agrega la sección "Valuar con estos datos". */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/consulta-predios-bj.md');
        if (! file_exists($file)) {
            return;
        }

        $content = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);

        DB::table('help_articles')->where('slug', 'consulta-predios-bj')->update([
            'content'    => $content,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Sin reversa: el contenido anterior no se conserva.
    }
};
