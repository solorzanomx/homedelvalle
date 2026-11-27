<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Consulta de predios BJ (ficha por dirección: SEDUVI + catastro). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/consulta-predios-bj.md');
        if (! file_exists($file)) {
            return;
        }

        $catId = DB::table('help_categories')->where('slug', 'predios')->value('id');
        if (! $catId) {
            return;
        }

        $content = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'consulta-predios-bj'],
            [
                'help_category_id' => $catId,
                'title'            => 'Consulta de predios: niveles, potencial y m² de cada depto',
                'content'          => $content,
                'sort_order'       => 0,
                'is_published'     => true,
                'view_count'       => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'consulta-predios-bj')->delete();
    }
};
