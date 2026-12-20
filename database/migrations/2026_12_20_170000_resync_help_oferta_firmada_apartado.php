<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: «Oferta firmada por DocuSign…» con el recibo de apartado firmado fuera. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/oferta-firmada-y-aceptada.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'oferta-firmada-y-aceptada')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
