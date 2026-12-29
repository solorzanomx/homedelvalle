<?php

use App\Support\Contratos\PlantillaPromesa2027;
use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «INTERMEDIACIÓN» → «INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE» (2026-12-29, borrador para la abogada). Quirúrgico:
 * plantillas de renta (general y de caso) y de promesa, y contratos SIN FIRMAR cuya cláusula sigue con el texto anterior
 * (lo editado a mano no se toca). La clave `intermediacion` se conserva.
 */
return new class extends Migration
{
    private const VIEJO = '%intervino únicamente como intermediario en la promoción del inmueble y en la integración del expediente, que no es parte%';

    public function up(): void
    {
        foreach ([[PlantillaVivienda2027::clausulas(), 'like', PlantillaVivienda2027::NOMBRE . '%'], [PlantillaPromesa2027::clausulas(), '=', PlantillaPromesa2027::NOMBRE]] as [$clausulas, $op, $nombre]) {
            $nueva = collect($clausulas)->first(fn($c) => $c[1] === 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE');
            if (! $nueva) {
                continue;
            }
            $plantillas = DB::table('contract_templates')->where('name', $op, $nombre)->pluck('id');
            DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->whereIn('clauseable_id', $plantillas)
                ->where('key', 'intermediacion')
                ->update(['title' => $nueva[1], 'body' => $nueva[3], 'simple' => $nueva[4] ?: null, 'nota_revision' => $nueva[5] ?: null, 'updated_at' => now()]);

            $contratos = DB::table('contracts')->whereIn('contract_template_id', $plantillas)
                ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');
            foreach (DB::table('contract_clauses')->where('clauseable_type', \App\Models\Contract::class)->whereIn('clauseable_id', $contratos)
                ->where('key', 'intermediacion')->where('body', 'like', self::VIEJO)->get(['id', 'title']) as $c) {
                DB::table('contract_clauses')->where('id', $c->id)->update([
                    'title' => str_replace('INTERMEDIACIÓN', $nueva[1], $c->title), 'body' => $nueva[3],
                    'simple' => $nueva[4] ?: null, 'nota_revision' => $nueva[5] ?: null, 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
