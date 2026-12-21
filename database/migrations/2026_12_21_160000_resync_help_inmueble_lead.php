<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: Panorama de tu caso (🏠 el inmueble + SEDUVI) y manual de procedimientos (pedir dirección exacta). docs/funcionalidades/panorama-legal.md */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['panorama-de-tu-caso', 'procedimientos-por-tipo-de-lead'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
    }
};
