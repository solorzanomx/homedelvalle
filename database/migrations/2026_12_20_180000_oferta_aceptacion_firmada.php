<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** La aceptación del propietario como documento propio (otro PDF y otra fecha que la oferta). docs/funcionalidades/oferta-firmada-y-aceptada.md */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_offers', function (Blueprint $t) {
            if (! Schema::hasColumn('purchase_offers', 'aceptacion_path')) {
                $t->string('aceptacion_path', 500)->nullable();
                $t->date('aceptacion_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_offers', fn (Blueprint $t) => $t->dropColumn(['aceptacion_path', 'aceptacion_at']));
    }
};
