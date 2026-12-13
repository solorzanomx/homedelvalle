<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de la app del celular: confirmar sin clic, no llegó y lo está pensando (docs/funcionalidades/agendar-visitas.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seguimiento-movil.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'seguimiento-movil')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
