<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: qué ve cada cliente en el Portal (docs/funcionalidades/portal-clientes.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/portal-clientes.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id') ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'portal-clientes'], [
            'help_category_id' => $catId, 'title' => 'Qué ve cada cliente en su Portal',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => 10, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'portal-clientes')->delete();
    }
};
