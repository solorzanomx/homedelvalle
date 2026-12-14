<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ¿Quién firma la promesa y el reconocimiento de comisión? (2026-12-14) Por defecto, cada dueño; solo con esta marca
 * firma el representante con poder. Alejandro: «no quiero que aparezca el representante, solo los dueños».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('properties', 'firma_representante')) {
            Schema::table('properties', fn (Blueprint $t) => $t->boolean('firma_representante')->default(false)->after('owner_relation'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('properties', 'firma_representante')) {
            Schema::table('properties', fn (Blueprint $t) => $t->dropColumn('firma_representante'));
        }
    }
};
