<?php

use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cláusula MEJORAS (Vivienda CDMX 2027) con la redacción de Alejandro (2026-12-28). Quirúrgico: la plantilla y los
 * contratos SIN FIRMAR cuya cláusula de mejoras sigue con el texto anterior exacto (lo editado a mano no se toca).
 */
return new class extends Migration
{
    private const ANTES = '<p>Las mejoras, modificaciones y adaptaciones que "EL ARRENDATARIO" quiera realizar en el inmueble serán a su costa. Deberán ponerse a consideración de "EL ARRENDADOR" y realizarse únicamente con su autorización por escrito. "EL ARRENDADOR" tendrá la facultad de decidir cuáles mejoras deba retirar "EL ARRENDATARIO" a su costa al desocupar el inmueble, debiendo entregarlo en las mismas condiciones físicas en que lo recibió, salvo el deterioro de su uso normal.</p>';

    public function up(): void
    {
        $plantilla = DB::table('contract_templates')->where('name', PlantillaVivienda2027::NOMBRE)->value('id');
        if (! $plantilla) {
            return;
        }
        $c = collect(PlantillaVivienda2027::clausulas())->first(fn($c) => $c[1] === 'MEJORAS');
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $plantilla)
            ->where('key', 'mejoras')->update(['body' => $c[3], 'simple' => $c[4] ?: null, 'nota_revision' => $c[5] ?: null, 'updated_at' => now()]);

        $contratos = DB::table('contracts')->where('contract_template_id', $plantilla)
            ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\Contract::class)->whereIn('clauseable_id', $contratos)
            ->where('key', 'mejoras')->where('body', self::ANTES)
            ->update(['body' => $c[3], 'simple' => $c[4] ?: null, 'updated_at' => now()]);
    }

    public function down(): void
    {
    }
};
