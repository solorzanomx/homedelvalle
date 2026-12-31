<?php

namespace App\Support;

use App\Models\Operation;
use App\Models\Task;
use App\Models\TramiteBitacora;
use App\Models\TramitePaso;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Seguimiento de cada paso de la 🗺 Ruta a la escritura (2026-12-31, docs/funcionalidades/ruta-a-la-escritura.md):
 *  - Bitácora: observaciones con fecha y autor (también salen en el Timeline de la venta).
 *  - «Quedó para…»: lo que prometió el responsable (valuador, notaría…) y un recordatorio el siguiente día hábil (o el
 *    que se elija). Es una tarea normal (`tipo = recordatorio`, `source = ruta`): sale en Tareas, Mi día y el aviso de la
 *    mañana. Si el paso se cumple (a mano o porque se subió el documento), la tarea se cierra sola (`cerrarCumplidos`,
 *    antes del aviso de las 9:00) y ya no molesta.
 *  - Recordatorio libre: «recuérdame el jueves preguntar por los puntos» (no se cierra solo).
 */
class RutaSeguimiento
{
    public const SOURCE = 'ruta';

    public static function observacion(Operation $op, string $clave, string $texto, ?User $u): TramiteBitacora
    {
        return self::anotar($op, $clave, 'observacion', $texto, null, $u);
    }

    /** «Quedó para…»: guarda el compromiso, reemplaza el recordatorio anterior y programa uno nuevo. */
    public static function compromiso(Operation $op, string $clave, Carbon $fecha, ?string $texto, ?Carbon $recordarEl, ?User $u): Task
    {
        $paso = RutaEscritura::paso($op, $clave);
        $p = TramitePaso::firstOrNew(['operation_id' => $op->id, 'clave' => $clave]);
        self::cancelar($p, 'Se reemplazó por un compromiso nuevo');
        $recordarEl ??= self::siguienteHabil($fecha);
        $quien = $paso['responsable_label'] ?? 'El responsable';
        $que = trim((string) $texto) ?: mb_strtolower($paso['titulo'] ?? 'el paso');
        $task = Task::create([
            'title' => \Illuminate\Support\Str::limit('🤝 ' . $quien . ' quedó para el ' . self::fecha($fecha) . ': ' . $que . ' — ¿ya cumplió?', 250),
            'description' => "Venta #{$op->id} · Ruta a la escritura · {$paso['titulo']}\n{$quien} quedó para el " . self::fecha($fecha) . ": {$que}.\n"
                . 'Si ya cumplió, márcalo hecho en la Ruta a la escritura (este recordatorio se cierra solo cuando el paso queda hecho). Si no, escríbele y registra la nueva fecha.',
            'tipo' => Recordatorios::TIPO, 'source' => self::SOURCE, 'operation_id' => $op->id,
            'user_id' => $u?->id ?? $op->user_id, 'due_date' => $recordarEl->toDateString(), 'priority' => 'high', 'status' => 'pending',
        ]);
        $p->fill(['compromiso_fecha' => $fecha->toDateString(), 'compromiso_texto' => trim((string) $texto) ?: null, 'compromiso_task_id' => $task->id])->save();
        self::anotar($op, $clave, 'compromiso', $quien . ' quedó para el ' . self::fecha($fecha) . ': ' . $que . '. Recordatorio el ' . self::fecha($recordarEl) . '.', $fecha, $u);

        return $task;
    }

    public static function recordatorio(Operation $op, string $clave, Carbon $cuando, string $texto, ?User $u): Task
    {
        $paso = RutaEscritura::paso($op, $clave);
        $task = Task::create([
            'title' => \Illuminate\Support\Str::limit('📅 ' . trim($texto), 250),
            'description' => "Venta #{$op->id} · Ruta a la escritura · {$paso['titulo']}\n" . trim($texto),
            'tipo' => Recordatorios::TIPO, 'source' => self::SOURCE, 'operation_id' => $op->id,
            'user_id' => $u?->id ?? $op->user_id, 'due_date' => $cuando->toDateString(), 'priority' => 'medium', 'status' => 'pending',
        ]);
        self::anotar($op, $clave, 'recordatorio', 'Recordatorio para el ' . self::fecha($cuando) . ': ' . trim($texto), $cuando, $u);

        return $task;
    }

    /** El paso se cumplió: se cierra el recordatorio del compromiso y se borra el compromiso. */
    public static function alCumplir(Operation $op, string $clave, string $como): void
    {
        $p = TramitePaso::where('operation_id', $op->id)->where('clave', $clave)->first();
        if ($p && $p->compromiso_task_id) {
            $t = Task::find($p->compromiso_task_id);
            if ($t && ! in_array($t->status, ['completed', 'cancelled'], true)) {
                $t->update(['status' => 'completed', 'completed_at' => now(), 'description' => $t->description . "\n\n✓ Se cerró sola: el paso quedó hecho ({$como})."]);
            }
            $p->fill(['compromiso_task_id' => null])->save();
        }
    }

    /**
     * Antes del aviso de la mañana: cierra los recordatorios de compromisos cuyo paso ya está hecho (también los que se
     * marcaron solos al subir el documento). Devuelve cuántos cerró.
     */
    public static function cerrarCumplidos(): int
    {
        $n = 0;
        $pasos = TramitePaso::whereNotNull('compromiso_task_id')->get()->groupBy('operation_id');
        foreach ($pasos as $opId => $lista) {
            $op = Operation::find($opId);
            if (! $op) {
                continue;
            }
            $ruta = RutaEscritura::aplica($op) ? RutaEscritura::para($op) : null;
            $hechos = $ruta ? collect($ruta['frentes'])->flatMap(fn ($f) => $f['pasos'])->where('hecho', true)->pluck('clave')->all() : [];
            foreach ($lista as $p) {
                if (! $ruta || in_array($p->clave, $hechos, true)) {
                    self::alCumplir($op, $p->clave, $ruta ? 'lo marcó el CRM' : 'la venta ya no está en trámite');
                    self::anotar($op, $p->clave, 'sistema', 'El recordatorio del compromiso se cerró solo: el paso ya está hecho.', null, null);
                    $n++;
                }
            }
        }

        return $n;
    }

    public static function anotar(Operation $op, string $clave, string $tipo, string $texto, ?Carbon $fecha, ?User $u): TramiteBitacora
    {
        return TramiteBitacora::create([
            'operation_id' => $op->id, 'clave' => $clave, 'user_id' => $u?->id, 'tipo' => $tipo,
            'texto' => \Illuminate\Support\Str::limit(trim($texto), 600, ''), 'fecha' => $fecha?->toDateString(),
        ]);
    }

    public static function siguienteHabil(Carbon $d): Carbon
    {
        $n = $d->copy()->addDay();
        while ($n->isWeekend()) {
            $n->addDay();
        }

        return $n;
    }

    private static function cancelar(TramitePaso $p, string $motivo): void
    {
        if ($p->compromiso_task_id && ($t = Task::find($p->compromiso_task_id)) && ! in_array($t->status, ['completed', 'cancelled'], true)) {
            $t->update(['status' => 'cancelled', 'description' => $t->description . "\n\n" . $motivo . '.']);
        }
    }

    private static function fecha(Carbon $d): string
    {
        return $d->locale('es')->isoFormat('D [de] MMMM');
    }
}
