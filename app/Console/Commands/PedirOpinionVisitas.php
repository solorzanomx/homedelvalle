<?php

namespace App\Console\Commands;

use App\Mail\V4\Mailables\VisitFeedbackRequestMail;
use App\Models\Interaction;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Pide la opinión de cada visita sola, ~2 h después (2026-12-03, docs/funcionalidades/visitas-opinion-y-promocion.md).
 * Antes solo existía el botón "Solicitar opinión" en la ficha y, si nadie lo picaba, nunca se pedía.
 * Con correo: VisitFeedbackRequestMail (Mailer de Laravel → modo prueba). Sin correo: tarea para el asesor con el
 * WhatsApp listo (nunca WhatsApp automático). Una sola vez por visita (feedback_requested_at).
 */
class PedirOpinionVisitas extends Command
{
    protected $signature = 'visits:pedir-opinion {--dry-run}';

    protected $description = 'Pide la opinión de las visitas de hace 2 a 48 horas (correo o tarea con WhatsApp)';

    /** Resultados de una visita que no ocurrió: no se pide opinión. */
    private const NO_OCURRIO = ['cancelada', 'cancelled', 'no_asistio', 'no_show', 'reagendada'];

    public function handle(): int
    {
        $visitas = Interaction::with(['client', 'formSubmission', 'property', 'user'])
            ->where('type', 'visit')->whereNotNull('visit_token')
            ->whereBetween('scheduled_at', [now()->subHours(48), now()->subHours(2)])
            ->whereNull('feedback_submitted_at')->whereNull('feedback_requested_at')->whereNull('reschedule_requested_at')
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', self::NO_OCURRIO))
            ->get();
        $correos = $tareas = 0;
        foreach ($visitas as $v) {
            $email = $v->contactEmail();
            if ($this->option('dry-run')) {
                $this->line(($email ? 'correo' : 'tarea') . " · visita {$v->id} · " . ($v->contactName() ?? '—'));

                continue;
            }
            try {
                if ($email && ($quien = $v->client ?? $v->formSubmission)) {
                    $addr = collect([$v->property?->address, $v->property?->colony])->filter()->implode(', ');
                    Mail::to($email)->send(new VisitFeedbackRequestMail($v, $quien, $addr));
                    $correos++;
                } elseif ($wa = $v->whatsappFeedbackUrl()) {
                    Task::create([
                        'user_id' => $v->user_id ?? \App\Models\User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->value('id'), 'client_id' => $v->client_id, 'property_id' => $v->property_id,
                        'title' => 'Pedir opinión de la visita: ' . ($v->contactName() ?? 'visitante'),
                        'description' => "No tiene correo. Mándale el cuestionario por WhatsApp (3 preguntas):\n{$wa}",
                        'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'visita_opinion',
                    ]);
                    $tareas++;
                }
                $v->update(['feedback_requested_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('visits:pedir-opinion', ['visita' => $v->id, 'error' => $e->getMessage()]);
            }
        }
        $this->info("Opinión pedida: {$correos} por correo, {$tareas} tareas con WhatsApp.");

        return self::SUCCESS;
    }
}
