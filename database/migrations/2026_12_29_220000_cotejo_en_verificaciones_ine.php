<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lo que la IA leyó de la captura del INE y el cotejo contra la persona; foto comparada en persona (2026-12-29). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verificaciones_ine', function (Blueprint $table) {
            $table->json('lectura')->nullable()->after('resultado');
            $table->json('cotejo')->nullable()->after('lectura');
            $table->boolean('foto_cotejada')->default(false)->after('cotejo');
        });
    }

    public function down(): void
    {
        Schema::table('verificaciones_ine', fn(Blueprint $t) => $t->dropColumn(['lectura', 'cotejo', 'foto_cotejada']));
    }
};
