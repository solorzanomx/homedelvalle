<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: la ficha del cliente (resumen, tratos y pendientes). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ficha-del-cliente.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'ficha-del-cliente'],
            [
                'help_category_id' => $catId,
                'title' => 'La ficha del cliente: en qué va y qué sigue',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'ficha-del-cliente')->delete();
    }
};
