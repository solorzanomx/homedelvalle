<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ficha técnica para constructoras (2026-11-27): datos oficiales SEDUVI + catastro, versión sin
// número exterior para el primer envío, esquemas de operación y ficha SEDUVI guardada en PDF.
// Ver docs/funcionalidades/ficha-tecnica-constructoras.md
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_development_profiles', function (Blueprint $table) {
            $table->string('seduvi_calle', 150)->nullable()->after('notes');
            $table->string('seduvi_numero', 20)->nullable()->after('seduvi_calle');
            $table->json('seduvi_data')->nullable()->after('seduvi_numero');
            $table->unsignedBigInteger('seduvi_document_id')->nullable()->after('seduvi_data');
            $table->boolean('ocultar_numero')->default(true)->after('seduvi_document_id');
            $table->string('entre_calles', 200)->nullable()->after('ocultar_numero');
            $table->decimal('superficie_escritura', 10, 2)->nullable()->after('entre_calles');
            $table->json('esquemas')->nullable()->after('superficie_escritura');
            $table->text('entorno')->nullable()->after('esquemas');
            $table->decimal('precio_venta_m2', 12, 2)->nullable()->after('entorno');
        });
    }

    public function down(): void
    {
        Schema::table('property_development_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'seduvi_calle', 'seduvi_numero', 'seduvi_data', 'seduvi_document_id', 'ocultar_numero',
                'entre_calles', 'superficie_escritura', 'esquemas', 'entorno', 'precio_venta_m2',
            ]);
        });
    }
};
