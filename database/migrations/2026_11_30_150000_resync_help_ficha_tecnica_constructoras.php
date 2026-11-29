<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo de la ficha técnica (obra nueva de la zona, gravamen con certificado, esquemas, WhatsApp). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ficha-tecnica-constructoras.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'ficha-tecnica-constructoras')->update([
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
