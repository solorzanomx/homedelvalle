<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo Estrategia del anuncio: predio para constructora y paquete para la cartera. */
return new class extends Migration
{
    public function up(): void
    {
        $path = database_path('seeders/help-articles/estrategia-anuncio.md');
        if (is_file($path) && DB::getSchemaBuilder()->hasTable('help_articles')) {
            DB::table('help_articles')->where('slug', 'estrategia-anuncio')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($path), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
