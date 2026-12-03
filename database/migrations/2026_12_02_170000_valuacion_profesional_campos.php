<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Valuación profesional, Fase 1 (2026-12-02, docs/funcionalidades/observatorio-y-valuacion.md):
 *  - input_m2_exterior: terraza / roof / jardín PRIVADOS (se ponderan al 50% del m² interior, práctica CDMX).
 *  - input_water_supply: cisterna | tinaco | insuficiente (antes "cisterna" era sí/no y "no" no distinguía de "no se capturó").
 *  - input_legal_status admite 'succession' (sucesión en trámite) — es texto, no requiere cambio de columna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_valuations', function (Blueprint $t) {
            if (! Schema::hasColumn('property_valuations', 'input_m2_exterior')) {
                $t->decimal('input_m2_exterior', 8, 2)->nullable();
                $t->string('input_water_supply', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('property_valuations', fn (Blueprint $t) => $t->dropColumn(['input_m2_exterior', 'input_water_supply']));
    }
};
