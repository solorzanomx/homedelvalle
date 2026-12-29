<?php

use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cláusula de RENTA (Vivienda CDMX 2027, 2026-12-28): después del monto dice si incluye la cuota de mantenimiento del
 * condominio o es «más mantenimiento», con el monto a la fecha de firma ({{renta_mantenimiento}}).
 * Quirúrgico: solo inserta la variable en la plantilla y en los contratos SIN FIRMAR cuya cláusula de renta sigue
 * con el texto original (lo editado a mano no se toca).
 */
return new class extends Migration
{
    private const ANTES = '({{renta_letras}}){{iva_texto}}.';
    private const DESPUES = '({{renta_letras}}){{iva_texto}}{{renta_mantenimiento}}.';

    public function up(): void
    {
        $plantilla = DB::table('contract_templates')->where('name', PlantillaVivienda2027::NOMBRE)->value('id');
        if (! $plantilla) {
            return;
        }
        $nota = collect(PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'RENTA');
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $plantilla)
            ->where('key', 'renta')->update(['body' => $nota[3], 'simple' => $nota[4] ?: null, 'nota_revision' => $nota[5] ?: null, 'updated_at' => now()]);

        $contratos = DB::table('contracts')->where('contract_template_id', $plantilla)
            ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\Contract::class)->whereIn('clauseable_id', $contratos)
            ->where('key', 'renta')->where('body', 'like', '%' . self::ANTES . '%')->where('body', 'not like', '%{{renta_mantenimiento}}%')
            ->get(['id', 'body'])->each(fn($c) => DB::table('contract_clauses')->where('id', $c->id)
                ->update(['body' => str_replace(self::ANTES, self::DESPUES, $c->body), 'updated_at' => now()]));
    }

    public function down(): void
    {
    }
};
