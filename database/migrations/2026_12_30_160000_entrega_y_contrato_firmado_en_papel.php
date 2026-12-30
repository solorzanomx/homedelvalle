<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-30 (Renta #13): la entrega de llaves puede ser antes del inicio del contrato (días de gracia), y el contrato
 * impreso se firma en persona: se sube el escaneo firmado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_processes', function (Blueprint $t) {
            if (! Schema::hasColumn('rental_processes', 'fecha_entrega')) {
                $t->date('fecha_entrega')->nullable()->after('lease_start_date');
                $t->timestamp('entregado_at')->nullable()->after('fecha_entrega');
            }
        });
        Schema::table('contracts', function (Blueprint $t) {
            if (! Schema::hasColumn('contracts', 'firmado_path')) {
                $t->string('firmado_path')->nullable()->after('pdf_path');
                $t->string('firmado_nombre')->nullable()->after('firmado_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rental_processes', fn (Blueprint $t) => $t->dropColumn(['fecha_entrega', 'entregado_at']));
        Schema::table('contracts', fn (Blueprint $t) => $t->dropColumn(['firmado_path', 'firmado_nombre']));
    }
};
