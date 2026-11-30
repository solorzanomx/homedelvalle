<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Operation;
use App\Models\Property;
use App\Models\RentalProcess;
use Illuminate\Support\Collection;

/**
 * Documentos del cliente POR INMUEBLE (2026-11-30, docs/funcionalidades/documentos-por-inmueble.md).
 *
 * Antes la pestaña Documentos de la ficha juntaba todo: con una clienta de 3 inmuebles no se sabía de cuál era cada
 * archivo, los contratos solo se veían dentro de cada trato, y "Del inmueble" revisaba los 3 juntos (una escritura
 * subida de uno marcaba ✓ a los tres). Aquí se arma, por cada inmueble donde el cliente tiene un papel (dueño,
 * inquilino, co-arrendatario, obligado, comprador): sus tratos con liga, sus contratos, su checklist (solo al dueño)
 * y SUS documentos. Solo LEE; nunca mueve ni cambia documentos.
 *
 * Qué documentos ve el cliente en cada inmueble: los suyos (client_id = él) ligados a ese inmueble o a uno de sus
 * tratos, y los "del inmueble" sin persona (client_id vacío). Nunca los de otra persona del mismo trato (p. ej. el
 * dueño no ve la INE del inquilino en su ficha; esa vive en el trato).
 */
class ClienteInmuebles
{
    /** Lo que se le pide al dueño de cada inmueble. */
    public const CHECKLIST_DUENO = [
        'Escritura' => ['escritura'],
        'Predial' => ['predial'],
        'Boleta de agua' => ['agua'],
    ];

    /** Lo que se puede subir a un inmueble desde la ficha del cliente. */
    public const CATEGORIAS_INMUEBLE = [
        'escritura', 'predial', 'agua', 'carta_no_adeudo_mantenimiento', 'reglamento_condominio', 'cancelacion_hipoteca',
        'carta_finiquito', 'libertad_gravamen', 'rental_contract', 'poliza_contract', 'contrato_compraventa', 'other',
    ];

    private const ROLES = ['owner' => 'Propietario', 'tenant' => 'Inquilino', 'co_tenant' => 'Co-arrendatario',
        'obligado' => 'Obligado solidario', 'buyer' => 'Comprador'];

    /**
     * @return array{inmuebles: array<int, array>, personales: Collection, sin_inmueble: Collection}
     */
    public static function para(Client $client): array
    {
        $cid = $client->id;

        $rentas = RentalProcess::with('property')
            ->where(fn ($q) => $q->where('owner_client_id', $cid)->orWhere('tenant_client_id', $cid)
                ->orWhere('co_tenant_client_id', $cid)->orWhere('obligado_client_id', $cid))
            ->get();
        $ops = Operation::with('property')->whereNotNull('property_id')
            ->where(fn ($q) => $q->where('client_id', $cid)->orWhere('secondary_client_id', $cid))
            ->get();

        // Inmuebles: los suyos primero, luego los de sus tratos
        $props = $client->ownedProperties()->get()->keyBy('id');
        foreach ($rentas->pluck('property')->merge($ops->pluck('property'))->filter() as $p) {
            $props->put($p->id, $props->get($p->id) ?? $p);
        }

        $docs = self::documentos($client, $props->keys(), $rentas->pluck('id'), $ops->pluck('id'));
        $contratos = Contract::query()
            ->where(fn ($q) => $q->whereIn('rental_process_id', $rentas->pluck('id'))->orWhereIn('operation_id', $ops->pluck('id')))
            ->with('currentVersion')->latest()->get();

        $usados = [];
        $inmuebles = [];
        foreach ($props as $p) {
            $rentasP = $rentas->where('property_id', $p->id);
            $opsP = $ops->where('property_id', $p->id);
            $roles = [];
            if ($p->client_id == $cid) {
                $roles['owner'] = true;
            }
            foreach ($rentasP as $r) {
                foreach (['owner' => 'owner_client_id', 'tenant' => 'tenant_client_id', 'co_tenant' => 'co_tenant_client_id', 'obligado' => 'obligado_client_id'] as $rol => $col) {
                    if ($r->{$col} == $cid) {
                        $roles[$rol] = true;
                    }
                }
            }
            foreach ($opsP as $o) {
                $esPrincipal = $o->client_id == $cid;
                $roles[match (true) {
                    $esPrincipal && in_array($o->type, ['venta', 'captacion', 'renta'], true) => 'owner',
                    $o->type === 'inquilino' || ($o->type === 'renta' && ! $esPrincipal) => 'tenant',
                    default => 'buyer',
                }] = true;
            }
            $esDueno = isset($roles['owner']);

            $docsP = $docs->filter(fn ($d) => $d->property_id == $p->id
                || ($d->rental_process_id && $rentasP->contains('id', $d->rental_process_id))
                || ($d->operation_id && $opsP->contains('id', $d->operation_id)))->values();
            foreach ($docsP as $d) {
                $usados[$d->id] = true;
            }

            $tratos = $rentasP->toBase()->map(fn ($r) => [
                'label' => 'Renta #' . $r->id, 'etapa' => $r->stage_label, 'activo' => ! in_array($r->status, ['completed', 'cancelled'], true),
                'url' => route('rentals.show', $r->id),
            ])->merge($opsP->toBase()->map(fn ($o) => [
                'label' => (Operation::TYPES[$o->type] ?? ucfirst($o->type)) . ' #' . $o->id, 'etapa' => $o->stage_label,
                'activo' => $o->status === 'active', 'url' => route('operations.show', $o->id),
            ]))->sortByDesc('activo')->values()->all();

            $inmuebles[] = [
                'property' => $p,
                'roles' => array_values(array_intersect_key(self::ROLES, $roles)),
                'es_dueno' => $esDueno,
                'tratos' => $tratos,
                'checklist' => $esDueno ? self::checklist($docsP) : [],
                'contratos' => $contratos->filter(fn ($c) => ($c->rental_process_id && $rentasP->contains('id', $c->rental_process_id))
                    || ($c->operation_id && $opsP->contains('id', $c->operation_id)))->values(),
                'docs' => $docsP,
            ];
        }

        $resto = $docs->reject(fn ($d) => isset($usados[$d->id]));
        $personales = $resto->filter(fn ($d) => in_array($d->category, Document::PERSONAL_CATEGORIES, true) || ! self::esDelInmueble($d))->values();
        $sinInmueble = $resto->reject(fn ($d) => $personales->contains('id', $d->id))->values();

        return ['inmuebles' => $inmuebles, 'personales' => $personales, 'sin_inmueble' => $sinInmueble];
    }

    /** Faltantes del dueño en todos sus inmuebles (para el "Faltan N" de la pestaña). */
    public static function faltantes(array $armado): int
    {
        return collect($armado['inmuebles'])->sum(fn ($i) => collect($i['checklist'])->whereIn('estado', ['falta', 'rechazado'])->count());
    }

    public static function esDelInmueble(Document $d): bool
    {
        return in_array($d->category, self::CATEGORIAS_INMUEBLE, true) && $d->category !== 'other';
    }

    /** Ids de inmuebles a los que se puede ligar un documento de este cliente. */
    public static function inmueblesPermitidos(Client $client): Collection
    {
        return collect(self::para($client)['inmuebles'])->pluck('property.id');
    }

    private static function documentos(Client $client, Collection $propIds, Collection $rentaIds, Collection $opIds): Collection
    {
        // Presentaciones, opiniones de valor y documentos de captación tienen su propio bloque en la pestaña
        return Document::query()
            ->where(function ($q) use ($client, $propIds, $rentaIds, $opIds) {
                $q->where('client_id', $client->id)
                    ->orWhere(fn ($q2) => $q2->whereNull('client_id')->where(fn ($q3) => $q3
                        ->whereIn('property_id', $propIds)->orWhereIn('rental_process_id', $rentaIds)->orWhereIn('operation_id', $opIds)));
            })
            ->whereNotIn('category', ['presentation_pdf', 'opinion_valor'])
            ->whereNull('captacion_id')
            ->with(['uploader', 'events.user'])
            ->latest()->get();
    }

    /** Escritura/predial/agua de UN inmueble (los documentos ya filtrados a ese inmueble). */
    public static function checklist(Collection $docs): array
    {
        $out = [];
        foreach (self::CHECKLIST_DUENO as $label => $cats) {
            $mios = $docs->whereIn('category', $cats);
            $vivos = $mios->reject(fn ($d) => $d->status === 'rejected');
            $out[] = ['label' => $label, 'categoria' => $cats[0], 'estado' => match (true) {
                $vivos->contains('status', 'verified') => 'ok',
                $vivos->isNotEmpty() => 'revision',
                $mios->isNotEmpty() => 'rechazado',
                default => 'falta',
            }];
        }

        return $out;
    }
}
