<?php

namespace App\Support\Contratos;

use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\ContractTemplate;
use App\Models\RentalProcess;
use Illuminate\Support\Facades\DB;

/**
 * «💾 Guardar como plantilla» (2026-12-29, Alejandro: «este contrato será la plantilla de aval + pagarés, así iremos
 * construyendo plantillas listas en cada caso»). Copia las cláusulas de un contrato revisado a la plantilla de su caso de
 * garantía (`contract_templates.caso` = `guarantee_type`); FuenteRenta::plantilla() la prefiere para ese caso.
 * INVARIANTES: nunca la carátula (lleva nombres); nunca guarda si una cláusula trae escrito un dato de ESTE trato
 * (nombres, dirección, renta, CLABE) en vez de su {{variable}}; conserva las condiciones (`aplica_si`) de la general
 * por clave, para que lo opcional (amueblado, co-arrendatario…) siga saliendo solo cuando aplica; y las cláusulas
 * condicionales de la general que a ESTE trato no le tocaron (p. ej. co-arrendatario) se agregan con su condición.
 */
class PlantillaPorCaso
{
    public static function nombre(string $caso): string
    {
        return PlantillaVivienda2027::NOMBRE . ' · ' . (RentalProcess::GUARANTEE_TYPES[$caso] ?? $caso);
    }

    public static function de(?string $caso): ?ContractTemplate
    {
        return $caso ? ContractTemplate::active()->where('type', 'rental')->where('caso', $caso)->first() : null;
    }

    /** «SEGUNDA.- RENTA» → «RENTA», «IV.- …» → «…» (se vuelven a numerar al usar la plantilla). */
    public static function sinNumero(string $titulo): string
    {
        return preg_replace('/^(?:[IVXLC]+|[A-ZÁÉÍÓÚÑ]+(?:\s[A-ZÁÉÍÓÚÑ]+){0,2})\.-\s*/u', '', trim($titulo));
    }

    /** Datos de este trato escritos a mano en las cláusulas: [«título» => [«Karla Mora», …]]. */
    public static function datosEscritos(Contract $c, RentalProcess $r): array
    {
        $r->loadMissing(['ownerClient', 'tenantClient', 'coTenant', 'obligado', 'property']);
        $datos = array_filter([
            $r->ownerClient?->name, $r->tenantClient?->name, $r->coTenant?->name, $r->obligado?->name, $r->aval_nombre,
            $r->property?->address,
            $r->monthly_rent ? number_format((float) $r->monthly_rent, 2) : null,
            $r->ownerClient?->bank_clabe ? preg_replace('/\s+/', '', $r->ownerClient->bank_clabe) : null,
        ], fn($v) => is_string($v) && mb_strlen(trim($v)) >= 6);
        $hallazgos = [];
        foreach ($c->clauses()->where('section', '!=', 'caratula')->get() as $cl) {
            $texto = mb_strtolower(html_entity_decode(strip_tags((string) $cl->body)));
            foreach ($datos as $d) {
                if (str_contains($texto, mb_strtolower(trim($d)))) {
                    $hallazgos[$cl->title][] = trim($d);
                }
            }
        }

        return $hallazgos;
    }

    public static function guardar(Contract $c, RentalProcess $r): ContractTemplate
    {
        $caso = (string) $r->guarantee_type;
        $general = ContractTemplate::where('type', 'rental')->where('name', PlantillaVivienda2027::NOMBRE)->first();
        $condiciones = $general ? $general->clauses->pluck('aplica_si', 'key')->all() : [];

        return DB::transaction(function () use ($c, $r, $caso, $general, $condiciones) {
            $t = self::de($caso) ?? new ContractTemplate(['type' => 'rental', 'is_active' => true]);
            $t->forceFill([
                'name' => self::nombre($caso), 'type' => 'rental', 'caso' => $caso, 'desde_contrato_id' => $c->id,
                'body' => $general?->body ?? '', 'variables' => $general?->variables, 'is_active' => true,
                'uses_clauses' => true, 'numera_clausulas' => true, 'intent_target' => $general?->intent_target,
            ])->save();
            $t->clauses()->delete();
            $propias = $c->clauses()->where('section', '!=', 'caratula')->get();
            $tiene = $propias->pluck('key')->filter()->all();
            $faltan = $general ? $general->clauses->filter(fn($g) => $g->key && $g->aplica_si && ! in_array($g->key, $tiene, true)) : collect();
            foreach ($propias->concat($faltan)->sortBy('sort_order') as $cl) {
                ContractClause::create([
                    'clauseable_type' => ContractTemplate::class, 'clauseable_id' => $t->id,
                    'key' => $cl->key, 'title' => self::sinNumero($cl->title), 'body' => $cl->body,
                    'simple' => $cl->simple, 'nota_revision' => $cl->nota_revision, 'section' => $cl->section,
                    'aplica_si' => $cl->key ? ($condiciones[$cl->key] ?? null) : null,
                    'sort_order' => $cl->sort_order, 'is_locked' => false,
                ]);
            }
            // este contrato queda ligado a su plantilla (el aviso de «rearmar» compara contra ella)
            $c->update(['contract_template_id' => $t->id]);

            return $t->fresh('clauses');
        });
    }
}
