<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué compra cada constructora, por escrito (2026-12-23). Antes solo había zonas y presupuesto; el modelo de negocio
 * («primero la demanda, después el predio») necesita el perfil completo para saber a quién le sirve un predio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('developer_contacts', function (Blueprint $t) {
            $t->unsignedInteger('terreno_min_m2')->nullable()->after('budget_max');
            $t->unsignedInteger('terreno_max_m2')->nullable()->after('terreno_min_m2');
            $t->json('zonificacion')->nullable()->after('terreno_max_m2');   // ["H/5/20", "H/6/Z"]
            $t->unsignedTinyInteger('niveles_min')->nullable()->after('zonificacion');
            $t->unsignedSmallInteger('viviendas_min')->nullable()->after('niveles_min');
            $t->decimal('frente_min_m', 6, 2)->nullable()->after('viviendas_min');
            $t->string('forma_pago', 190)->nullable()->after('frente_min_m');
            $t->text('requisitos')->nullable()->after('forma_pago');
            $t->date('criterios_confirmados_at')->nullable()->after('requisitos');
        });
    }

    public function down(): void
    {
        Schema::table('developer_contacts', fn (Blueprint $t) => $t->dropColumn(['terreno_min_m2', 'terreno_max_m2', 'zonificacion',
            'niveles_min', 'viviendas_min', 'frente_min_m', 'forma_pago', 'requisitos', 'criterios_confirmados_at']));
    }
};
