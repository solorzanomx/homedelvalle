<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: subir documentos de identidad directo al perfil del cliente. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/documentos-identidad-cliente.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'documentos-identidad-cliente'],
            [
                'help_category_id' => $catId,
                'title' => 'Subir documentos de identidad directo al perfil del cliente',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'documentos-identidad-cliente')->delete();
    }
};
