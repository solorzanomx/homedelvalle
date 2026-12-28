<?php

use App\Support\Contratos\PlantillaVivienda2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Plantilla «Contrato de Arrendamiento — Vivienda CDMX 2027» (borrador para revisión legal) y la anterior «Estándar»
 * desactivada (no se borra: down() la reactiva). Ver App\Support\Contratos\PlantillaVivienda2027.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('contract_templates')->where('name', PlantillaVivienda2027::NOMBRE)->exists()) {
            return;
        }
        $id = DB::table('contract_templates')->insertGetId([
            'name' => PlantillaVivienda2027::NOMBRE,
            'type' => 'rental',
            'body' => '<p>Plantilla por cláusulas (ver Cláusulas).</p>',
            'is_active' => true,
            'uses_clauses' => true,
            'numera_clausulas' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (PlantillaVivienda2027::clausulas() as $i => [$section, $title, $aplica, $body, $simple, $cambio]) {
            DB::table('contract_clauses')->insert([
                'clauseable_type' => \App\Models\ContractTemplate::class,
                'clauseable_id' => $id,
                'key' => \Illuminate\Support\Str::slug($title, '_'),
                'title' => $title,
                'body' => $body,
                'simple' => $simple ?: null,
                'nota_revision' => $cambio ?: null,
                'section' => $section,
                'aplica_si' => $aplica ?: null,
                'sort_order' => ($i + 1) * 10,
                'is_locked' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // La «Estándar» (nunca usada, con alternativas entre corchetes) deja de ofrecerse; queda guardada.
        DB::table('contract_templates')->where('type', 'rental')->where('name', 'Contrato de Arrendamiento — Estándar')
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        $id = DB::table('contract_templates')->where('name', PlantillaVivienda2027::NOMBRE)->value('id');
        if ($id) {
            DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $id)->delete();
            DB::table('contract_templates')->where('id', $id)->delete();
        }
        DB::table('contract_templates')->where('name', 'Contrato de Arrendamiento — Estándar')->update(['is_active' => true]);
    }
};
