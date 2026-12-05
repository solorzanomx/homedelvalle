<?php

namespace App\Http\Controllers;

use App\Mail\V4\Mailables\RescheduleNotificacionMail;
use App\Mail\V4\Mailables\VisitaConfirmadaNotificacionMail;
use App\Models\Interaction;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class VisitResponseController extends Controller
{
    /** Evento para guardar la visita en su calendario (iPhone, Google, Outlook) — 2026-12-04. */
    public function calendario(string $token)
    {
        $v = Interaction::with(['property', 'user'])->where('visit_token', $token)->where('type', 'visit')->whereNotNull('scheduled_at')->firstOrFail();

        return response(\App\Support\VisitaCambios::ics($v), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="visita-home-del-valle.ics"',
        ]);
    }

    /**
     * "Tu visita" (2026-12-04): el inmueble con dirección y mapa, fecha, quién lo atiende y el botón para confirmar.
     * Abrirla NO confirma nada (WhatsApp y los filtros de correo abren las ligas solos para armar la vista previa).
     */
    public function pagina(string $token)
    {
        $v = Interaction::with(['client', 'formSubmission', 'property.photos', 'property.marketColonia', 'user'])
            ->where('visit_token', $token)->where('type', 'visit')->whereNotNull('scheduled_at')->firstOrFail();

        return response()->view('visit-response.visita', ['v' => $v], 200, ['X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function confirm(string $token)
    {
        $interaction = Interaction::with(['client', 'property', 'user'])
            ->where('visit_token', $token)
            ->firstOrFail();

        if ($interaction->confirmed_at) {
            return view('visit-response.already-confirmed');
        }
        if (in_array($interaction->outcome, ['cancelada', 'cancelled'], true) || $interaction->completed_at) {
            return redirect()->route('visit.pagina', $token);   // cancelada o ya pasó: la página lo explica
        }

        $interaction->update(['confirmed_at' => now()]);

        // Lead scoring — solo si ya es Client; un lead sin convertir no puntua todavia
        if ($interaction->client_id) {
            app(\App\Services\LeadScoringService::class)->processEvent(
                $interaction->client_id,
                'visit_completed',
                ['source' => 'visit_token_confirmed', 'interaction_id' => $interaction->id]
            );
        }

        // Confirmar asistencia es contacto real: si el lead seguia "new",
        // se sube a "contacted" (sin bajar de un estado mas avanzado).
        if ($interaction->formSubmission && $interaction->formSubmission->status === 'new') {
            $interaction->formSubmission->update([
                'status'       => 'contacted',
                'contacted_at' => $interaction->formSubmission->contacted_at ?? now(),
            ]);
        }

        // Notify broker: bell notification + custom HDV email
        if ($interaction->user_id) {
            $client = $interaction->client;
            $lead   = $interaction->formSubmission;
            $name   = $interaction->contactName() ?? 'El cliente';
            $url    = $client ? route('clients.show', $client) : ($lead ? route('admin.form-submissions.show', $lead) : null);

            Notification::create([
                'user_id' => $interaction->user_id,
                'type'    => 'system',
                'title'   => 'Visita confirmada',
                'body'    => "{$name} confirmó su asistencia para hoy a las " . ($interaction->scheduled_at?->format('H:i') ?? '—') . '.',
                'data'    => ['url' => $url, 'interaction_id' => $interaction->id],
            ]);

            if ($interaction->user?->email) {
                try {
                    Mail::to($interaction->user->email)
                        ->send(new VisitaConfirmadaNotificacionMail($interaction));
                } catch (\Exception $e) {
                    Log::warning('VisitaConfirmadaNotificacionMail failed: ' . $e->getMessage());
                }
            }
        }

        \App\Support\AvisosEquipo::visitaConfirmada($interaction);   // aviso al teléfono del asesor (2026-12-04)

        // Notify property owner if opted in
        if ($interaction->property?->owner?->portalUser) {
            $ownerUser = $interaction->property->owner->portalUser;
            $prefs = \App\Models\PortalNotificationPreference::forUser($ownerUser->id);
            if ($prefs->notify_visit_confirmed) {
                try {
                    Mail::to($ownerUser->email)->send(
                        new \App\Mail\Portal\VisitConfirmedOwnerMail($interaction)
                    );
                } catch (\Exception $e) {
                    Log::warning('VisitConfirmedOwnerMail failed: ' . $e->getMessage());
                }
            }
        }

        return view('visit-response.confirmed', compact('interaction'));
    }

    public function reschedule(string $token)
    {
        $interaction = Interaction::where('visit_token', $token)->firstOrFail();
        return view('visit-response.reschedule', compact('interaction'));
    }

    public function rescheduleSubmit(Request $request, string $token)
    {
        $interaction = Interaction::with(['client', 'property', 'user'])
            ->where('visit_token', $token)
            ->firstOrFail();

        $request->validate(['mensaje' => 'required|string|max:500']);

        $interaction->update([
            'reschedule_requested_at' => now(),
            'reschedule_message'      => $request->mensaje,
        ]);
        \App\Support\AvisosEquipo::visitaReagendar($interaction);   // aviso al teléfono del asesor (2026-12-04)

        // Scoring: reagendar es interés activo del cliente
        if ($interaction->client_id) {
            app(\App\Services\LeadScoringService::class)->processEvent(
                $interaction->client_id,
                'message_sent',
                ['source' => 'visit_reschedule_request', 'interaction_id' => $interaction->id]
            );
        }

        // Notify broker: bell notification + custom HDV email
        if ($interaction->user_id) {
            $client = $interaction->client;
            $lead   = $interaction->formSubmission;
            $name   = $interaction->contactName() ?? 'El cliente';
            $url    = $client ? route('clients.show', $client) : ($lead ? route('admin.form-submissions.show', $lead) : null);

            Notification::create([
                'user_id' => $interaction->user_id,
                'type'    => 'system',
                'title'   => 'Solicitud de reagendamiento',
                'body'    => "{$name} quiere reagendar su visita. Mensaje: " . ($interaction->reschedule_message ?? ''),
                'data'    => ['url' => $url, 'interaction_id' => $interaction->id],
            ]);

            if ($interaction->user?->email) {
                try {
                    Mail::to($interaction->user->email)
                        ->send(new RescheduleNotificacionMail($interaction));
                } catch (\Exception $e) {
                    Log::warning('RescheduleNotificacionMail failed: ' . $e->getMessage());
                }
            }
        }

        // Notify property owner if opted in
        if ($interaction->property?->owner?->portalUser) {
            $ownerUser = $interaction->property->owner->portalUser;
            $prefs = \App\Models\PortalNotificationPreference::forUser($ownerUser->id);
            if ($prefs->notify_visit_rescheduled) {
                try {
                    Mail::to($ownerUser->email)->send(
                        new \App\Mail\Portal\VisitRescheduledOwnerMail($interaction)
                    );
                } catch (\Exception $e) {
                    Log::warning('VisitRescheduledOwnerMail failed: ' . $e->getMessage());
                }
            }
        }

        return view('visit-response.reschedule-sent', compact('interaction'));
    }

    public function showFeedbackForm(string $token)
    {
        $interaction = Interaction::with('property')->where('visit_token', $token)->firstOrFail();
        return view('visit-response.feedback-form', compact('interaction'));
    }

    public function submitFeedback(Request $request, string $token)
    {
        $interaction = Interaction::where('visit_token', $token)->firstOrFail();

        $request->validate([
            'visitor_reaction'  => 'required|in:liked,neutral,disliked',
            'visitor_comment'   => 'nullable|string|max:600',
            'feedback_tags'     => 'nullable|array|max:8',
            'feedback_tags.*'   => 'in:' . implode(',', array_keys(\App\Support\OpinionesInmueble::GUSTO + \App\Support\OpinionesInmueble::DUDA)),
            'price_suggested'   => 'nullable|string|max:20',
            'price_perception'  => 'nullable|in:fair,negotiable,high',
            'advisor_rating'    => 'nullable|integer|min:1|max:5',
        ]);

        $interaction->update([
            'visitor_reaction'      => $request->visitor_reaction,
            'visitor_comment'       => $request->visitor_comment,
            // Llega al dueño solo después de que el asesor lo revise (2026-12-05)
            'comentario_dueno_estado' => filled($request->visitor_comment) ? 'pendiente' : null,
            'feedback_tags'         => array_values(array_unique((array) $request->input('feedback_tags', []))) ?: null,
            // "4,100,000" o "4.1 millones" → número; fuera de rango razonable se ignora
            'price_suggested'       => self::monto($request->input('price_suggested')),
            'price_perception'      => $request->price_perception,
            'advisor_rating'        => $request->advisor_rating,
            'feedback_submitted_at' => now(),
        ]);

        // 2026-12-03: el dueño se entera de cada opinión (anónima) y del acumulado para la conversación de precio
        \App\Support\AvisosDueno::opinionRecibida($interaction);
        \App\Support\AvisosEquipo::opinion($interaction);   // aviso al teléfono del asesor (2026-12-04)

        // Alerta al broker si la calificación pide atención inmediata —
        // sensibilización del dueño no puede esperar a que alguien revise
        // el timeline a mano.
        $needsAlert = $interaction->visitor_reaction === 'disliked' || $interaction->price_perception === 'high';
        if ($needsAlert && $interaction->user_id) {
            $client = $interaction->client;
            $lead   = $interaction->formSubmission;
            $name   = $interaction->contactName() ?? 'El visitante';
            $url    = $client ? route('clients.show', $client) : ($lead ? route('admin.form-submissions.show', $lead) : null);

            Notification::create([
                'user_id' => $interaction->user_id,
                'type'    => 'system',
                'title'   => 'Calificación a revisar',
                'body'    => "{$name} calificó su visita — revisa el detalle para hablar con el dueño.",
                'data'    => ['url' => $url, 'interaction_id' => $interaction->id],
            ]);

            if ($interaction->user?->email) {
                try {
                    Mail::to($interaction->user->email)
                        ->send(new \App\Mail\V4\Mailables\VisitFeedbackAlertMail($interaction));
                } catch (\Exception $e) {
                    Log::warning('VisitFeedbackAlertMail failed: ' . $e->getMessage());
                }
            }
        }

        return view('visit-response.feedback-sent', compact('interaction'));
    }

    /** "4,100,000", "$4.1M", "4.1 millones", "41000" → número; null si no es razonable (2026-12-05). */
    private static function monto(?string $t): ?float
    {
        $t = mb_strtolower(trim((string) $t));
        if ($t === '') {
            return null;
        }
        $mult = preg_match('/m(illones?)?\b|mdp/u', $t) ? 1_000_000 : (preg_match('/mil\b|k\b/u', $t) ? 1_000 : 1);
        $n = (float) str_replace(',', '', preg_replace('/[^\d.,]/', '', $t));
        $n = $n * ($mult > 1 && $n < 1000 ? $mult : 1);

        return $n >= 1000 && $n <= 1_000_000_000 ? round($n, 2) : null;
    }
}
