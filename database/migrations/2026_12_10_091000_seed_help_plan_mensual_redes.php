<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: Plan del mes en redes (docs/funcionalidades/redes-plan-mensual.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/plan-mensual-redes.md');
        $catId = DB::table('help_articles')->where('slug', 'publicar-en-redes')->value('help_category_id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'plan-mensual-redes'],
            [
                'help_category_id' => $catId,
                'title' => 'Plan del mes en redes: aprueba todo de una vez',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 7, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'plan-mensual-redes')->delete();
    }
};
