<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync del artículo "Ficha de SEDUVI en la propiedad" (elegir la unidad en condominio). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/seduvi-en-propiedad.md');
        if (! file_exists($file)) {
            return;
        }
        DB::table('help_articles')->where('slug', 'seduvi-en-propiedad')->update([
            'content'    => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
};
