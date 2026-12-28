<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Datos que el contrato necesita (2026-12-27): domicilio y cónyuge del aval; quién paga el mantenimiento. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_avales', function (Blueprint $t) {
            foreach (['domicilio' => 255, 'estado_civil' => 30, 'regimen_matrimonial' => 40, 'conyuge_nombre' => 200, 'ocupacion' => 120, 'nacionalidad' => 60] as $c => $len) {
                if (! Schema::hasColumn('rental_avales', $c)) {
                    $t->string($c, $len)->nullable();
                }
            }
        });
        Schema::table('rental_processes', function (Blueprint $t) {
            if (! Schema::hasColumn('rental_processes', 'mantenimiento_a_cargo')) {
                $t->string('mantenimiento_a_cargo', 20)->nullable();   // arrendatario | arrendador | no_aplica
            }
        });
    }

    public function down(): void
    {
        Schema::table('rental_avales', fn(Blueprint $t) => $t->dropColumn(['domicilio', 'estado_civil', 'regimen_matrimonial', 'conyuge_nombre', 'ocupacion', 'nacionalidad']));
        Schema::table('rental_processes', fn(Blueprint $t) => $t->dropColumn('mantenimiento_a_cargo'));
    }
};
