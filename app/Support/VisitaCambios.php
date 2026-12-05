<?php

namespace App\Support;

use App\Models\Interaction;
use App\Models\User;
use Carbon\Carbon;

/**
 * Cambiar fecha, cancelar o borrar una visita — UNA sola regla para la app del celular y el CRM (2026-12-04,
 * docs/funcionalidades/agendar-visitas.md). Nunca en el pasado (incidente 2026-10-01), la confirmación se reinicia,
 * el recordatorio del día sale para la NUEVA fecha, al dueño se le avisa y todo queda en el historial (`envios`).
 */
class VisitaCambios
{
    /** Envíos que le llegan a la persona (si hubo alguno, la visita ya "existió" para ella y no se borra: se cancela). */
    public const ENVIOS_A_LA_PERSONA = ['aviso', 'confirmacion', 'recordatorio', 'nueva_fecha', 'cancelacion', 'cuestionario'];

    /** @return string|null error en palabras, o null si se cambió */
    public static function reprogramar(Interaction $v, Carbon $cuando, ?User $user): ?string
    {
        if ($v->type !== 'visit') {
            return 'No es una visita.';
        }
        if ($cuando->lt(now())) {
            return 'Esa fecha u hora ya pasó. Elige otra.';
        }
        if ($v->completed_at || $v->feedback_submitted_at) {
            return 'Esta visita ya se hizo. Agenda una nueva.';
        }
        $antes = $v->scheduled_at?->copy();
        $v->update(['scheduled_at' => $cuando, 'confirmed_at' => null, 'reminder_sent_at' => null, 'reschedule_requested_at' => null,
            'outcome' => in_array($v->outcome, ['cancelada', 'cancelled'], true) ? null : $v->outcome]);
        $v->registrarEnvio('cambio_fecha', 'app', $user, ['de' => $antes?->toIso8601String(), 'a' => $cuando->toIso8601String()]);
        AvisosDueno::visitaReprogramada($v, $antes);

        return null;
    }

    public static function cancelar(Interaction $v, ?User $user): void
    {
        $v->update(['outcome' => 'cancelada']);
        $v->registrarEnvio('cancelada', 'app', $user);
        AvisosDueno::visitaCancelada($v);
    }

    /** "Me equivoqué": solo si la persona no recibió nada todavía y no hay confirmación ni opinión. */
    public static function borrable(Interaction $v): bool
    {
        return $v->type === 'visit' && ! $v->confirmed_at && ! $v->feedback_submitted_at && ! $v->feedback_requested_at && ! $v->completed_at
            && ! collect($v->envios ?? [])->whereIn('tipo', self::ENVIOS_A_LA_PERSONA)->count();
    }

    public static function borrar(Interaction $v): bool
    {
        if (! self::borrable($v)) {
            return false;
        }
        AvisosDueno::visitaCancelada($v);   // si al dueño ya se le avisó que venía alguien
        $v->delete();

        return true;
    }

    /** Liga a la fecha en Google Calendar (para el correo). */
    public static function googleCalendar(Interaction $v): string
    {
        $ini = $v->scheduled_at->copy()->utc();

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE', 'text' => self::titulo($v),
            'dates' => $ini->format('Ymd\THis\Z') . '/' . $ini->copy()->addMinutes(45)->format('Ymd\THis\Z'),
            'details' => 'Home del Valle Bienes Raíces' . ($v->asesor()?->name ? ' · Te atiende ' . $v->asesor()->name : ''),
            'location' => self::direccion($v),
        ]);
    }

    public static function titulo(Interaction $v): string
    {
        return 'Visita' . ($v->property?->colony ? ' en ' . $v->property->colony : ' a inmueble') . ' · Home del Valle';
    }

    public static function direccion(Interaction $v): string
    {
        return collect([$v->property?->address, $v->property?->colony, 'CDMX'])->filter()->implode(', ');
    }

    /** Evento .ics (iPhone, Google, Outlook): con alarma 2 h antes. */
    public static function ics(Interaction $v): string
    {
        $esc = fn ($s) => str_replace(["\\", ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], (string) $s);
        $ini = $v->scheduled_at->copy()->utc();
        $a = $v->asesor();
        $tel = $a?->whatsapp ?: $a?->phone;
        $lineas = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Home del Valle//Visitas//ES', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:visita-' . $v->visit_token . '@homedelvalle.mx',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $ini->format('Ymd\THis\Z'),
            'DTEND:' . $ini->copy()->addMinutes(45)->format('Ymd\THis\Z'),
            'SUMMARY:' . $esc(self::titulo($v)),
            'LOCATION:' . $esc(self::direccion($v)),
            'DESCRIPTION:' . $esc('Te atiende ' . ($a?->name ?? 'tu asesor de Home del Valle') . ($tel ? ' · WhatsApp ' . $tel : '')
                . "\nSi necesitas cambiar: " . url("/visit/{$v->visit_token}/reschedule")),
            'STATUS:' . (in_array($v->outcome, ['cancelada', 'cancelled'], true) ? 'CANCELLED' : 'CONFIRMED'),
            'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc(self::titulo($v)), 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", $lineas) . "\r\n";
    }
}
