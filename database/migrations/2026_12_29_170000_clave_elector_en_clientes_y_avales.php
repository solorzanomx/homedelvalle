<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clave de elector (18 caracteres, frente de la INE): identifica a la PERSONA y no cambia con una reposición; es la que
 * cita el contrato (2026-12-29). `id_number` queda para el CIC (reverso, para verificar en el INE) o el pasaporte.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['clients' => 'id_number', 'rental_avales' => 'id_number'] as $tabla => $despues) {
            Schema::table($tabla, function (Blueprint $table) use ($despues) {
                $table->string('clave_elector', 18)->nullable()->after($despues);
            });
        }
    }

    public function down(): void
    {
        foreach (['clients', 'rental_avales'] as $tabla) {
            Schema::table($tabla, fn(Blueprint $table) => $table->dropColumn('clave_elector'));
        }
    }
};
