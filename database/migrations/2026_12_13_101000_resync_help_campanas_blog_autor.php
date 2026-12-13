<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de Campañas IA: autor del blog y compartidos (docs/funcionalidades/blog-autor-y-compartidos.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/campanas-blog-ia.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'campanas-blog-ia')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
