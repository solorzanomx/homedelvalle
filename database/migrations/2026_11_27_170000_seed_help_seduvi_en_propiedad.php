<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: ficha de SEDUVI en la propiedad (por dirección o cuenta catastral). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seduvi-en-propiedad.md');
        if (! file_exists($file)) {
            return;
        }

        $catId = DB::table('help_categories')->where('slug', 'propiedades')->value('id');
        if (! $catId) {
            return;
        }

        $content = preg_replace('/^# .+\n+/', '', file_get_contents($file), 1);

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'seduvi-en-propiedad'],
            [
                'help_category_id' => $catId,
                'title'            => 'Ficha de SEDUVI en la propiedad (para valuar y proponer precio)',
                'content'          => $content,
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
        DB::table('help_articles')->where('slug', 'seduvi-en-propiedad')->delete();
    }
};
