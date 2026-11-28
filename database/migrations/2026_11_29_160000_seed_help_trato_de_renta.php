<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo "Rentas: cuándo empieza el trato con el inquilino" + resync de "Cómo está organizado el CRM". */
return new class extends Migration
{
    public function up(): void
    {
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id');
        $file = database_path('seeders/help-articles/trato-de-renta.md');
        if ($catId && file_exists($file)) {
            DB::table('help_articles')->updateOrInsert(
                ['slug' => 'trato-de-renta'],
                [
                    'help_category_id' => $catId,
                    'title' => 'Rentas: cuándo empieza el trato con el inquilino',
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'sort_order' => 0, 'is_published' => true, 'view_count' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
        $org = database_path('seeders/help-articles/como-esta-organizado-el-crm.md');
        if (file_exists($org)) {
            DB::table('help_articles')->where('slug', 'como-esta-organizado-el-crm')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($org), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'trato-de-renta')->delete();
    }
};
