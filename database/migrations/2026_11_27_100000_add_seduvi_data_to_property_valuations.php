<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cada Opinión de Valor guarda lo que SEDUVI + catastro dicen del predio (snapshot del día
// de la consulta). Ver PredioLookupService::paraValuacion() y docs/funcionalidades/consulta-predios-bj.md
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_valuations', function (Blueprint $table) {
            $table->json('seduvi_data')->nullable()->after('input_notes');
        });
    }

    public function down(): void
    {
        Schema::table('property_valuations', function (Blueprint $table) {
            $table->dropColumn('seduvi_data');
        });
    }
};
