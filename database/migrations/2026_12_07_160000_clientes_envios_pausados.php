<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pausar envíos a UN cliente (2026-12-07, docs/funcionalidades/modo-prueba-envios.md): ningún correo (automático ni
 * manual) ni automatización le llega mientras esté pausado. Caso real: un comprador molesto por mensajes de la
 * plataforma; Alejandro pidió que no le llegara nada más.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->timestamp('envios_pausados_at')->nullable();
            $t->string('envios_pausados_motivo', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $t) => $t->dropColumn(['envios_pausados_at', 'envios_pausados_motivo']));
    }
};
