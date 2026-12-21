<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo «Escribir y contestar correos desde la ficha del cliente» (docs/funcionalidades/correo-desde-la-ficha.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/correo-desde-la-ficha.md');
        $base = DB::table('help_articles')->where('slug', 'like', '%cliente%')->first() ?? DB::table('help_articles')->orderBy('id')->first();
        if (! file_exists($file) || ! $base) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(['slug' => 'correo-desde-la-ficha'], [
            'help_category_id' => $base->help_category_id,
            'title' => 'Escribir y contestar correos desde la ficha del cliente',
            'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'sort_order' => ($base->sort_order ?? 0) + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'correo-desde-la-ficha')->delete();
    }
};
