<?php

use App\Support\Contratos\PlantillaPromesa2027;
use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cláusula de firma (2026-12-29): «lo firman al calce y lo rubrican en cada una de sus hojas» (renta) y «rubricando cada
 * una de sus hojas» en vez de «al margen» (promesa: las rúbricas van al pie). Quirúrgico: plantillas (también las de
 * caso de garantía) y contratos SIN FIRMAR cuyo texto de firma sigue igual al anterior.
 */
return new class extends Migration
{
    private const CAMBIOS = [
        ['lo firman de conformidad en la Ciudad de México', 'lo firman al calce y lo rubrican en cada una de sus hojas, de conformidad, en la Ciudad de México'],
        ['firmando al margen de cada hoja y al calce de la última', 'rubricando cada una de sus hojas y firmando al calce de la última'],
    ];

    public function up(): void
    {
        $plantillas = DB::table('contract_templates')
            ->where(fn($q) => $q->where('name', 'like', PlantillaVivienda2027::NOMBRE . '%')->orWhere('name', PlantillaPromesa2027::NOMBRE))
            ->pluck('id');
        $contratos = DB::table('contracts')->whereIn('contract_template_id', $plantillas)
            ->where(fn($q) => $q->whereNull('signature_status')->orWhere('signature_status', '!=', 'signed'))->pluck('id');

        $q = DB::table('contract_clauses')->where('section', 'firma')->where(fn($w) => $w
            ->where(fn($a) => $a->where('clauseable_type', \App\Models\ContractTemplate::class)->whereIn('clauseable_id', $plantillas))
            ->orWhere(fn($a) => $a->where('clauseable_type', \App\Models\Contract::class)->whereIn('clauseable_id', $contratos)));
        foreach ($q->get(['id', 'body']) as $c) {
            $nuevo = $c->body;
            foreach (self::CAMBIOS as [$antes, $despues]) {
                $nuevo = str_replace($antes, $despues, $nuevo);
            }
            if ($nuevo !== $c->body) {
                DB::table('contract_clauses')->where('id', $c->id)->update(['body' => $nuevo, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
    }
};
