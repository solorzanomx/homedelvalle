<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prospección (2026-11-28, reporte de Alejandro): predios enormes con poca construcción salían arriba
 * porque catastro solo cubría una parte del lote de SEDUVI (cruce parcial). `cobertura` = terreno de
 * catastro / terreno de SEDUVI; fuera de 0.6–1.7 el cruce es dudoso y no suma puntos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predio_prospectos', function (Blueprint $t) {
            $t->decimal('cobertura', 6, 2)->nullable()->after('cuentas');
            $t->boolean('cruce_dudoso')->default(false)->after('cobertura')->index();
        });
    }

    public function down(): void
    {
        Schema::table('predio_prospectos', function (Blueprint $t) {
            $t->dropColumn(['cobertura', 'cruce_dudoso']);
        });
    }
};
