<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: Herencias, cómo convertir al que usó la calculadora (docs/funcionalidades/herencias-seguimiento.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/herencias-seguimiento.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'herencias-seguimiento'],
            [
                'help_category_id' => $catId,
                'title' => 'Herencias: cómo convertir al que usó la calculadora',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 4, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'herencias-seguimiento')->delete();
    }
};
