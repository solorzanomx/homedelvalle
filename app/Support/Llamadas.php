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
 * Llamadas y videollamadas con día y HORA (2026-12-20, docs/funcionalidades/agenda-llamadas-y-calendario.md).
 * Alejandro: «en los leads y en clientes… que se pueda agendar una llamada y en un futuro videollamada… necesito agendar
 * horas para llamadas».
 *
 *  - Viven como Interaction `type = llamada` (scheduled_at, duracion_min, modalidad telefono|video, meeting_url), igual que
 *    las visitas: así salen en el historial, en el calendario y en la app sin otra tabla.
 *  - Agendarla NO es contactarlo (no cuenta como «último contacto»); lo que cuenta es el RESULTADO: Contestó / No contestó
 *    entran a la cadencia del lead con LeadSeguimiento (como el botón «Llamé»).
 *  - En un lead, la llamada ES el próximo seguimiento (`next_follow_up_at` = la hora de la llamada): no sale como vencido.
 *  - Choques: avisa si se empalma con otra llamada, una visita o una tarea con hora del mismo responsable.
 *  - Mensaje listo para confirmarle por WhatsApp (EstiloMensajes) y correo con el evento de calendario (.ics) por
 *    EmailService + ModoPrueba::manual. Aviso al celular 10 minutos antes (`llamadas:avisar`).
 */
class Llamadas
{
    public const TIPO = 'llamada';

    public const MODALIDADES = ['telefono' => '📞 Llamada', 'video' => '🎥 Videollamada'];

    public const DURACIONES = [15 => '15 min', 30 => '30 min', 45 => '45 min', 60 => '1 hora'];

    public const RESULTADOS = [
        'contesto' => '✓ Hablamos',
        'no_contesto' => 'No contestó',
        'cancelada' => 'Se canceló',
    ];

    /** Lo pendiente de una persona (lead o cliente), de la más próxima a la más lejana. */
    public static function pendientes(FormSubmission|Client $para): Collection
    {
        return Interaction::where('type', self::TIPO)->whereNull('completed_at')
            ->where($para instanceof Client ? 'client_id' : 'form_submission_id', $para->id)
            ->orderBy('scheduled_at')->get();
    }

    public static function agendar(FormSubmission|Client $para, Carbon $cuando, string $modalidad, int $duracion, ?string $url, ?string $motivo, ?User $autor, ?int $responsableId = null): Interaction
    {
        $esLead = $para instanceof FormSubmission;
        $responsableId ??= $esLead ? ($para->assigned_to ?? $autor?->id) : ($para->assigned_user_id ?? $autor?->id);
        $i = Interaction::create([
            'type' => self::TIPO,
            'form_submission_id' => $esLead ? $para->id : null,
            'client_id' => $esLead ? $para->client_id : $para->id,
            'user_id' => $responsableId,
            'scheduled_at' => $cuando,
            'modalidad' => isset(self::MODALIDADES[$modalidad]) ? $modalidad : 'telefono',
            'meeting_url' => $modalidad === 'video' ? ($url ?: null) : null,
            'duracion_min' => isset(self::DURACIONES[$duracion]) ? $duracion : 30,
            'description' => self::titulo($modalidad) . ' agendada' . ($motivo ? ': ' . trim($motivo) : ''),
        ]);
        if ($esLead && ! in_array($para->status, ['lost', 'won'], true)) {
            $para->update(['next_follow_up_at' => $cuando]);   // la llamada es su próximo seguimiento
        }
        GoogleMeet::crear($i);   // videollamada sin liga pegada → sala de Meet en su Google Calendar (2026-12-22)

        return $i;
    }

    /** Cambiar la hora (arrastrando en el calendario o desde la ficha). */
    public static function mover(Interaction $i, Carbon $cuando): void
    {
        $i->update(['scheduled_at' => $cuando, 'reminder_sent_at' => null]);
        GoogleMeet::mover($i);
        $lead = $i->formSubmission;
        if ($lead && ! in_array($lead->status, ['lost', 'won'], true)) {
            $lead->update(['next_follow_up_at' => $cuando]);
        }
    }

    /** Resultado: contestó / no contestó (entran a la cadencia del lead) o cancelada. */
    public static function resultado(Interaction $i, string $resultado, ?string $nota, ?User $user): void
    {
        $i->update(['outcome' => 'llamada_' . $resultado, 'completed_at' => now(),
            'description' => trim($i->description . ' · ' . (self::RESULTADOS[$resultado] ?? $resultado) . ($nota ? ' — ' . $nota : ''))]);
        if ($resultado === 'cancelada') {
            GoogleMeet::cancelar($i);   // que no se quede en su Google Calendar
        }
        $lead = $i->formSubmission;
        if ($lead && $resultado !== 'cancelada') {
            LeadSeguimiento::registrar($lead, $resultado === 'contesto' ? 'contesto' : 'llamada_sin_respuesta',
                trim(self::titulo($i->modalidad) . ' agendada' . ($nota ? ': ' . $nota : '')), $user);
        } elseif ($lead && $resultado === 'cancelada' && $lead->next_follow_up_at?->equalTo($i->scheduled_at)) {
            $lead->update(['next_follow_up_at' => now()->addDay()->startOfDay()->setHour(10)]);   // que no se quede sin seguimiento
        } elseif (! $lead && $i->client_id && $resultado === 'contesto') {
            Interaction::create(['client_id' => $i->client_id, 'user_id' => $user?->id, 'type' => 'call',
                'description' => 'Hablamos por ' . ($i->modalidad === 'video' ? 'videollamada' : 'teléfono') . ($nota ? ': ' . $nota : '')]);
        }
    }

    /**
     * Lo que se empalma con [inicio, inicio + duración] del mismo responsable: otras llamadas, visitas (60 min) y tareas con
     * hora (30 min). @return Collection<int, string> frases para el aviso
     */
    public static function choques(?int $userId, Carbon $inicio, int $duracion, ?int $excepto = null): Collection
    {
        if (! $userId) {
            return collect();
        }
        $fin = $inicio->copy()->addMinutes($duracion);
        $empalma = fn (Carbon $a, int $min) => $a->lt($fin) && $a->copy()->addMinutes($min)->gt($inicio);
        $out = collect();
        foreach (Interaction::with(['formSubmission:id,full_name', 'client:id,name'])->whereIn('type', [self::TIPO, 'visit'])->where('user_id', $userId)
            ->whereNull('completed_at')->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->whereBetween('scheduled_at', [$inicio->copy()->subHours(2), $fin])->when($excepto, fn ($q) => $q->whereKeyNot($excepto))->get() as $x) {
            if ($empalma($x->scheduled_at, $x->type === 'visit' ? 60 : ($x->duracion_min ?: 30))) {
                $out->push(($x->type === 'visit' ? 'Visita' : self::titulo($x->modalidad)) . ' a las ' . $x->scheduled_at->format('g:i a') . ' con ' . self::nombre($x));
            }
        }
        foreach (rescue(fn () => Task::where('user_id', $userId)->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', $inicio->toDateString())->whereNotNull('hora')->get(), collect(), false) as $t) {
            $a = Carbon::parse($inicio->toDateString() . ' ' . $t->hora);
            if ($empalma($a, 30)) {
                $out->push('Tarea a las ' . $a->format('g:i a') . ': ' . \Illuminate\Support\Str::limit($t->title, 50));
            }
        }

        return $out;
    }

    /** Tres horarios libres para proponer (entre semana 10:00–18:30, sábado 10:00–13:00), cada media hora. */
    public static function libres(?User $u, int $n = 3, int $duracion = 30): Collection
    {
        $out = collect();
        $dia = now();
        for ($d = 0; $d < 8 && $out->count() < $n; $d++, $dia = $dia->copy()->addDay()) {
            if ($dia->isSunday()) {
                continue;
            }
            [$ini, $fin] = $dia->isSaturday() ? ['10:00', '13:00'] : ['10:00', '18:30'];
            for ($c = $dia->copy()->setTimeFromTimeString($ini); $c->lte($dia->copy()->setTimeFromTimeString($fin)) && $out->count() < $n; $c->addMinutes(30)) {
                if ($c->gt(now()->addMinutes(45)) && self::choques($u?->id, $c, $duracion)->isEmpty()
                    && ! $out->contains(fn ($o) => $o->isSameDay($c))) {   // uno por día: opciones de verdad distintas
                    $out->push($c->copy());
                }
            }
        }

        return $out;
    }

    public static function titulo(?string $modalidad): string
    {
        return $modalidad === 'video' ? '🎥 Videollamada' : '📞 Llamada';
    }

    public static function nombre(Interaction $i): string
    {
        return $i->client?->name ?? ($i->formSubmission ? LeadResumen::nombreLista($i->formSubmission) : 'Contacto');
    }

    public static function telefono(Interaction $i): ?string
    {
        return LeadResumen::tel10($i->client?->whatsapp ?: $i->client?->phone ?: $i->formSubmission?->phone);
    }

    public static function correo(Interaction $i): ?string
    {
        return LeadResumen::correoReal($i->client?->email ?: $i->formSubmission?->email);
    }

    /** «el martes 22 de diciembre a las 5:00 pm» */
    public static function cuando(Carbon $c): string
    {
        return 'el ' . $c->locale('es')->isoFormat('dddd D [de] MMMM') . ' a las ' . $c->format('g:i') . ($c->hour < 12 ? ' am' : ' pm');
    }

    /** WhatsApp para confirmarle la llamada (tú, termina con pregunta). */
    public static function mensaje(Interaction $i, ?User $asesor = null): string
    {
        $asesor ??= $i->user;
        $nombre = $i->client?->name ?? ($i->formSubmission ? LeadSituacion::nombreReal($i->formSubmission) : null);
        $video = $i->modalidad === 'video';
        $txt = EstiloMensajes::inicio($nombre, $asesor?->name) . ' '
            . ($video ? 'Te comparto la liga para nuestra videollamada ' : 'Quedamos de hablar ') . self::cuando($i->scheduled_at)
            . ($video ? ($i->meeting_url ? ":\n" . $i->meeting_url . "\n\nÁbrela desde tu celular o computadora; no necesitas instalar nada." : '; un rato antes te mando la liga.')
                : ($asesor?->phone ? ', te marco del ' . $asesor->phone . '.' : ', te marco a este número.'));

        return $txt . ' ¿Te sigue quedando bien ese horario?';
    }

    public static function waUrl(Interaction $i, ?User $asesor = null): ?string
    {
        $tel = self::telefono($i);

        return $tel ? 'https://wa.me/52' . $tel . '?text=' . rawurlencode(self::mensaje($i, $asesor)) : null;
    }

    /** Evento .ics (alarma 10 min antes) para el correo al cliente y el feed del calendario. */
    public static function ics(Interaction $i, bool $paraCliente = true): string
    {
        return Calendario::icsDe([Calendario::eventoLlamada($i, $paraCliente)], 'Home del Valle · Llamadas');
    }

    /** Correo al cliente con el evento de calendario (manual, por EmailService: respeta el modo prueba). */
    public static function enviarCorreo(Interaction $i, ?User $user): bool
    {
        $email = self::correo($i);
        if (! $email || ! ModoPrueba::permitidoManual($email)) {
            return false;
        }
        $dir = storage_path('app/tmp');
        @mkdir($dir, 0775, true);
        $ics = $dir . '/llamada-' . $i->id . '-' . uniqid() . '.ics';
        file_put_contents($ics, self::ics($i));
        $html = view('emails.llamada-agendada', ['i' => $i, 'asesor' => $i->user ?? $user])->render();
        try {
            $ok = ModoPrueba::manual(fn () => app(\App\Services\EmailService::class)->send($email,
                ($i->modalidad === 'video' ? 'Nuestra videollamada ' : 'Nuestra llamada ') . self::cuando($i->scheduled_at), $html,
                $i->client?->name ?? $i->formSubmission?->full_name, null, $user, [$ics]));
        } finally {
            @unlink($ics);
        }
        if ($ok) {
            $i->registrarEnvio('aviso', 'email', $user);
        }

        return (bool) $ok;
    }
}
