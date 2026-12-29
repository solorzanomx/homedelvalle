<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dónde están los cajones de estacionamiento (sótano y número), para el contrato de arrendamiento (2026-12-28). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('parking_ubicacion', 200)->nullable()->after('parking');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('parking_ubicacion');
        });
    }
};
