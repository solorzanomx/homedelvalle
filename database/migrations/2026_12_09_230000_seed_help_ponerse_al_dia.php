<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo de Ayuda: Ponerse al día con los leads sin atender (docs/funcionalidades/rezago-leads.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/ponerse-al-dia-leads.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'ponerse-al-dia-leads'],
            [
                'help_category_id' => $catId,
                'title' => 'Ponerse al día con los leads sin atender',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 1, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'ponerse-al-dia-leads')->delete();
    }
};
