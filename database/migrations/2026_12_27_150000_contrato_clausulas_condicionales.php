<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cláusulas que aplican según el trato (aval, depósito, pagarés…), su explicación en palabras simples y la nota de
 * qué cambió (para la revisión legal); plantillas que numeran solas (2026-12-27).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_clauses', function (Blueprint $t) {
            if (! Schema::hasColumn('contract_clauses', 'aplica_si')) {
                $t->string('aplica_si')->nullable()->after('section');
            }
            if (! Schema::hasColumn('contract_clauses', 'simple')) {
                $t->text('simple')->nullable()->after('body');
            }
            if (! Schema::hasColumn('contract_clauses', 'nota_revision')) {
                $t->text('nota_revision')->nullable()->after('simple');
            }
        });
        Schema::table('contract_templates', function (Blueprint $t) {
            if (! Schema::hasColumn('contract_templates', 'numera_clausulas')) {
                $t->boolean('numera_clausulas')->default(false)->after('uses_clauses');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contract_clauses', fn(Blueprint $t) => $t->dropColumn(['aplica_si', 'simple', 'nota_revision']));
        Schema::table('contract_templates', fn(Blueprint $t) => $t->dropColumn('numera_clausulas'));
    }
};
