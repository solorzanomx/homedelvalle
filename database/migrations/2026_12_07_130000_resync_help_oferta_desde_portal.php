<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Oferta de compra desde el Portal": camino del comprador y confirmar sin contraseña (2026-12-07). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/oferta-desde-portal.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'oferta-desde-portal')->update([
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
