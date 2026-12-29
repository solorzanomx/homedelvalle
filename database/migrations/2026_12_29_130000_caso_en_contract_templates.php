<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plantillas de arrendamiento por caso de garantía (2026-12-29): un contrato revisado se guarda como la plantilla de su
 * caso (p. ej. aval_pagares) y los siguientes tratos con esa garantía arrancan de ahí. Sin caso = la general.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_templates', function (Blueprint $table) {
            $table->string('caso', 40)->nullable()->after('type');
            $table->unsignedBigInteger('desde_contrato_id')->nullable()->after('caso');
        });
    }

    public function down(): void
    {
        Schema::table('contract_templates', function (Blueprint $table) {
            $table->dropColumn(['caso', 'desde_contrato_id']);
        });
    }
};
