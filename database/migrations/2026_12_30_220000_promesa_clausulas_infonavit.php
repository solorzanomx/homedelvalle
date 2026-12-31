<?php

use App\Support\Contratos\PlantillaPromesa2027;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Promesa «CDMX 2027»: compra con crédito Infonavit y escrituración en Jornada Notarial (2026-12-30, borrador para la
 * abogada; ver PromesaInfonavit). Agrega `operations.jornada_notarial`.
 * Quirúrgico sobre la plantilla guardada (las cláusulas en BD mandan sobre el código): agrega las cláusulas nuevas
 * después de su ancla, cambia el `aplica_si` de «Crédito» y «Cuenta para el crédito» y reemplaza solo los fragmentos
 * exactos de 5 cláusulas (lo editado a mano no se toca). Contratos ya creados no cambian: se usa «Rearmar».
 */
return new class extends Migration
{
    private const NUEVAS = [   // título nuevo => [título ancla, desplazamiento en sort_order]
        'CRÉDITO DEL INFONAVIT' => ['DECLARA "LA/EL PROMITENTE COMPRADOR(A)"', 5],
        'AVALÚO Y DICTAMEN TÉCNICO' => ['CRÉDITO', 2],
        'TRÁMITE DEL CRÉDITO INFONAVIT' => ['CRÉDITO', 4],
        'DOCUMENTOS Y CUENTA DEL VENDEDOR' => ['CUENTA PARA EL CRÉDITO', 2],
        'INMUEBLE CON HIPOTECA' => ['CUENTA PARA EL CRÉDITO', 4],
        'ESCRITURACIÓN EN JORNADA NOTARIAL' => ['ESCRITURACIÓN', 5],
    ];

    private const APLICA = ['CRÉDITO' => ['credito', 'credito,!credito_infonavit'], 'CUENTA PARA EL CRÉDITO' => ['infonavit', 'infonavit,!credito_infonavit']];

    private const FRAGMENTOS = [
        ['Que el inmueble se encuentra libre de gravámenes, limitaciones de dominio, embargos o litigios, y al corriente en el pago', 'Que el inmueble {{situacion_gravamen}} al corriente en el pago'],
        ['Home del Valle Bienes Raíces no recibe pagos del precio.</p>', 'Home del Valle Bienes Raíces no recibe pagos del precio. Ningún pago del precio se hará en efectivo.</p>'],
        ['se entregará en el mismo acto de firma de la escritura definitiva, una vez cubierto en su totalidad el precio pactado.</p>', 'se entregará {{momento_posesion}}.</p>'],
        ['entregará el inmueble en la fecha de firma de la escritura, completamente desocupado', 'entregará el inmueble {{momento_posesion}}, completamente desocupado'],
        ['o a cualquier otro tercero.</p>', 'o a cualquier otro tercero.</p><p>La pena convencional no se aplicará cuando el contrato termine por alguna de las causas sin pena previstas en este contrato.</p>'],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('operations', 'jornada_notarial')) {
            Schema::table('operations', fn(Blueprint $t) => $t->boolean('jornada_notarial')->nullable());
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
            if (! $c || $q()->where('key', $key)->exists()) {
                continue;
            }
            $orden = $q()->where('key', Str::slug($ancla, '_'))->value('sort_order');
            if ($orden === null) {
                continue;
            }
            DB::table('contract_clauses')->insert([
                'clauseable_type' => $tipo, 'clauseable_id' => $id, 'key' => $key, 'title' => $titulo, 'body' => $c[3],
                'simple' => $c[4] ?: null, 'nota_revision' => $c[5] ?: null, 'section' => $c[0], 'aplica_si' => $c[2] ?: null,
                'sort_order' => $orden + $mas, 'is_locked' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (self::APLICA as $titulo => [$antes, $despues]) {
            $q()->where('key', Str::slug($titulo, '_'))->where('aplica_si', $antes)->update(['aplica_si' => $despues, 'updated_at' => now()]);
        }

        foreach ($q()->get(['id', 'body']) as $cl) {
            $body = $cl->body;
            foreach (self::FRAGMENTOS as [$viejo, $nuevo]) {
                if (str_contains($body, $viejo) && ! str_contains($body, $nuevo)) {
                    $body = str_replace($viejo, $nuevo, $body);
                }
            }
            if ($body !== $cl->body) {
                DB::table('contract_clauses')->where('id', $cl->id)->update(['body' => $body, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('operations', 'jornada_notarial')) {
            Schema::table('operations', fn(Blueprint $t) => $t->dropColumn('jornada_notarial'));
        }
        $id = DB::table('contract_templates')->where('name', PlantillaPromesa2027::NOMBRE)->value('id');
        if (! $id) {
            return;
        }
        $q = fn() => DB::table('contract_clauses')->where('clauseable_type', \App\Models\ContractTemplate::class)->where('clauseable_id', $id);
        $q()->whereIn('key', array_map(fn($t) => Str::slug($t, '_'), array_keys(self::NUEVAS)))->delete();
        foreach (self::APLICA as $titulo => [$antes, $despues]) {
            $q()->where('key', Str::slug($titulo, '_'))->where('aplica_si', $despues)->update(['aplica_si' => $antes]);
        }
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
};
