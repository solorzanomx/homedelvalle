<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: rama regularización de la ruta de la herencia en «Herencias» y en el manual de procedimientos (docs/funcionalidades/herencias-seguimiento.md). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['herencias-seguimiento', 'procedimientos-por-tipo-de-lead'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update([
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
