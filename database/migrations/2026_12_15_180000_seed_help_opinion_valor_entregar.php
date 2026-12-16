<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Opinión de Valor: ligarla a tu cliente y enviársela» (docs/funcionalidades/opinion-valor-entrega.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/opinion-valor-entregar.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%valor%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'opinion-valor-entregar'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Opinión de Valor: ligarla a tu cliente y enviársela',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'opinion-valor-entregar')->delete();
    }
};
