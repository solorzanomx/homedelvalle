<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Consulta de predios por dirección (PredioLookupService) carga todas las cuentas de un
// edificio por `fid` — sin índice es un escaneo completo de ~216k filas en cada búsqueda.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catastro_predios', function (Blueprint $table) {
            $table->index('fid');
        });
    }

    public function down(): void
    {
        Schema::table('catastro_predios', function (Blueprint $table) {
            $table->dropIndex(['fid']);
        });
    }
};
