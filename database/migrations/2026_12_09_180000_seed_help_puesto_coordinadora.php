<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Manual del puesto: Coordinadora de atención a propietarios (quien contesta los leads del sitio; descargable en PDF). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/puesto-coordinadora-atencion-propietarios.md');
        $catId = DB::table('help_categories')->where('slug', 'clientes-leads')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }

        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'puesto-coordinadora-atencion-propietarios'],
            [
                'help_category_id' => $catId,
                'title' => 'Coordinadora de atención a propietarios: el manual del puesto',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'puesto-coordinadora-atencion-propietarios')->delete();
    }
};
