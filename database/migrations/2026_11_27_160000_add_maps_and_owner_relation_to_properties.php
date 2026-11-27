<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-11-27 — Liga de Google Maps + coordenadas de la propiedad, y si el cliente ligado es el
 * propietario o su representante. Ver docs/funcionalidades/cliente-propietario-y-mapa.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'google_maps_url')) {
                $table->string('google_maps_url', 1000)->nullable()->after('zipcode');
            }
            if (!Schema::hasColumn('properties', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('google_maps_url');
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('properties', 'owner_relation')) {
                // 'propietario' | 'representante' — del cliente ligado en client_id
                $table->string('owner_relation', 20)->nullable()->after('client_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['google_maps_url', 'latitude', 'longitude', 'owner_relation']);
        });
    }
};
