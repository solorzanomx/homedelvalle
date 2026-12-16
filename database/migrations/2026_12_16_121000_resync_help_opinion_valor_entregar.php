<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync de «Opinión de Valor: ligarla a tu cliente y enviársela»: ahora explica 📖 Incluir el artículo (2026-12-16). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/opinion-valor-entregar.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'opinion-valor-entregar')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
