<?php

namespace App\Support;

use App\Models\GastoRecurrente;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Gastos fijos (2026-12-20, docs/funcionalidades/finanzas-gastos-fijos.md). Alejandro: «me gustaría dar de alta gastos
 * recurrentes como Inmuebles24, EasyBroker, ATT… son gastos mensuales».
 *
 *  - Se dan de alta una vez (monto, día de cobro, frecuencia) y `finanzas:gastos-fijos` (diario) registra cada cargo como
 *    Transaction el día que toca. Idempotente: `reference = fijo:{id}:{Y-m-d}` (nunca dos veces el mismo cargo).
 *  - Monto variable (ej. el teléfono): el cargo nace «por confirmar» con el monto de referencia; se confirma con el real.
 *  - En USD: se registra en MXN con el tipo de cambio de config('ai_pricing.usd_mxn_rate') y queda la nota con los USD.
 *  - «Hacer fijo» desde un gasto ya capturado: ese gasto queda como el cargo de su fecha (no se duplica el mes).
 */
class GastosFijos
{
    public const FRECUENCIAS = ['mensual' => 1, 'bimestral' => 2, 'trimestral' => 3, 'semestral' => 6, 'anual' => 12];

    public const FRECUENCIA_TXT = ['mensual' => 'Cada mes', 'bimestral' => 'Cada 2 meses', 'trimestral' => 'Cada 3 meses', 'semestral' => 'Cada 6 meses', 'anual' => 'Cada año'];

    /** Atajos para darlos de alta rápido (el monto lo pone él). */
    public const SUGERIDOS = [
        ['nombre' => 'Inmuebles24', 'categoria' => 'portales'],
        ['nombre' => 'EasyBroker', 'categoria' => 'portales'],
        ['nombre' => 'ATT · teléfono de oficina', 'categoria' => 'telefono', 'variable' => true],
        ['nombre' => 'Google Workspace (correos)', 'categoria' => 'software'],
        ['nombre' => 'Servidor y hosting', 'categoria' => 'software'],
        ['nombre' => 'Renta de oficina', 'categoria' => 'rent'],
    ];

    public static function tipoCambio(): float
    {
        return (float) config('ai_pricing.usd_mxn_rate', 18.5);
    }

    /** La fecha del cargo en el mes de $mes (el día 31 en febrero = último día). */
    private static function fechaEnMes(GastoRecurrente $g, Carbon $mes): Carbon
    {
        $m = $mes->copy()->startOfMonth();

        return $m->setDay(min(max(1, (int) $g->dia), $m->daysInMonth));
    }

    /** @return Collection<int, Carbon> los cargos de $g entre $desde y $hasta (inclusive). */
    public static function cargosEntre(GastoRecurrente $g, Carbon $desde, Carbon $hasta): Collection
    {
        $paso = self::FRECUENCIAS[$g->frecuencia] ?? 1;
        $out = collect();
        $inicio = $g->desde->copy()->startOfMonth();
        for ($i = 0; $i < 600; $i += $paso) {
            $f = self::fechaEnMes($g, $inicio->copy()->addMonthsNoOverflow($i));
            if ($f->lt($g->desde)) {
                continue;
            }
            if ($f->gt($hasta) || ($g->hasta && $f->gt($g->hasta))) {
                break;
            }
            if ($f->gte($desde->copy()->startOfDay())) {
                $out->push($f);
            }
        }

        return $out;
    }

    /** Desde dónde buscar el siguiente cargo: hoy, o el día después del último ya registrado si es posterior. */
    private static function desdePendiente(GastoRecurrente $g): Carbon
    {
        $sig = $g->ultimo_registro ? $g->ultimo_registro->copy()->addDay() : today();

        return $sig->gt(today()) ? $sig : today();
    }

    public static function proximoCobro(GastoRecurrente $g): ?Carbon
    {
        return $g->activo ? self::cargosEntre($g, self::desdePendiente($g), today()->addMonths(13))->first() : null;
    }

    /** Monto de un cargo en MXN. */
    public static function montoMxn(GastoRecurrente $g): float
    {
        return round((float) $g->monto * ($g->moneda === 'USD' ? self::tipoCambio() : 1), 2);
    }

    /** Lo que cuesta al mes (un anual de $12,000 = $1,000 al mes). */
    public static function alMes(GastoRecurrente $g): float
    {
        return self::montoMxn($g) / (self::FRECUENCIAS[$g->frecuencia] ?? 1);
    }

    /** @return array{al_mes: float, al_anio: float, activos: int, por_categoria: Collection} */
    public static function resumen(): array
    {
        $activos = rescue(fn () => GastoRecurrente::where('activo', true)->get(), collect(), false);
        $alMes = $activos->sum(fn ($g) => self::alMes($g));

        return ['al_mes' => $alMes, 'al_anio' => $alMes * 12, 'activos' => $activos->count(),
            'por_categoria' => $activos->groupBy('categoria')->map(fn ($g) => $g->sum(fn ($x) => self::alMes($x)))->sortDesc()];
    }

    /** Próximos cargos de todos los gastos activos: [['gasto', 'fecha', 'monto']]. */
    public static function proximos(int $dias = 30): Collection
    {
        return rescue(fn () => GastoRecurrente::where('activo', true)->get(), collect(), false)
            ->flatMap(fn ($g) => self::cargosEntre($g, self::desdePendiente($g), today()->addDays($dias))->map(fn ($f) => ['gasto' => $g, 'fecha' => $f, 'monto' => self::montoMxn($g)]))
            ->sortBy(fn ($x) => $x['fecha']->timestamp)->values();
    }

    public static function referencia(GastoRecurrente $g, Carbon $fecha): string
    {
        return 'fijo:' . $g->id . ':' . $fecha->toDateString();
    }

    /** Registra los cargos que ya tocaron y no están (hasta hoy). Devuelve cuántos creó. */
    public static function registrar(?GastoRecurrente $solo = null, ?Carbon $hoy = null): int
    {
        $hoy ??= today();
        $n = 0;
        $admin = rescue(fn () => User::where('role', 'admin')->value('id'), null, false);
        foreach ($solo ? collect([$solo]) : GastoRecurrente::where('activo', true)->get() as $g) {
            if (! $g->activo) {
                continue;
            }
            $desde = $g->ultimo_registro ? $g->ultimo_registro->copy()->addDay() : $g->desde->copy();
            foreach (self::cargosEntre($g, $desde, $hoy) as $f) {
                $ref = self::referencia($g, $f);
                if (Transaction::where('reference', $ref)->exists()) {
                    continue;
                }
                Transaction::create([
                    'type' => 'expense', 'category' => $g->categoria, 'description' => $g->nombre,
                    'amount' => self::montoMxn($g), 'currency' => 'MXN', 'date' => $f->toDateString(),
                    'payment_method' => $g->metodo ?: 'card', 'reference' => $ref, 'gasto_recurrente_id' => $g->id,
                    'por_confirmar' => (bool) $g->variable, 'user_id' => $g->user_id ?? $admin,
                    'notes' => trim('Gasto fijo (' . (self::FRECUENCIA_TXT[$g->frecuencia] ?? 'mensual') . ').'
                        . ($g->moneda === 'USD' ? ' USD $' . number_format((float) $g->monto, 2) . ' · tipo de cambio ' . self::tipoCambio() . '.' : '')
                        . ($g->variable ? ' Monto de referencia: confirma el real.' : '')),
                ]);
                $n++;
            }
            if ($hoy->gte($g->desde)) {
                $g->update(['ultimo_registro' => $hoy->toDateString()]);
            }
        }

        return $n;
    }

    /** Liga un gasto ya capturado como el cargo de su fecha (no se duplica ese mes). */
    public static function vincular(Transaction $t, GastoRecurrente $g): void
    {
        $t->update(['gasto_recurrente_id' => $g->id, 'reference' => self::referencia($g, Carbon::parse($t->date))]);
        if (! $g->ultimo_registro || Carbon::parse($t->date)->gt($g->ultimo_registro)) {
            $g->update(['ultimo_registro' => Carbon::parse($t->date)->toDateString()]);
        }
    }

    /** Datos para «Hacer fijo» desde un gasto capturado. */
    public static function desdeTransaccion(Transaction $t): array
    {
        $f = Carbon::parse($t->date);

        return ['nombre' => preg_replace('/\s+\d{6,}$/', '', (string) $t->description), 'categoria' => $t->category, 'monto' => (float) $t->amount,
            'moneda' => $t->currency ?: 'MXN', 'dia' => $f->day, 'frecuencia' => 'mensual', 'desde' => $f->toDateString(), 'metodo' => $t->payment_method ?: 'card',
            'transaction_id' => $t->id];
    }

    /**
     * Primer cobro por default al dar de alta: este mes si su día aún no pasa; si ya pasó, el próximo mes (lo de este mes
     * casi siempre ya está capturado a mano).
     */
    public static function primerCobroSugerido(int $dia): Carbon
    {
        $este = today()->startOfMonth()->setDay(min($dia, today()->daysInMonth));

        return $este->gte(today()) ? $este : today()->addMonthNoOverflow()->startOfMonth()->setDay(min($dia, today()->addMonthNoOverflow()->daysInMonth));
    }
}
