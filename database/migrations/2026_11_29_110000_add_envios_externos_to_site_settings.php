<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modo prueba (2026-11-29, pedido de Alejandro): mientras prueba el CRM, NINGÚN correo sale a leads ni
 * clientes — ni automático ni desde un botón. Solo al equipo. Se activa después desde
 * Correo → Configuración. Default false = modo prueba encendido. docs/funcionalidades/modo-prueba-envios.md
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_settings') && ! Schema::hasColumn('site_settings', 'envios_externos_activos')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->boolean('envios_externos_activos')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'envios_externos_activos')) {
            Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('envios_externos_activos'));
        }
    }
};
