<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cartas «Al propietario» para casa como residencia y para departamentos (2026-12-14,
 * docs/funcionalidades/prospeccion-predios.md). Alejandro elige por casa si va la de constructora o la de residencia;
 * a un departamento se le escribe dirigido a su unidad.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('predio_prospectos', 'tipo_carta')) {
            Schema::table('predio_prospectos', fn (Blueprint $t) => $t->string('tipo_carta', 20)->nullable()->after('cartas_enviadas'));
        }
        if (! Schema::hasTable('departamento_prospectos')) {
            Schema::create('departamento_prospectos', function (Blueprint $t) {
                $t->id();
                $t->string('edificio', 191)->index();   // CALLE|NUMERO|COLONIA normalizado
                $t->string('calle');
                $t->string('numero', 20);
                $t->string('interior', 60);
                $t->string('colonia')->nullable();
                $t->string('cp', 10)->nullable();
                $t->string('alcaldia', 80)->nullable();
                $t->decimal('m2', 8, 2)->nullable();
                $t->unsignedSmallInteger('anio')->nullable();
                $t->string('fuente', 10)->default('catastro');   // catastro | manual
                $t->string('estado', 20)->default('nuevo');
                $t->timestamp('estado_at')->nullable();
                $t->text('notas')->nullable();
                $t->unsignedTinyInteger('cartas_enviadas')->default(0);
                $t->timestamp('ultima_carta_at')->nullable();
                $t->timestamp('respondio_at')->nullable();
                $t->unsignedTinyInteger('respondio_tras_carta')->nullable();
                $t->timestamps();
                $t->unique(['edificio', 'interior']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('departamento_prospectos');
        if (Schema::hasColumn('predio_prospectos', 'tipo_carta')) {
            Schema::table('predio_prospectos', fn (Blueprint $t) => $t->dropColumn('tipo_carta'));
        }
    }
};
