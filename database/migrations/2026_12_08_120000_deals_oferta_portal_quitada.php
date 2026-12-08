<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-08: el comprador que ya visitó un inmueble en venta puede ofertar desde su Portal sin que el asesor lo
 * habilite. Si el asesor le quita el acceso, se recuerda aquí para que la visita no lo vuelva a habilitar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('deals', 'oferta_portal_quitada_at')) {
            Schema::table('deals', fn (Blueprint $t) => $t->timestamp('oferta_portal_quitada_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('deals', 'oferta_portal_quitada_at')) {
            Schema::table('deals', fn (Blueprint $t) => $t->dropColumn('oferta_portal_quitada_at'));
        }
    }
};
