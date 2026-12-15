<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Revisión de Finanzas (2026-12-15): las comisiones de renta llegan a Finanzas (antes solo las de venta). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['commissions', 'transactions'] as $tabla) {
            if (Schema::hasTable($tabla) && ! Schema::hasColumn($tabla, 'rental_process_id')) {
                Schema::table($tabla, function (Blueprint $t) {
                    $t->unsignedBigInteger('rental_process_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['commissions', 'transactions'] as $tabla) {
            if (Schema::hasColumn($tabla, 'rental_process_id')) {
                Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn('rental_process_id'));
            }
        }
    }
};
