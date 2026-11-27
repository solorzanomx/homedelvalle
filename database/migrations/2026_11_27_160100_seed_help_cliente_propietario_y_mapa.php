<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: alta de propietario con su inmueble + liga de Google Maps. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/cliente-propietario-y-mapa.md');
        if (! file_exists($file)) {
            return;
        }

        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! $catId) {
            return;
        }

        $content = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'cliente-propietario-y-mapa'],
            [
                'help_category_id' => $catId,
                'title'            => 'Dar de alta a un propietario con su inmueble (y el mapa de Google)',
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
        DB::table('help_articles')->where('slug', 'cliente-propietario-y-mapa')->delete();
    }
};
