<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oferta de compra desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md):
 * - deals.oferta_portal: el asesor habilita a un comprador para ofertar por ese inmueble desde su Portal.
 * - purchase_offers.origen: 'crm' (la generó el asesor) o 'portal' (la hizo el comprador).
 * - confirmada_at/ip: el comprador confirmó en el Portal que los datos son correctos y que es una intención de compra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->boolean('oferta_portal')->default(false);
        });
        Schema::table('purchase_offers', function (Blueprint $table) {
            $table->string('origen', 10)->default('crm');
            $table->timestamp('confirmada_at')->nullable();
            $table->string('confirmada_ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $t) => $t->dropColumn('oferta_portal'));
        Schema::table('purchase_offers', fn (Blueprint $t) => $t->dropColumn(['origen', 'confirmada_at', 'confirmada_ip']));
    }
};
