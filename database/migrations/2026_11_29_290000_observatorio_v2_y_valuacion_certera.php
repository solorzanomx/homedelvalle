<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observatorio v2 + valuación más certera (2026-11-29) — docs/funcionalidades/observatorio-y-valuacion.md
 *  - market_comparables guarda CADA anuncio que trae la búsqueda mensual (antes se tiraban tras promediar):
 *    zona, operación, antigüedad, periodo, url. Las estadísticas se calculan en PHP sobre los últimos 90 días.
 *  - property_valuations.base_meta: de dónde salió la base (fuente, n, periodo, comparables usados).
 *  - property_valuations.archived_at: archivar valuaciones de prueba sin borrarlas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_comparables', function (Blueprint $t) {
            if (! Schema::hasColumn('market_comparables', 'market_zone_id')) {
                $t->unsignedBigInteger('market_zone_id')->nullable()->after('market_colonia_id');
                $t->string('operation_type', 10)->default('sale')->after('property_type');
                $t->string('age_category', 10)->nullable()->after('age_years');
                $t->string('colonia_raw', 120)->nullable()->after('address_hint');
                $t->date('period')->nullable()->after('transaction_date');
                $t->index(['market_zone_id', 'operation_type', 'property_type', 'period'], 'mc_zona_op_tipo_periodo');
            }
        });
        Schema::table('property_valuations', function (Blueprint $t) {
            if (! Schema::hasColumn('property_valuations', 'base_meta')) {
                $t->json('base_meta')->nullable();
                $t->timestamp('archived_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('property_valuations', fn (Blueprint $t) => $t->dropColumn(['base_meta', 'archived_at']));
        Schema::table('market_comparables', function (Blueprint $t) {
            $t->dropIndex('mc_zona_op_tipo_periodo');
            $t->dropColumn(['market_zone_id', 'operation_type', 'age_category', 'colonia_raw', 'period']);
        });
    }
};
