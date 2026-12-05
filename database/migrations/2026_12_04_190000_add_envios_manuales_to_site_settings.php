<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modo prueba partido en dos (2026-12-04, docs/funcionalidades/modo-prueba-envios.md): con el modo prueba prendido, los
// correos que una persona manda UNO A UNO con un botón (responder a un lead, aviso de visita) sí salen; los automáticos no.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->boolean('envios_manuales_activos')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->dropColumn('envios_manuales_activos');
        });
    }
};
