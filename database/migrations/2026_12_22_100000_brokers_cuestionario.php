<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brokers Externos: cuestionario que sí llega y sirve para filtrar (2026-12-22, docs/funcionalidades/brokers-externos.md).
 * Qué opera (venta/renta, tipos, rango), sus clientes, credenciales (AMPI, CONOCER, registro estatal) con constancia,
 * aviso de privacidad, revisión de credenciales por el equipo y el ciclo de envío (primer envío + 2 recordatorios).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brokers', function (Blueprint $t) {
            $t->json('operaciones')->nullable();
            $t->json('tipos_inmueble')->nullable();
            $t->unsignedBigInteger('precio_min')->nullable();
            $t->unsignedBigInteger('precio_max')->nullable();
            $t->json('tipos_cliente')->nullable();
            $t->string('otras_zonas', 255)->nullable();
            $t->boolean('ampi')->nullable();
            $t->string('ampi_seccion', 100)->nullable();
            $t->string('ampi_numero', 50)->nullable();
            $t->boolean('conocer')->nullable();
            $t->string('registro_estado', 60)->nullable();
            $t->boolean('comparte_comision')->nullable();
            $t->string('constancia_path')->nullable();
            $t->timestamp('privacidad_aceptada_at')->nullable();
            $t->timestamp('credenciales_revisadas_at')->nullable();
            $t->unsignedBigInteger('credenciales_revisadas_por')->nullable();
            $t->timestamp('cuestionario_ciclo_at')->nullable();      // primer envío del ciclo (recordatorios a 7 y 21 días)
            $t->unsignedTinyInteger('cuestionario_recordatorios')->default(0);
        });

        // Registro de prueba que se coló en la lista (sin operaciones, clientes ni comisiones)
        foreach (DB::table('brokers')->where('email', 'preview@homedelvalle.mx')->where('name', 'Vista Previa')->pluck('id') as $id) {
            $usado = DB::table('operations')->where('broker_id', $id)->exists() || DB::table('clients')->where('broker_id', $id)->exists()
                || DB::table('commissions')->where('broker_id', $id)->exists() || DB::table('deals')->where('broker_id', $id)->exists() || DB::table('properties')->where('broker_id', $id)->exists();
            if (! $usado) {
                DB::table('brokers')->where('id', $id)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::table('brokers', function (Blueprint $t) {
            $t->dropColumn(['operaciones', 'tipos_inmueble', 'precio_min', 'precio_max', 'tipos_cliente', 'otras_zonas', 'ampi', 'ampi_seccion', 'ampi_numero',
                'conocer', 'registro_estado', 'comparte_comision', 'constancia_path', 'privacidad_aceptada_at', 'credenciales_revisadas_at',
                'credenciales_revisadas_por', 'cuestionario_ciclo_at', 'cuestionario_recordatorios']);
        });
    }
};
