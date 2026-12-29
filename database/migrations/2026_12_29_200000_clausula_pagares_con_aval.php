<?php

use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cláusula PAGARÉS (2026-12-29): con aval dice que «EL AVAL» los firma por aval y la frase de garantía se ajusta
 * ({{pagares_aval}}, {{pagares_garantia}}). Quirúrgico: plantillas de renta (general y de caso) y contratos SIN FIRMAR
 * cuya cláusula sigue con el texto anterior exacto.
 */
return new class extends Migration
{
    private const VIEJO_FIN = 'Los pagarés no constituyen una garantía distinta ni adicional a la pactada en este contrato ni generan una obligación de pago diferente de la renta aquí convenida.</p>';

    public function up(): void
    {
        $nueva = collect(PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'PAGARÉS');
        $plantillas = DB::table('contract_templates')->where('name', 'like', PlantillaVivienda2027::NOMBRE . '%')->pluck('id');
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->whereIn('clauseable_id', $plantillas)->where('key', 'pagares')
            ->update(['body' => $nueva[3], 'simple' => $nueva[4] ?: null, 'nota_revision' => $nueva[5] ?: null, 'updated_at' => now()]);

        $contratos = DB::table('contracts')->whereIn('contract_template_id', $plantillas)
            ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');
        foreach (DB::table('contract_clauses')->where('clauseable_type', \App\Models\Contract::class)->whereIn('clauseable_id', $contratos)
            ->where('key', 'pagares')->where('body', 'like', '%con la cláusula «no a la orden», uno por cada mensualidad%')->get(['id', 'body']) as $c) {
            if (str_ends_with(trim($c->body), self::VIEJO_FIN)) {
                DB::table('contract_clauses')->where('id', $c->id)->update(['body' => $nueva[3], 'simple' => $nueva[4] ?: null, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
    }
};
