<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Grupos de WhatsApp: folio y ícono de cada caso» (docs/funcionalidades/grupos-whatsapp.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/grupos-whatsapp.md');
        $base = DB::table('help_articles')->where('slug', 'panorama-de-tu-caso')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'grupos-whatsapp'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Grupos de WhatsApp: folio y ícono de cada caso',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'grupos-whatsapp')->delete();
    }
};
