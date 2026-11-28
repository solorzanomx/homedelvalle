<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Artículo nuevo "Registrar intentos y el próximo seguimiento de un lead" + resync del procedimiento
 * oficial (seguimiento-de-leads), que ahora remite a él. Ojo: NO reutilizar el slug
 * seguimiento-de-leads para otra cosa — es EL procedimiento (2026_07_17_070000).
 */
return new class extends Migration
{
    public function up(): void
    {
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        $nuevo = database_path('seeders/help-articles/leads-intentos-y-seguimiento.md');
        if ($catId && file_exists($nuevo)) {
            DB::table('help_articles')->updateOrInsert(
                ['slug' => 'leads-intentos-y-seguimiento'],
                [
                    'help_category_id' => $catId,
                    'title' => 'Registrar intentos y el próximo seguimiento de un lead',
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($nuevo), 1),
                    'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }

        $oficial = database_path('seeders/help-articles/seguimiento-de-leads.md');
        if ($catId && file_exists($oficial)) {
            DB::table('help_articles')->where('slug', 'seguimiento-de-leads')->update([
                'help_category_id' => $catId,
                'title' => 'Seguimiento de leads: el procedimiento oficial',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($oficial), 1),
                'sort_order' => 0,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'leads-intentos-y-seguimiento')->delete();
    }
};
