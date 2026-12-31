<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;

/**
 * Qué sigue después del resumen de «Analiza tu predio» (2026-12-17, docs/funcionalidades/analiza-tu-predio.md). Caso real:
 * el dueño abrió su resumen desde el correo (Resend: «clicked») y el CRM no se enteraba; la página solo tenía WhatsApp.
 *  - `abrio()`: abrir el resumen (liga firmada del correo) → nota en su historial (una vez al día) y caliente.
 *  - `pideLlamada()`: «Prefiero que me llamen» → tarea para hoy al responsable + aviso al celular (una vez al día).
 */
class AnalizaPredioSeguimiento
{
    public const TURNOS = ['manana' => 'en la mañana', 'tarde' => 'en la tarde', 'cualquiera' => 'a cualquier hora'];

    public static function abrio(FormSubmission $lead): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        $texto = '👀 Abrió su resumen del predio';
        if (Interaction::where('form_submission_id', $lead->id)->where('description', 'like', $texto . '%')->whereDate('created_at', today())->exists()) {
            return;
        }
        Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id, 'user_id' => LeadNutricion::responsableId($lead),
            'type' => 'note', 'description' => $texto . ' (buen momento para escribirle).']);
        self::calentar($lead);
    }

    /** @return bool false si ya lo había pedido hoy */
    public static function pideLlamada(FormSubmission $lead, string $turno): bool
    {
        $texto = '📞 Pidió que le llamemos';
        if (Interaction::where('form_submission_id', $lead->id)->where('description', 'like', $texto . '%')->whereDate('created_at', today())->exists()) {
            return false;
        }
        $cuando = self::TURNOS[$turno] ?? self::TURNOS['cualquiera'];
        $resp = LeadNutricion::responsableId($lead);
        $nombre = LeadSituacion::nombreReal($lead) ?? 'El dueño del predio';
        Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id, 'user_id' => $resp,
            'type' => 'note', 'description' => $texto . ' ' . $cuando . ', desde su resumen del predio.']);
        Task::create(['user_id' => $resp, 'title' => '📞 Llamar a ' . $nombre . ' (' . $cuando . '): pidió que le llamemos por su predio',
            'description' => 'Lo pidió desde el resumen de «Analiza tu predio». Objetivo: la visita de diagnóstico de 30 minutos (dos horarios). Nunca dar pesos por teléfono.'
                . ($lead->phone ? "\nTel. " . $lead->phone : '') . "\n\nLead: " . route('admin.form-submissions.show', $lead),
            'priority' => 'high', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'analiza_predio', 'form_submission_id' => $lead->id, 'client_id' => $lead->client_id]);
        $lead->update(['next_follow_up_at' => now()]);
        self::calentar($lead);

        if (AvisosPush::configurado()) {
            app()->terminating(function () use ($lead, $resp, $nombre, $cuando) {
                try {
                    $u = $resp ? User::find($resp) : null;
                    AvisosPush::enviar($u ? [$u] : AvisosPush::equipo(), 'lead_nuevo', '📞 ' . SeguimientoMovil::nombre($nombre) . ' pidió que le llamen',
                        'Por su predio · ' . $cuando . '. Llámale hoy.', route('movil.lead', $lead, false), null, true);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Aviso pide llamada: ' . $e->getMessage());
                }
            });
        }

        return true;
    }

    private static function calentar(FormSubmission $lead): void
    {
        if ($lead->lead_temperature !== 'hot' && ! in_array($lead->status, ['lost', 'won'], true)) {
            $lead->update(['lead_temperature' => 'hot']);
        }
    }

    /** Primer nombre del responsable, para «Te llama Alejandro». */
    public static function asesor(FormSubmission $lead): ?string
    {
        $u = LeadResumen::responsable($lead);

        return $u ? EstiloMensajes::pila($u->full_name ?: $u->name) : null;
    }
}
