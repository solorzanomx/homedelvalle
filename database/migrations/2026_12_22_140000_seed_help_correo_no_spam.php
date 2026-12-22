<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Que nuestros correos no lleguen a spam» (docs/funcionalidades/entregabilidad-correo.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/correo-no-spam.md');
        $base = DB::table('help_articles')->where('slug', 'cumpleanos')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (file_exists($file) && $base) {
            DB::table('help_articles')->updateOrInsert(['slug' => 'correo-no-spam'], [
                'help_category_id' => $base->help_category_id, 'title' => 'Que nuestros correos no lleguen a spam',
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'correo-no-spam')->delete();
    }
};
