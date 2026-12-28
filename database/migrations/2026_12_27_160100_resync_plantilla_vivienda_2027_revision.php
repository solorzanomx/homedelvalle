<?php

use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Plantilla «Vivienda CDMX 2027» con la revisión jurídica del 2026-12-27 (generales de las partes, aval con domicilio
 * y cónyuge, mantenimiento y predial, reparaciones, tácita reconducción, penas moderadas, pagarés no negociables,
 * avisos por correo/WhatsApp, intermediación, fecha de firma a mano). Reemplaza solo las cláusulas DE LA PLANTILLA:
 * los contratos ya generados conservan las suyas.
 */
return new class extends Migration
{
    public function up(): void
    {
        $id = DB::table('contract_templates')->where('name', PlantillaVivienda2027::NOMBRE)->value('id');
        if (! $id) {
            return;
        }
        DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $id)->delete();
        foreach (PlantillaVivienda2027::clausulas() as $i => [$section, $title, $aplica, $body, $simple, $cambio]) {
            DB::table('contract_clauses')->insert([
                'clauseable_type' => \App\Models\ContractTemplate::class, 'clauseable_id' => $id,
                'key' => \Illuminate\Support\Str::slug($title, '_'), 'title' => $title, 'body' => $body,
                'simple' => $simple ?: null, 'nota_revision' => $cambio ?: null, 'section' => $section,
                'aplica_si' => $aplica ?: null, 'sort_order' => ($i + 1) * 10, 'is_locked' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('contract_templates')->where('id', $id)->update(['updated_at' => now()]);
    }

    public function down(): void
    {
    }
};
