<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blog (2026-12-31, docs/funcionalidades/calculadora-aumento-renta.md):
 *  - Inflación anual que usa la calculadora de aumento de renta: la ÚLTIMA publicada por INEGI (INPC). Se actualiza con
 *    `php artisan rentas:inflacion`. Arranca con noviembre de 2026 = 3.88 % (INEGI, publicado en diciembre), marcada
 *    como estimado hasta que salga la de diciembre (el tope oficial del art. 2448-D para 2027).
 *  - Calculadora de sucesión en «Mi familiar murió sin testamento» (Alejandro, 2026-12-31): 690 vistas y 0 leads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('site_settings', 'inflacion_anual_pct')) {
                $t->decimal('inflacion_anual_pct', 5, 2)->nullable();
                $t->string('inflacion_periodo', 40)->nullable();
                $t->boolean('inflacion_oficial')->default(false);
            }
        });
        DB::table('site_settings')->whereNull('inflacion_anual_pct')->update([
            'inflacion_anual_pct' => 3.88, 'inflacion_periodo' => 'noviembre de 2026', 'inflacion_oficial' => false,
        ]);
        if (Schema::hasColumn('posts', 'show_succession_calculator')) {
            DB::table('posts')->where('slug', 'propiedad-sin-testamento-cdmx-como-regularizar-vender-2026')->update(['show_succession_calculator' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('site_settings', fn(Blueprint $t) => $t->dropColumn(['inflacion_anual_pct', 'inflacion_periodo', 'inflacion_oficial']));
    }
};
