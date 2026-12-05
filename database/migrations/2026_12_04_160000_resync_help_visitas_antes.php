<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de visitas: aviso al agendar, recordatorio del día, cambiar fecha / cancelar / borrar. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/visitas-opinion-promocion.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'visitas-opinion-promocion')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
