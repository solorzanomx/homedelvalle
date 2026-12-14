<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Operation;
use App\Models\Property;
use App\Models\PurchaseOffer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Quiénes venden y quiénes compran (2026-12-14, docs/funcionalidades/duenos-y-compradores-multiples.md).
 * Alejandro: el inmueble es de dos hermanos que viven fuera y lo maneja su hermana (representante); «la promesa a nombre
 * de los dueños y el reconocimiento de comisión a nombre de los dos»; y los compradores son una pareja con Infonavit.
 *
 *  - Dueños: `property_owners`. Si no hay, el cliente ligado a la propiedad (si es propietario, no representante).
 *  - Apoderado: el cliente ligado como «representante» cuando hay dueños registrados (firma por ellos con su poder).
 *  - Compradores: el de la oferta aceptada (o el comprador del trato) + `operation_buyers`.
 * Una sola fuente para la promesa (Contrato de Compraventa), el adéndum de comisión y el expediente.
 */
class PartesOperacion
{
    /** @return Collection<int, Client> */
    public static function duenos(?Property $p): Collection
    {
        if (! $p) {
            return collect();
        }
        $ids = self::ids('property_owners', 'property_id', $p->id);
        if ($ids->isNotEmpty()) {
            return Client::whereIn('id', $ids)->get()->sortBy(fn ($c) => $ids->search($c->id))->values();
        }

        return $p->owner && $p->owner_relation !== 'representante' ? collect([$p->owner]) : collect();
    }

    /**
     * El representante que FIRMA con poder: solo si así se marcó (`firma_representante`), hay dueños registrados y no es
     * uno de ellos. Por defecto firman los dueños y el representante no aparece en los documentos (Alejandro, 2026-12-14).
     */
    public static function apoderado(?Property $p): ?Client
    {
        if (! $p || ! $p->firma_representante || $p->owner_relation !== 'representante' || ! $p->owner) {
            return null;
        }
        $registrados = self::ids('property_owners', 'property_id', $p->id);

        return $registrados->isNotEmpty() && ! $registrados->contains($p->client_id) ? $p->owner : null;
    }

    /** Vendedores de la operación: los dueños del inmueble o, si no hay, el cliente del trato. */
    public static function vendedores(Operation $op): Collection
    {
        $d = self::duenos($op->property);

        return $d->isNotEmpty() ? $d : collect([$op->client])->filter()->values();
    }

    public static function apoderadoDe(Operation $op): ?Client
    {
        return self::apoderado($op->property);
    }

    /** @return Collection<int, Client> */
    public static function compradores(Operation $op, ?PurchaseOffer $offer = null): Collection
    {
        $principal = $offer?->client ?? $op->secondaryClient;
        $ids = self::ids('operation_buyers', 'operation_id', $op->id);
        $extra = $ids->isEmpty() ? collect() : Client::whereIn('id', $ids)->get();

        return collect([$principal])->filter()->concat($extra)->unique('id')->values();
    }

    /** Nombre legal en MAYÚSCULAS o tal cual (PurchaseOfferGeneratorService::buyerInfo). */
    public static function nombre(?Client $c): string
    {
        return $c ? (\App\Services\PurchaseOfferGeneratorService::buyerInfo($c)['buyerName'] ?: (string) $c->name) : '—';
    }

    /** «A, B y C». */
    public static function lista(Collection $clientes, bool $mayusculas = false): string
    {
        $n = $clientes->map(fn ($c) => $mayusculas ? mb_strtoupper(self::nombre($c), 'UTF-8') : self::nombre($c))->values()->all();

        return match (count($n)) {
            0 => '—',
            1 => $n[0],
            default => implode(', ', array_slice($n, 0, -1)) . ' y ' . end($n),
        };
    }

    /** «SANDRA … y ERIC …, representados por su apoderada CARLA …». */
    public static function textoVendedores(Operation $op, bool $mayusculas = true): string
    {
        $v = self::vendedores($op);
        $apo = self::apoderadoDe($op);
        $txt = self::lista($v, $mayusculas);
        if ($apo) {
            $nom = $mayusculas ? mb_strtoupper(self::nombre($apo), 'UTF-8') : self::nombre($apo);
            $txt .= ', ' . ($v->count() > 1 ? 'representados' : 'representado') . ' por ' . $nom . ' en su carácter de apoderado(a)';
        }

        return $txt;
    }

    /** client_id registrados (vacío si el registro no está guardado o la tabla no existe todavía: se comporta como antes). */
    private static function ids(string $tabla, string $columna, $id): Collection
    {
        if (! $id) {
            return collect();
        }

        return rescue(fn () => DB::table($tabla)->where($columna, $id)->orderBy('id')->pluck('client_id'), collect(), false);
    }

    /**
     * Los otros compradores del mismo trato a los que $yo puede subirles documentos desde su Portal (2026-12-14: «que el
     * comprador entre al Portal y suba la documentación de su esposa, que va a comprar también»). Solo si $yo es comprador
     * de ese trato (el principal o uno adicional).
     *
     * @return Collection<int, Client>
     */
    public static function coCompradoresPara(Client $yo, Operation $op): Collection
    {
        if (! in_array($op->type, ['venta', 'captacion', 'comprador'], true)) {
            return collect();
        }
        $todos = self::compradores($op);

        return $todos->contains('id', $yo->id) ? $todos->reject(fn ($c) => $c->id === $yo->id)->values() : collect();
    }

    /** ¿$yo puede subir documentos a nombre de $otroId? Ambos compradores de un mismo trato de venta. */
    public static function puedeSubirPor(Client $yo, int $otroId): bool
    {
        $ops = rescue(fn () => DB::table('operation_buyers')->where('client_id', $otroId)->pluck('operation_id'), collect(), false)
            ->merge(Operation::where('secondary_client_id', $otroId)->pluck('id'));
        foreach (Operation::whereIn('id', $ops->unique())->get() as $op) {
            if (self::coCompradoresPara($yo, $op)->contains('id', $otroId)) {
                return true;
            }
        }

        return false;
    }
}
