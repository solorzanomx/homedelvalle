<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo "Modo prueba: correos detenidos" + resync de leads-intentos-y-seguimiento (cadencia 0/3/7/14). */
return new class extends Migration
{
    public function up(): void
    {
        $catId = DB::table('help_categories')->where('slug', 'configuracion')->value('id');
        $file = database_path('seeders/help-articles/modo-prueba-correos.md');
        if ($catId && file_exists($file)) {
            DB::table('help_articles')->updateOrInsert(
                ['slug' => 'modo-prueba-correos'],
                [
                    'help_category_id' => $catId,
                    'title' => 'Modo prueba: correos a leads y clientes detenidos',
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }

        $leads = database_path('seeders/help-articles/leads-intentos-y-seguimiento.md');
        if (file_exists($leads)) {
            DB::table('help_articles')->where('slug', 'leads-intentos-y-seguimiento')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($leads), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'modo-prueba-correos')->delete();
    }
};
