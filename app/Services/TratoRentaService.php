<?php

namespace App\Services;

use App\Models\Operation;
use App\Models\RentalProcess;
use App\Models\User;

/**
 * Camino único de una renta (decisión de Alejandro, 2026-11-29): "llega el lead y cuando quiere
 * formalizar o apartar el inmueble, ahí empieza el trato". docs/funcionalidades/trato-de-renta.md
 *
 *   Rentar → 2. En renta  (Operation type=renta: publicar y buscar inquilino)
 *        └─ el inquilino quiere apartar → nace el TRATO (RentalProcess, "Trámite con inquilino")
 *           ligado a esa Operation (operation_id) y la Operation avanza a "Investigación".
 *   Al cerrar la Operation, spawnRentalProcess() reutiliza ese trato (antes creaba uno duplicado).
 */
class TratoRentaService
{
    /** Etapa en que nace un trato que YA tiene inquilino (el apartado viene antes de investigar). */
    public const ETAPA_CON_INQUILINO = 'investigacion';

    /** La operación "En renta" activa de ese inmueble que aún no tiene trato. */
    public function operacionDe(?int $propertyId): ?Operation
    {
        if (! $propertyId) {
            return null;
        }

        return Operation::where('type', 'renta')->where('status', 'active')->where('property_id', $propertyId)
            ->whereDoesntHave('rentalProcess')->latest('id')->first();
    }

    /**
     * Liga un trato recién creado con su operación "En renta": operation_id, inquilino como
     * secondary_client de la operación, y la operación avanza a Investigación (si iba antes).
     */
    public function vincular(RentalProcess $trato, ?User $user = null): ?Operation
    {
        if ($trato->operation_id) {
            return $trato->operation;
        }
        $op = $this->operacionDe($trato->property_id);
        if (! $op) {
            return null;
        }

        $trato->update(['operation_id' => $op->id]);
        $cambios = [];
        if (! $op->secondary_client_id && $trato->tenant_client_id) {
            $cambios['secondary_client_id'] = $trato->tenant_client_id;
        }
        if (! $op->client_id && $trato->owner_client_id) {
            $cambios['client_id'] = $trato->owner_client_id;
        }
        if ($cambios) {
            $op->update($cambios);
        }

        $orden = Operation::RENTA_STAGES;
        $actual = array_search($op->stage, $orden, true);
        $destino = array_search(self::ETAPA_CON_INQUILINO, $orden, true);
        if ($trato->tenant_client_id && $user && $actual !== false && $destino !== false && $actual < $destino) {
            app(\App\Services\OperationChecklistService::class)->changeStage(
                $op, self::ETAPA_CON_INQUILINO, $user, "El inquilino quiere apartar: inicia el trato #{$trato->id}"
            );
        }

        return $op->fresh();
    }

    /**
     * Para spawnRentalProcess(): si ya hay un trato activo del mismo inmueble sin operación (nació al
     * apartar), se reutiliza en vez de crear otro.
     */
    public function tratoExistente(Operation $op): ?RentalProcess
    {
        return RentalProcess::where('property_id', $op->property_id)
            ->whereNull('operation_id')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->when($op->secondary_client_id, fn ($q) => $q->where(fn ($q2) => $q2->where('tenant_client_id', $op->secondary_client_id)->orWhereNull('tenant_client_id')))
            ->latest('id')->first();
    }
}
