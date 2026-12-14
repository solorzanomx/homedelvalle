<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Varias personas de cada lado de una venta (2026-12-14, docs/funcionalidades/duenos-y-compradores-multiples.md).
 * Caso: inmueble de dos hermanos que viven fuera, representados por su hermana (apoderada), y comprado por una pareja con
 * crédito Infonavit de los dos. La promesa, el reconocimiento de comisión y el expediente van a nombre de todos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('property_owners')) {
            Schema::create('property_owners', function (Blueprint $t) {
                $t->id();
                $t->foreignId('property_id')->constrained()->cascadeOnDelete();
                $t->foreignId('client_id')->constrained()->cascadeOnDelete();
                $t->boolean('vive_extranjero')->default(false);
                $t->decimal('porcentaje', 5, 2)->nullable();
                $t->timestamps();
                $t->unique(['property_id', 'client_id']);
            });
        }
        if (! Schema::hasTable('operation_buyers')) {
            Schema::create('operation_buyers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('operation_id')->constrained()->cascadeOnDelete();
                $t->foreignId('client_id')->constrained()->cascadeOnDelete();
                $t->timestamps();
                $t->unique(['operation_id', 'client_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_buyers');
        Schema::dropIfExists('property_owners');
    }
};
