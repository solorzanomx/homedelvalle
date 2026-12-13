<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: contacto por WhatsApp y teléfono desde la ficha de un inmueble (docs/funcionalidades/contacto-desde-ficha-inmueble.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/contacto-desde-ficha-inmueble.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'contacto-desde-ficha-inmueble'],
            [
                'help_category_id' => $catId,
                'title' => 'Contacto por WhatsApp y teléfono desde la ficha de un inmueble',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 3, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'contacto-desde-ficha-inmueble')->delete();
    }
};
