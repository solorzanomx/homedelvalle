<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué compradores acepta el dueño (2026-12-11, docs/funcionalidades/compradores-que-acepta.md).
 * formas_pago: ['contado','credito_bancario','infonavit','fovissste','cofinavit'] (null = no se ha decidido).
 * vendedor_extranjero: vive fuera de México (Infonavit/Fovissste solo pagan a una cuenta bancaria mexicana a su nombre).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $t->json('formas_pago')->nullable();
            $t->boolean('vendedor_extranjero')->nullable();
            $t->timestamp('formas_pago_at')->nullable();
            $t->string('formas_pago_por', 20)->nullable();   // asesor | portal
        });
    }

    public function down(): void
    {
        Schema::table('properties', fn (Blueprint $t) => $t->dropColumn(['formas_pago', 'vendedor_extranjero', 'formas_pago_at', 'formas_pago_por']));
    }
};
