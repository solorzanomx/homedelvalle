<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: el artículo de entrega ahora explica los comprobantes de los cobros (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/entrega-y-contrato-firmado.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'entrega-y-contrato-firmado')->update([
                'title' => 'Entrega de llaves, contrato firmado en papel y comprobantes de pago',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
