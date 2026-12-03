<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Subtipos del Observatorio (2026-12-03): casa sola / en condominio / con uso comercial; oficina / local.
// El título del anuncio se guarda para poder reclasificar sin volver a abrir la ficha.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_comparables', function (Blueprint $table) {
            $table->string('subtipo', 20)->nullable()->after('property_type');
            $table->string('titulo', 255)->nullable()->after('colonia_raw');
            $table->index(['market_zone_id', 'operation_type', 'property_type', 'subtipo'], 'mc_zona_op_tipo_subtipo');
        });
    }

    public function down(): void
    {
        Schema::table('market_comparables', function (Blueprint $table) {
            $table->dropIndex('mc_zona_op_tipo_subtipo');
            $table->dropColumn(['subtipo', 'titulo']);
        });
    }
};
