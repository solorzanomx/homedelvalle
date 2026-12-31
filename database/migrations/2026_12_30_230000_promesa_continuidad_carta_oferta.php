<?php

use App\Support\Contratos\PlantillaPromesa2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Promesa «CDMX 2027» que da continuidad a la carta oferta aceptada (2026-12-30): antecedente con folio y fecha,
 * terminación sin pena SOLO en los dos casos de la carta (impedimento jurídico del notario, rechazo del inmueble por
 * Infonavit) y monto estimado del crédito (`operations.monto_credito`). Quirúrgico, igual que 2026_12_30_220000.
 */
return new class extends Migration
{
    private const NUEVAS = [
        'ANTECEDENTE: CARTA OFERTA ACEPTADA' => ['DECLARA "EL PROMITENTE VENDEDOR"', -5],
        'TERMINACIÓN SIN PENA' => ['TRÁMITE DEL CRÉDITO INFONAVIT', 2],
    ];

    private const FRAGMENTOS = [
        ['pagará parte del precio con un crédito que le otorgue EL INFONAVIT, por el monto que éste autorice conforme a sus reglas.</p>', 'pagará parte del precio con {{credito_infonavit_texto}}.</p>'],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('operations', 'monto_credito')) {
            Schema::table('operations', fn(Blueprint $t) => $t->decimal('monto_credito', 14, 2)->nullable());
        }
        $id = DB::table('contract_templates')->where('name', PlantillaPromesa2027::NOMBRE)->value('id');
        if (! $id) {
            return;
        }
        $tipo = \App\Models\ContractTemplate::class;
        $q = fn() => DB::table('contract_clauses')->where('clauseable_type', $tipo)->where('clauseable_id', $id);
        $codigo = collect(PlantillaPromesa2027::clausulas())->keyBy(1);

        foreach (self::NUEVAS as $titulo => [$ancla, $mas]) {
            $c = $codigo[$titulo] ?? null;
            $key = Str::slug($titulo, '_');
            $orden = $q()->where('key', Str::slug($ancla, '_'))->value('sort_order');
            if (! $c || $orden === null || $q()->where('key', $key)->exists()) {
                continue;
            }
            DB::table('contract_clauses')->insert([
                'clauseable_type' => $tipo, 'clauseable_id' => $id, 'key' => $key, 'title' => $titulo, 'body' => $c[3],
                'simple' => $c[4] ?: null, 'nota_revision' => $c[5] ?: null, 'section' => $c[0], 'aplica_si' => $c[2] ?: null,
                'sort_order' => $orden + $mas, 'is_locked' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($q()->get(['id', 'body']) as $cl) {
            $body = $cl->body;
            foreach (self::FRAGMENTOS as [$viejo, $nuevo]) {
                $body = str_replace($viejo, $nuevo, $body);
            }
            if ($body !== $cl->body) {
                DB::table('contract_clauses')->where('id', $cl->id)->update(['body' => $body, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        $id = DB::table('contract_templates')->where('name', PlantillaPromesa2027::NOMBRE)->value('id');
        if ($id) {
            $q = fn() => DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $id);
            $q()->whereIn('key', array_map(fn($t) => Str::slug($t, '_'), array_keys(self::NUEVAS)))->delete();
            foreach ($q()->get(['id', 'body']) as $cl) {
                $body = $cl->body;
                foreach (self::FRAGMENTOS as [$viejo, $nuevo]) {
                    $body = str_replace($nuevo, $viejo, $body);
                }
                if ($body !== $cl->body) {
                    DB::table('contract_clauses')->where('id', $cl->id)->update(['body' => $body]);
                }
            }
        }
        if (Schema::hasColumn('operations', 'monto_credito')) {
            Schema::table('operations', fn(Blueprint $t) => $t->dropColumn('monto_credito'));
        }
    }
};
