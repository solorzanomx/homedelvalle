<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-11-27 — "Casa en condominio" como tipo de valuación (condo_house). input_type era un ENUM
 * (apartment/house/land/office) y MySQL rechazaría el valor nuevo: se vuelve string.
 * Ver docs/funcionalidades/casa-en-condominio.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_valuations', function (Blueprint $table) {
            $table->string('input_type', 20)->default('apartment')->change();
        });
    }

    public function down(): void
    {
        // condo_house → house antes de volver al enum
        \Illuminate\Support\Facades\DB::table('property_valuations')->where('input_type', 'condo_house')->update(['input_type' => 'house']);
        Schema::table('property_valuations', function (Blueprint $table) {
            $table->enum('input_type', ['apartment', 'house', 'land', 'office'])->default('apartment')->change();
        });
    }
};
