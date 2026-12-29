<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada versión del contrato sabe si es borrador de revisión (con marca BORRADOR) o versión para firma (2026-12-29). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_versions', fn(Blueprint $t) => $t->boolean('es_borrador')->default(false)->after('generation_note'));
    }

    public function down(): void
    {
        Schema::table('contract_versions', fn(Blueprint $t) => $t->dropColumn('es_borrador'));
    }
};
