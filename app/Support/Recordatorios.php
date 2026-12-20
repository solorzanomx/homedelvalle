<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Recordatorios de seguimiento — iguales en leads y clientes (2026-12-15, docs/funcionalidades/recordatorios.md).
 *
 * Caso real: «el depa se desocupa en enero, háblame entonces». Antes, en leads era solo una fecha (`next_follow_up_at`)
 * SIN motivo, que la cadencia automática reemplazaba al registrar otro intento, que se borraba al cerrar o mandar a
 * nutrición y que no pasaba al cliente al convertir. En clientes era una tarea escondida. Ahora un recordatorio es UNA
 * tarea (`tipo = recordatorio`) con su motivo: sale en Tareas, Hoy, la app y el aviso de la mañana; la cadencia nunca la
 * toca; al convertir el lead pasa al cliente.
 */
class Recordatorios
{
    public const TIPO = 'recordatorio';

    /** Días de anticipación desde los que se avisa también un día antes (para llegar con contexto). */
    public const AVISO_PREVIO_DESDE = 30;

    public static function crear(FormSubmission|Client $para, Carbon $cuando, string $motivo, ?int $responsableId, ?User $autor, bool $pausa = false, ?string $hora = null): Task
    {
        $esLead = $para instanceof FormSubmission;
        $motivo = trim($motivo);
        $responsableId ??= $esLead ? ($para->assigned_to ?? $autor?->id) : ($para->assigned_user_id ?? $autor?->id);
        $tel = LeadResumen::tel10($esLead ? $para->phone : ($para->whatsapp ?: $para->phone));

        $task = Task::create([
            'title' => \Illuminate\Support\Str::limit('📅 ' . $motivo, 250),
            'description' => 'Recordatorio: ' . $motivo . ($tel ? "\n\nAbrir WhatsApp: https://wa.me/52" . $tel : ''),
            'tipo' => self::TIPO,
            'user_id' => $responsableId,
            'client_id' => $esLead ? $para->client_id : $para->id,
            'form_submission_id' => $esLead ? $para->id : null,
            'due_date' => $cuando->toDateString(),
            ...(Calendario::horaValida($hora) ? ['hora' => $hora] : []),   // hora opcional (2026-12-20)
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        if ($esLead) {
            $cambios = [];
            if ($pausa) {
                // «Me pidió que le hable después»: contestó, no cuenta como sin respuesta; la cadencia espera hasta ese día
                $cambios = ['next_follow_up_at' => $cuando->copy()->setTime(10, 0), 'unanswered_attempts' => 0,
                    'responded_at' => $para->responded_at ?? now(), 'contacted_at' => $para->contacted_at ?? now()];
                if (($para->status ?? 'new') === 'new') {
                    $cambios['status'] = 'contacted';
                }
            } elseif (! $para->next_follow_up_at || $para->next_follow_up_at->gt($cuando->copy()->setTime(10, 0))) {
                $cambios['next_follow_up_at'] = $cuando->copy()->setTime(10, 0);   // que también salga en «Seguimiento hoy» ese día
            }
            if ($cambios) {
                $para->update($cambios);
            }
        }

        Interaction::create([
            'client_id' => $esLead ? $para->client_id : $para->id,
            'form_submission_id' => $esLead ? $para->id : null,
            'user_id' => $autor?->id ?? $responsableId,
            'type' => 'note',
            'description' => ($pausa ? '⏸ Pidió que le hablemos después. ' : '📅 Recordatorio para el ') . $cuando->locale('es')->isoFormat('D [de] MMMM [de] YYYY') . ': ' . $motivo,
        ]);

        return $task;
    }

    /** Recordatorios pendientes de la persona (el más próximo primero). */
    public static function pendientes(FormSubmission|Client $para): Collection
    {
        $q = Task::where('tipo', self::TIPO)->whereNotIn('status', ['completed', 'cancelled']);
        $para instanceof FormSubmission
            ? $q->where('form_submission_id', $para->id)
            : $q->where('client_id', $para->id);

        return $q->orderBy('due_date')->get();
    }

    /** El motivo sin el ícono (para mostrar «📅 15 ene · su depa se desocupa»). */
    public static function motivo(Task $t): string
    {
        return trim(preg_replace('/^📅\s*/u', '', (string) $t->title));
    }

    /** Al convertir el lead: sus recordatorios (y los de los leads repetidos que adopta) pasan a la ficha del cliente. */
    public static function pasarACliente(array $leadIds, Client $client): int
    {
        return Task::whereIn('form_submission_id', $leadIds)->whereNull('client_id')->update(['client_id' => $client->id]);
    }

    /** Recordatorios de mañana que se pusieron con un mes o más de anticipación: aviso un día antes. */
    public static function paraAvisarManana(int $userId): Collection
    {
        return Task::with(['client', 'formSubmission'])->where('tipo', self::TIPO)->where('user_id', $userId)
            ->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', today()->addDay())
            ->whereDate('created_at', '<=', today()->addDay()->subDays(self::AVISO_PREVIO_DESDE))->get();
    }
}
