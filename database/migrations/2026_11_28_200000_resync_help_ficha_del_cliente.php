<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "La ficha del cliente" (Fase 2: filtros de actividad, propiedades, documentos que faltan, portal). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ficha-del-cliente.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'ficha-del-cliente')->update([
            'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
