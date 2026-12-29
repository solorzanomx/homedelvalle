<?php

use App\Support\Contratos\CondicionesClausula;
use App\Support\Contratos\PlantillaPorCaso;
use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renta (2026-12-29, Alejandro, renta #13): «REGISTRO DEL CONTRATO» solo desde la entrada en vigor de la Ley de Rentas
 * Justas (condición `rentas_justas`) y «INTERMEDIACIÓN Y DESLINDE…» solo con sus dos primeros párrafos. Plantillas de renta
 * (general y de caso) y contratos SIN FIRMAR: se quita el registro (si aún no está en vigor), se acorta el deslinde (solo si
 * sigue con el texto de 4 párrafos) y se renumeran sus cláusulas para que no quede un hueco.
 */
return new class extends Migration
{
    public function up(): void
    {
        $clausulas = collect(PlantillaVivienda2027::clausulas());
        $registro = $clausulas->first(fn($c) => $c[1] === 'REGISTRO DEL CONTRATO');
        $deslinde = $clausulas->first(fn($c) => $c[1] === 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE');
        $plantillas = DB::table('contract_templates')->where('name', 'like', PlantillaVivienda2027::NOMBRE . '%')->pluck('id');
        $tpl = \App\Models\ContractTemplate::class;
        $ctr = \App\Models\Contract::class;

        DB::table('contract_clauses')->where('clauseable_type', $tpl)->whereIn('clauseable_id', $plantillas)->where('key', 'registro_del_contrato')
            ->update(['aplica_si' => $registro[2], 'updated_at' => now()]);
        DB::table('contract_clauses')->where('clauseable_type', $tpl)->whereIn('clauseable_id', $plantillas)->where('key', 'intermediacion')
            ->update(['body' => $deslinde[3], 'simple' => $deslinde[4] ?: null, 'nota_revision' => $deslinde[5] ?: null, 'updated_at' => now()]);

        $contratos = DB::table('contracts')->whereIn('contract_template_id', $plantillas)
            ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');
        if ($contratos->isEmpty()) {
            return;
        }
        if (now()->toDateString() < CondicionesClausula::RENTAS_JUSTAS) {
            DB::table('contract_clauses')->where('clauseable_type', $ctr)->whereIn('clauseable_id', $contratos)->where('key', 'registro_del_contrato')->delete();
        }
        DB::table('contract_clauses')->where('clauseable_type', $ctr)->whereIn('clauseable_id', $contratos)->where('key', 'intermediacion')
            ->where('body', 'like', '%nombre comercial de Ana Laura Monsivais Flores%')->where('body', 'like', '%no les prestó asesoría jurídica%')
            ->update(['body' => $deslinde[3], 'simple' => $deslinde[4] ?: null, 'nota_revision' => $deslinde[5] ?: null, 'updated_at' => now()]);

        // Renumerar «PRIMERA.- …» en orden (solo títulos que ya venían numerados)
        foreach ($contratos as $id) {
            $i = 0;
            foreach (DB::table('contract_clauses')->where('clauseable_type', $ctr)->where('clauseable_id', $id)->where('section', 'clausula')
                ->orderBy('sort_order')->orderBy('id')->get(['id', 'title']) as $c) {
                if (! str_contains((string) $c->title, '.-')) {
                    continue 2;
                }
                $nuevo = CondicionesClausula::ordinal(++$i) . '.- ' . PlantillaPorCaso::sinNumero($c->title);
                if ($nuevo !== $c->title) {
                    DB::table('contract_clauses')->where('id', $c->id)->update(['title' => $nuevo, 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
    }
};
