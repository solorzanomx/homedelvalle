<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: «Escribir y contestar correos desde la ficha» con Redactar con IA y adjuntos. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/correo-desde-la-ficha.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'correo-desde-la-ficha')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
