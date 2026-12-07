<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: oferta de compra desde el Portal (docs/funcionalidades/oferta-desde-portal.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/oferta-desde-portal.md');
        $catId = DB::table('help_categories')->where('slug', 'operaciones')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'oferta-desde-portal'], [
            'help_category_id' => $catId, 'title' => 'Oferta de compra desde el Portal del comprador',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 7, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'oferta-desde-portal')->delete();
    }
};
