<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de "Rentas: cuándo empieza el trato con el inquilino" (botón Captar en renta). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/trato-de-renta.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'trato-de-renta')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
