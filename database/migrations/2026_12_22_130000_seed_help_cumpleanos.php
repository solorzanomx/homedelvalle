<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Cumpleaños: felicitamos a todos» + resync del de Brokers Externos. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/cumpleanos.md');
        $base = DB::table('help_articles')->where('slug', 'brokers-externos')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'cumpleanos'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Cumpleaños: felicitamos a todos',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'cumpleanos')->delete();
    }
};
