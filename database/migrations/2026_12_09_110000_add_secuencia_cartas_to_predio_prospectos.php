<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Secuencia de cartas "Al propietario" (2026-12-09, manual «Captar exclusivas por carta»):
 * cuántas cartas lleva cada predio, cuándo salió la última y tras cuál respondió (para medir qué carta funciona).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predio_prospectos', function (Blueprint $t) {
            $t->unsignedTinyInteger('cartas_enviadas')->default(0)->index();
            $t->timestamp('ultima_carta_at')->nullable();
            $t->timestamp('respondio_at')->nullable();
            $t->unsignedTinyInteger('respondio_tras_carta')->nullable();
        });
        // Los que ya estaban "En campaña" recibieron la carta 1
        \Illuminate\Support\Facades\DB::table('predio_prospectos')->where('estado', 'en_campana')
            ->update(['cartas_enviadas' => 1, 'ultima_carta_at' => \Illuminate\Support\Facades\DB::raw('COALESCE(estado_at, updated_at)')]);
        \Illuminate\Support\Facades\DB::table('predio_prospectos')->whereIn('estado', ['interesado', 'captado'])
            ->update(['cartas_enviadas' => 1, 'respondio_at' => \Illuminate\Support\Facades\DB::raw('COALESCE(estado_at, updated_at)'), 'respondio_tras_carta' => 1]);
    }

    public function down(): void
    {
        Schema::table('predio_prospectos', function (Blueprint $t) {
            $t->dropColumn(['cartas_enviadas', 'ultima_carta_at', 'respondio_at', 'respondio_tras_carta']);
        });
    }
};
