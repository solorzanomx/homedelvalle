<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cuenta catastral del inmueble (boleta predial): la usa el contrato de arrendamiento cuando no hay escritura. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('properties', 'cuenta_catastral')) {
            Schema::table('properties', fn (Blueprint $t) => $t->string('cuenta_catastral', 30)->nullable()->after('folio_real'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('properties', 'cuenta_catastral')) {
            Schema::table('properties', fn (Blueprint $t) => $t->dropColumn('cuenta_catastral'));
        }
    }
};
