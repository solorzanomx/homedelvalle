<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Oferta firmada por DocuSign y qué pasa al aceptarla» (docs/funcionalidades/oferta-firmada-y-aceptada.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/oferta-firmada-y-aceptada.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%oferta%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'oferta-firmada-y-aceptada'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Oferta firmada por DocuSign y qué pasa al aceptarla',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'oferta-firmada-y-aceptada')->delete();
    }
};
