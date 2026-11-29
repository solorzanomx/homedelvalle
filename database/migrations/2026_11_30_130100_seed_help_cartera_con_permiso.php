<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: Cartera con permiso (docs/funcionalidades/cartera-con-permiso.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/cartera-con-permiso.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'cartera-con-permiso'],
            [
                'help_category_id' => $catId,
                'title' => 'Cartera con permiso: "¿Te aviso de opciones parecidas?"',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 6, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'cartera-con-permiso')->delete();
    }
};
