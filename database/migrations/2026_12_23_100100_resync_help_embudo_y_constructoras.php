<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: embudo con cita / opinión entregada / exclusiva firmada y rango de fechas, y criterios de constructoras (2026-12-23). */
return new class extends Migration
{
    public function up(): void
    {
        $catId = DB::table('help_categories')->where('slug', 'negocio')->value('id');
        if (! $catId) {
            return;
        }
        foreach (['embudo-por-canal' => ['Embudo por canal: qué canal trae dinero', 1], 'criterios-constructoras' => ['Qué compra cada constructora (criterios por escrito)', 2]] as $slug => [$titulo, $orden]) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (! file_exists($file)) {
                continue;
            }
            $contenido = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);
            if (DB::table('help_articles')->where('slug', $slug)->exists()) {
                DB::table('help_articles')->where('slug', $slug)->update(['content' => $contenido, 'title' => $titulo, 'updated_at' => now()]);
            } else {
                DB::table('help_articles')->insert(['slug' => $slug, 'help_category_id' => $catId, 'title' => $titulo, 'content' => $contenido,
                    'sort_order' => $orden, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'criterios-constructoras')->delete();
    }
};
