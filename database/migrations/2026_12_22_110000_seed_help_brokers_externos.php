<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Brokers Externos: el cuestionario y sus credenciales» (docs/funcionalidades/brokers-externos.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/brokers-externos.md');
        $base = DB::table('help_articles')->where('slug', 'leads-easybroker-portales')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'brokers-externos'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Brokers Externos: el cuestionario y sus credenciales',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'brokers-externos')->delete();
    }
};
