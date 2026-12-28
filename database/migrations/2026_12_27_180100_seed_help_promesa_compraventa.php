<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ayuda: Armar la promesa de compraventa (2026-12-27). Junto a los artículos de venta. */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/promesa-compraventa-2027.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%venta%')->orderBy('id')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'promesa-compraventa-2027'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Armar la promesa de compraventa',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 2, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'promesa-compraventa-2027')->delete();
    }
};
