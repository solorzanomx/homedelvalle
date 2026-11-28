<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Dar de alta a un propietario con su inmueble" (ahora también al editar el cliente). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/cliente-propietario-y-mapa.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'cliente-propietario-y-mapa')->update([
            'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
