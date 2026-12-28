<?php

use App\Support\Contratos\PlantillaPromesa2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Promesa de compraventa «CDMX 2027» (2026-12-27): datos de la operación que necesita la promesa y la plantilla nueva
 * (la «Estándar» con «[A CONFIRMAR]», nunca usada, queda inactiva; down() la reactiva).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations', function (Blueprint $t) {
            if (! Schema::hasColumn('operations', 'notaria')) {
                $t->string('notaria', 200)->nullable();
                $t->decimal('pena_convencional_pct', 5, 2)->nullable();
                $t->string('gastos_escrituracion_a_cargo', 20)->nullable();
                $t->unsignedSmallInteger('plazo_credito_dias')->nullable();
                $t->string('poder_texto', 300)->nullable();
            }
        });

        if (! DB::table('contract_templates')->where('name', PlantillaPromesa2027::NOMBRE)->exists()) {
            $id = DB::table('contract_templates')->insertGetId([
                'name' => PlantillaPromesa2027::NOMBRE, 'type' => 'sale', 'body' => '<p>Plantilla por cláusulas (ver Cláusulas).</p>',
                'is_active' => true, 'uses_clauses' => true, 'numera_clausulas' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (PlantillaPromesa2027::clausulas() as $i => [$section, $title, $aplica, $body, $simple, $cambio]) {
                DB::table('contract_clauses')->insert([
                    'clauseable_type' => \App\Models\ContractTemplate::class, 'clauseable_id' => $id,
                    'key' => \Illuminate\Support\Str::slug($title, '_'), 'title' => $title, 'body' => $body,
                    'simple' => $simple ?: null, 'nota_revision' => $cambio ?: null, 'section' => $section,
                    'aplica_si' => $aplica ?: null, 'sort_order' => ($i + 1) * 10, 'is_locked' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('contract_templates')->where('type', 'sale')->where('name', 'Promesa de Compraventa — Estándar')->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $id = DB::table('contract_templates')->where('name', PlantillaPromesa2027::NOMBRE)->value('id');
        if ($id) {
            DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $id)->delete();
            DB::table('contract_templates')->where('id', $id)->delete();
        }
        DB::table('contract_templates')->where('name', 'Promesa de Compraventa — Estándar')->update(['is_active' => true]);
        Schema::table('operations', fn(Blueprint $t) => $t->dropColumn(['notaria', 'pena_convencional_pct', 'gastos_escrituracion_a_cargo', 'plazo_credito_dias', 'poder_texto']));
    }
};
