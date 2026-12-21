<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Modo llamada y Panorama de tu caso» + resync del manual de procedimientos (cotización abierta). docs/funcionalidades/panorama-legal.md */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/panorama-de-tu-caso.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%herencia%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'panorama-de-tu-caso'], [
                'help_category_id' => $base->help_category_id,
                'title' => 'Modo llamada y «Panorama de tu caso» (herencias y casos legales)',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $man = database_path('seeders/help-articles/procedimientos-por-tipo-de-lead.md');
        if (file_exists($man)) {
            DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($man), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'panorama-de-tu-caso')->delete();
    }
};
