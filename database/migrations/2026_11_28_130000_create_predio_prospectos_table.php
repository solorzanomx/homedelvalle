<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lista de prospección de predios (docs/funcionalidades/prospeccion-predios.md): cada predio de SEDUVI
 * cruzado con catastro y calificado. La llena `php artisan predios:prospectos` (datos públicos; nunca
 * nombres de dueños). estado/notas son del broker y se conservan al recalcular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predio_prospectos', function (Blueprint $t) {
            $t->id();
            $t->string('clave_predio', 191)->unique();   // calle normalizada|número|colonia
            $t->unsignedBigInteger('zonificacion_predio_id')->nullable()->index();
            $t->string('calle')->nullable();
            $t->string('numero', 20)->nullable();
            $t->string('colonia')->nullable()->index();
            $t->string('cp', 10)->nullable();
            $t->string('cuenta_catastral')->nullable();
            $t->string('clave', 20)->nullable();           // H 4/20
            $t->unsignedTinyInteger('niveles')->nullable()->index();
            $t->unsignedTinyInteger('area_libre')->nullable();
            $t->decimal('terreno', 10, 2)->nullable()->index();
            $t->unsignedInteger('construible')->nullable();
            $t->unsignedSmallInteger('viviendas')->nullable()->index();
            $t->decimal('existente', 10, 2)->nullable();    // construcción de catastro (suma de cuentas)
            $t->unsignedSmallInteger('anio')->nullable()->index();
            $t->unsignedSmallInteger('cuentas')->nullable(); // >1 = condominio
            $t->decimal('multiplo', 6, 1)->nullable()->index();
            $t->string('nivel', 20)->index();               // alto|medio|bajo|condominio|sin_datos
            $t->unsignedTinyInteger('puntaje')->default(0)->index();
            $t->decimal('latitud', 12, 8)->nullable();
            $t->decimal('longitud', 12, 8)->nullable();
            $t->text('liga_seduvi')->nullable();
            $t->string('estado', 20)->default('nuevo')->index();
            $t->text('notas')->nullable();
            $t->timestamp('estado_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predio_prospectos');
    }
};
