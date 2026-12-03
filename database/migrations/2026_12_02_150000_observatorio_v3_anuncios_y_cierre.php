<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observatorio v3 (2026-12-02) — docs/funcionalidades/observatorio-y-valuacion.md
 *  - market_comparables: cada anuncio de portal con su número (portal + portal_id, sin repetir), cuándo se vio por
 *    primera y última vez, historial de precio, cuota y cuándo se leyó su ficha (la antigüedad no se vuelve a pedir).
 *  - market_zone_snapshots: cierre mensual con revisión. Un dato de anuncios reales se publica (publicado_at) solo
 *    si cambió ≤ 8% contra el anterior; si no, queda retenido para que el broker lo apruebe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_comparables', function (Blueprint $t) {
            if (! Schema::hasColumn('market_comparables', 'portal')) {
                $t->string('portal', 40)->nullable();
                $t->string('portal_id', 40)->nullable();
                $t->timestamp('first_seen_at')->nullable();
                $t->timestamp('last_seen_at')->nullable();
                $t->json('price_history')->nullable();
                $t->decimal('maintenance_fee', 10, 2)->nullable();
                $t->timestamp('ficha_at')->nullable();
                $t->unique(['portal', 'portal_id'], 'mc_portal_anuncio');
                $t->index(['market_zone_id', 'operation_type', 'property_type', 'last_seen_at'], 'mc_zona_op_tipo_visto');
            }
        });
        Schema::table('market_zone_snapshots', function (Blueprint $t) {
            if (! Schema::hasColumn('market_zone_snapshots', 'publicado_at')) {
                $t->timestamp('publicado_at')->nullable();
                $t->string('retenido_motivo', 255)->nullable();
                $t->decimal('anterior_avg', 10, 2)->nullable();
                $t->unsignedTinyInteger('fuentes')->nullable();
            }
        });
        // Los datos de anuncios que ya estaban publicados siguen igual (las reglas de 5 anuncios y dispersión aplican)
        DB::table('market_zone_snapshots')->where('source', 'portales')->whereNull('publicado_at')->update(['publicado_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('market_zone_snapshots', fn (Blueprint $t) => $t->dropColumn(['publicado_at', 'retenido_motivo', 'anterior_avg', 'fuentes']));
        Schema::table('market_comparables', function (Blueprint $t) {
            $t->dropUnique('mc_portal_anuncio');
            $t->dropIndex('mc_zona_op_tipo_visto');
            $t->dropColumn(['portal', 'portal_id', 'first_seen_at', 'last_seen_at', 'price_history', 'maintenance_fee', 'ficha_at']);
        });
    }
};
