<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de artículos del manual: subtipos del Observatorio (casa en condominio) en valuación y calculadora. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['valuacion-v3', 'calculadora-valor'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update([
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void {}
};
