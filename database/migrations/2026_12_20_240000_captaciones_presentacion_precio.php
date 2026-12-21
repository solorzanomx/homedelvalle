<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El precio que el asesor pone en la Presentación se guarda (antes solo se usaba al generar y se perdía). docs/funcionalidades/presentacion-datos-reales.md */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('captaciones', function (Blueprint $t) {
            if (! Schema::hasColumn('captaciones', 'presentacion_precio')) {
                $t->string('presentacion_precio', 120)->nullable();   // texto tal como sale («$6,200,000 MXN»); null = el de la Opinión de Valor
            }
        });
    }

    public function down(): void
    {
        Schema::table('captaciones', fn (Blueprint $t) => $t->dropColumn('presentacion_precio'));
    }
};
