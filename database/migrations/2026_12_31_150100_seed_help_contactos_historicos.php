<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: contactos históricos de EasyBroker (2026-12-31). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/contactos-historicos.md');
        $catId = DB::table('help_categories')->where('slug', 'leads')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'contactos-historicos'],
            [
                'help_category_id' => $catId,
                'title'            => 'Contactos históricos: la base vieja de EasyBroker',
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
        DB::table('help_articles')->where('slug', 'contactos-historicos')->delete();
    }
};
