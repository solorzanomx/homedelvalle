<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ganchos del inmueble para concretar la cita (2026-12-04, docs/funcionalidades/ganchos-inmueble.md):
// [{texto, tipo: ahorro|urgencia|unico, hasta: Y-m-d|null}], máximo 3.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $t->json('ganchos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $t->dropColumn('ganchos');
        });
    }
};
