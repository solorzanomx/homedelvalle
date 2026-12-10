<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual de procedimientos por tipo de lead (generado desde App\Support\ProtocoloLeads, la misma fuente que la respuesta con IA). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/procedimientos-por-tipo-de-lead.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'procedimientos-por-tipo-de-lead'],
            [
                'help_category_id' => $catId,
                'title' => 'Cómo atender cada tipo de lead: el manual de procedimientos',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')->delete();
    }
};
