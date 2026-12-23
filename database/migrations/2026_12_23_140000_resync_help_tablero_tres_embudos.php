<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: Tablero del negocio revisado y tres embudos (dueños, compradores e inquilinos, legal) (2026-12-23). */
return new class extends Migration
{
    public function up(): void
    {
        $catId = DB::table('help_categories')->where('slug', 'negocio')->value('id');
        foreach (['tablero-negocio' => 'Negocio: cómo va Home del Valle', 'embudo-por-canal' => 'Embudo por canal: qué canal trae dinero'] as $slug => $titulo) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (! file_exists($file)) {
                continue;
            }
            $contenido = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);
            if (DB::table('help_articles')->where('slug', $slug)->exists()) {
                DB::table('help_articles')->where('slug', $slug)->update(['content' => $contenido, 'title' => $titulo, 'updated_at' => now()]);
            } elseif ($catId) {
                DB::table('help_articles')->insert(['slug' => $slug, 'help_category_id' => $catId, 'title' => $titulo, 'content' => $contenido,
                    'sort_order' => 0, 'is_published' => true, 'view_count' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
    }
};
