<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quién llenó la propuesta cuando no fue el comprador (p. ej. el papá que le ayuda): el comprador la confirma con un clic. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_offers', function (Blueprint $t) {
            $t->string('hecha_por', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_offers', fn (Blueprint $t) => $t->dropColumn('hecha_por'));
    }
};
