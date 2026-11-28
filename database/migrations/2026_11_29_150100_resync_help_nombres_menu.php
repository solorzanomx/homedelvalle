<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de artículos que nombraban el menú viejo (Consulta de predios, Prospección de predios, Leads web). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['prospeccion-predios', 'consulta-predios-bj', 'analiza-tu-predio', 'leads-intentos-y-seguimiento'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update([
                    'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
