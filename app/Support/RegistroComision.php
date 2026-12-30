<?php

namespace App\Support;

use App\Models\Commission;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión de Finanzas (2026-12-15, docs/funcionalidades/finanzas-revision.md): que todo lo que gana Home del Valle
 * llegue a Finanzas. Convención (la que ya usaban las comisiones de 2024):
 *  - una Commission con broker_id = null = la parte de Home del Valle (status pending = por cobrar, paid = cobrada);
 *  - una Commission con broker_id = bróker externo = la parte compartida (pending = por pagar, paid = pagada);
 *  - un Transaction de ingreso SOLO por la parte de Home del Valle.
 * Idempotente: volver a correrlo actualiza, nunca duplica.
 */
class RegistroComision
{
    /** Etapas de una renta en las que el contrato ya está firmado (la comisión ya se ganó). */
    public const RENTA_FIRMADA = ['entrega', 'activo', 'renovacion', 'cerrado'];

    /** Captura (o corrige) la comisión de una venta cerrada. */
    public static function venta(Operation $op, float $total, ?int $brokerId = null, float $compartida = 0, ?Carbon $cobradaEl = null): void
    {
        $compartida = $brokerId ? max(0, min($compartida, $total)) : 0;
        $neto = round($total - $compartida, 2);
        $pct = (float) $op->amount > 0 ? round($total / (float) $op->amount * 100, 2) : null;
        $op->forceFill(['commission_amount' => $total, 'commission_percentage' => $pct])->saveQuietly();

        $fecha = $cobradaEl ?? $op->completed_at ?? $op->closed_at ?? now();
        self::guardar(['operation_id' => $op->id], $neto, $brokerId, $compartida, $cobradaEl, $fecha, [
            'description' => 'Comisión de venta — ' . ($op->property?->title ? \Illuminate\Support\Str::limit($op->property->title, 60) : "operación #{$op->id}"),
            'property_id' => $op->property_id, 'user_id' => $op->user_id,
        ], $pct);
    }

    /** Registra la comisión de una renta firmada (si tiene monto). Devuelve false si no aplica. */
    public static function renta(RentalProcess $r): bool
    {
        if (! Schema::hasColumn('commissions', 'rental_process_id') || (float) $r->commission_amount <= 0
            || ! in_array($r->stage, self::RENTA_FIRMADA, true)) {
            return false;
        }
        // Una renta ligada a una operación que ya registró su comisión no se cuenta dos veces
        if ($r->operation_id && Commission::where('operation_id', $r->operation_id)->exists()) {
            return false;
        }
        $compartida = (float) ($r->broker_id ? $r->broker_commission_amount : 0);
        $neto = round((float) $r->commission_amount - $compartida, 2);
        $fecha = $r->lease_start_date ?? $r->completed_at ?? now();
        self::guardar(['rental_process_id' => $r->id], $neto, $r->broker_id, $compartida, null, $fecha, [
            'description' => 'Comisión de renta — ' . ($r->property?->title ? \Illuminate\Support\Str::limit($r->property->title, 60) : "trato #{$r->id}"),
            'property_id' => $r->property_id, 'user_id' => $r->user_id,
        ], $r->commission_percentage ? (float) $r->commission_percentage : null);

        return true;
    }

    private static function guardar(array $llave, float $neto, ?int $brokerId, float $compartida, ?Carbon $cobradaEl, $fecha, array $tx, ?float $pct): void
    {
        $hdv = Commission::firstOrNew($llave + ['broker_id' => null]);
        // commissions.percentage es NOT NULL en producción (2026-12-15: el primer registro de rentas tronó): 0 si no hay
        $hdv->fill(['amount' => $neto, 'percentage' => $pct ?? 0]);
        if ($cobradaEl) {
            $hdv->fill(['status' => 'paid', 'paid_at' => $cobradaEl]);
        } elseif (! $hdv->exists) {
            $hdv->status = 'pending';
        }
        $hdv->save();

        if ($brokerId && $compartida > 0) {
            $ext = Commission::firstOrNew($llave + ['broker_id' => $brokerId]);
            $ext->fill(['amount' => $compartida, 'percentage' => $ext->percentage ?? 0, 'notes' => 'Comisión compartida con otro bróker']);
            if (! $ext->exists) {
                $ext->status = 'pending';
            }
            $ext->save();
        }

        // transactions.user_id es NOT NULL en producción: si el trato no tiene asesor, el primer administrador
        $tx['user_id'] = $tx['user_id'] ?? \App\Models\User::whereIn('role', ['super_admin', 'admin'])->orderBy('id')->value('id')
            ?? \App\Models\User::orderBy('id')->value('id');
        $t = Transaction::firstOrNew($llave + ['type' => 'income', 'category' => 'commission']);
        $t->fill($tx + ['amount' => $neto, 'currency' => 'MXN', 'date' => Carbon::parse($fecha)->toDateString()]);
        $t->save();
        if (! $hdv->transaction_id) {
            $hdv->forceFill(['transaction_id' => $t->id])->saveQuietly();
        }
    }

    /**
     * Las comisiones de un trato de renta (2026-12-30, para marcarla cobrada desde el trato): la de Home del Valle
     * (`hdv`, broker_id null) y la compartida con un bróker externo (`externa`). Si la renta viene de una operación que
     * ya registró su comisión, son las de esa operación. Con $registrar (solo en POST) registra la de la renta si ya aplica
     * y aún no existía (normalmente ya la registró RentalProcess::saved).
     * @return array{hdv: ?Commission, externa: ?Commission}
     */
    public static function deRenta(RentalProcess $r, bool $registrar = false): array
    {
        if (! Schema::hasColumn('commissions', 'rental_process_id')) {
            return ['hdv' => null, 'externa' => null];
        }
        $q = fn () => Commission::query()->where(fn ($w) => $w->where('rental_process_id', $r->id)
            ->when($r->operation_id, fn ($x) => $x->orWhere('operation_id', $r->operation_id)));
        if ($registrar && ! $q()->exists()) {
            rescue(fn () => self::renta($r), null, true);
        }
        $todas = $q()->get();

        return ['hdv' => $todas->firstWhere('broker_id', null), 'externa' => $todas->first(fn ($c) => $c->broker_id !== null)];
    }
}
