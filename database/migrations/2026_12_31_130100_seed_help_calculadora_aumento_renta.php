<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Artículo del manual: calculadora de aumento de renta (2026-12-31). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/calculadora-aumento-renta.md');
        $catId = DB::table('help_categories')->where('slug', 'rentas')->value('id')
            ?? DB::table('help_categories')->orderBy('sort_order')->value('id');
        if (! file_exists($file) || ! $catId) {
            return;
        }
        DB::table('help_articles')->updateOrInsert(
            ['slug' => 'calculadora-aumento-renta'],
            [
                'help_category_id' => $catId,
                'title'            => 'Calculadora de aumento de renta: qué hacer cuando INEGI publica la inflación',
                'content'          => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'sort_order'       => 0,
                'is_published'     => true,
                'view_count'       => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'calculadora-aumento-renta')->delete();
    }
};
