<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cumpleaños de todas las personas del sistema (2026-12-22, docs/funcionalidades/cumpleanos.md). Alejandro: «que todas las
 * personas registradas reciban un correo de felicitación el día de su cumpleaños… presencia de marca».
 * Leads y comisionistas no tenían dónde guardarlo; a los clientes con CURP se les saca de ahí (posiciones 5-10, AAMMDD).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['form_submissions', 'referrers'] as $t) {
            if (! Schema::hasColumn($t, 'birth_date')) {
                Schema::table($t, fn (Blueprint $b) => $b->date('birth_date')->nullable());
            }
        }
        foreach (DB::table('clients')->whereNull('birth_date')->whereNotNull('curp')->get(['id', 'curp']) as $c) {
            if ($f = \App\Support\Cumpleanos::deCurp($c->curp)) {
                DB::table('clients')->where('id', $c->id)->update(['birth_date' => $f]);
            }
        }
    }

    public function down(): void
    {
        foreach (['form_submissions', 'referrers'] as $t) {
            Schema::table($t, fn (Blueprint $b) => $b->dropColumn('birth_date'));
        }
    }
};
