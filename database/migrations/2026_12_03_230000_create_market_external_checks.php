<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Verificador externo del Observatorio (2026-12-03, docs/funcionalidades/observatorio-verificador-externo.md): la mediana
// de un portal grande que el servidor no puede leer (la lee Claude in Chrome una vez al mes) contra la nuestra.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_external_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('market_zone_id')->constrained('market_zones')->cascadeOnDelete();
            $t->string('operation_type', 10);
            $t->string('property_type', 20);
            $t->date('period');
            $t->string('fuente', 30);                 // interno: nunca se muestra en lo público
            $t->unsignedInteger('n');
            $t->unsignedInteger('nuevos');            // anuncios que no teníamos
            $t->decimal('mediana', 12, 2);
            $t->decimal('p25', 12, 2)->nullable();
            $t->decimal('p75', 12, 2)->nullable();
            $t->decimal('nuestra_mediana', 12, 2)->nullable();
            $t->unsignedInteger('nuestra_n')->nullable();
            $t->decimal('diferencia', 6, 4)->nullable();   // externa / nuestra − 1
            $t->timestamps();
            $t->unique(['market_zone_id', 'operation_type', 'property_type', 'period', 'fuente'], 'mec_unica');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_external_checks');
    }
};
