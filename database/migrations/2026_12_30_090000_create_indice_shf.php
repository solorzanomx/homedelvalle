<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índice SHF de Precios de la Vivienda (2026-12-30, docs/funcionalidades/indice-shf.md): datos abiertos oficiales de la
 * Sociedad Hipotecaria Federal, calculados con avalúos (precio de cierre, no de oferta). Uno por ámbito y trimestre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indice_shf', function (Blueprint $t) {
            $t->id();
            $t->string('clave', 160);              // «g:Nacional», «e:Ciudad de México», «m:Ciudad de México|Benito Juárez»
            $t->string('global', 80)->nullable();  // Nacional, Nueva, Usada, Casa sola, ZM Valle México…
            $t->string('estado', 80)->nullable();
            $t->string('municipio', 80)->nullable();
            $t->unsignedSmallInteger('anio');
            $t->unsignedTinyInteger('trimestre');
            $t->decimal('indice', 9, 2);
            $t->timestamps();
            $t->unique(['clave', 'anio', 'trimestre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indice_shf');
    }
};
