<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: contrato de arrendamiento Vivienda CDMX 2027 y Word para revisión legal (2026-12-27). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/contrato-arrendamiento-2027.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%renta%')->orderBy('id')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'contrato-arrendamiento-2027'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Generar el contrato de arrendamiento y mandarlo a revisión legal',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 2, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'contrato-arrendamiento-2027')->delete();
    }
};
