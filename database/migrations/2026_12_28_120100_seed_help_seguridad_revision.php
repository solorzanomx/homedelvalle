<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: revisión automática de seguridad (2026-12-28). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seguridad-revision.md');
        $catId = DB::table('help_categories')->where('slug', 'configuracion')->value('id')
            ?? DB::table('help_categories')->where('slug', 'primeros-pasos')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'seguridad-revision'],
            [
                'help_category_id' => $catId,
                'title'            => 'Seguridad: la revisión automática del CRM',
                'content'          => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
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
        DB::table('help_articles')->where('slug', 'seguridad-revision')->delete();
    }
};
