<?php

namespace App\Support;

use App\Models\Interaction;
use App\Models\User;
use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\ConferenceData;
use Google\Service\Calendar\ConferenceSolutionKey;
use Google\Service\Calendar\CreateConferenceRequest;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;

/**
 * Agenda del CRM en el Google Calendar de cada persona (2026-12-22, docs/funcionalidades/agenda-llamadas-y-calendario.md).
 * Alejandro: «conectar mi Google business para agendar videollamadas…» y luego «¿lo mismo con llamadas y citas?».
 *
 * 📞 llamadas, 🎥 videollamadas (con sala de Meet si no se pegó liga) y 🏠 visitas a inmuebles se crean, mueven y borran
 * solas en el Google Calendar de quien las atiende. Se disparan con los eventos del modelo Interaction (created /
 * updated / deleted), así que cualquier camino cuenta: CRM, app, formulario o calendario.
 * Cuenta de servicio con delegación de dominio y el permiso `calendar.events`, actuando como el responsable (correo
 * @homedelvalle.mx). Google NO le manda nada al cliente (`sendUpdates=none`): lo que le llega es el WhatsApp o el correo
 * del CRM, que respetan el modo prueba. NUNCA bloquea: si Google falla, se agenda igual en el CRM.
 */
class GoogleMeet
{
    public const CANCELADAS = ['cancelada', 'cancelled', 'llamada_cancelada'];

    /** Para pruebas: fn (string $correo) => objeto con ->events (insert/patch/delete). */
    public static $servicio = null;

    public static ?string $ultimoError = null;

    public static function disponible(): bool
    {
        if (self::$servicio !== null) {
            return true;
        }
        if (app()->runningUnitTests()) {
            return false;   // las pruebas nunca tocan un calendario real
        }

        return (bool) config('services.google_calendar.activo', true)
            && is_file(base_path((string) config('services.google_calendar.credentials_path')));
    }

    /** ¿Esta interacción va al calendario? Llamadas y visitas con hora, sin terminar ni cancelar. */
    public static function aplica(Interaction $i): bool
    {
        return in_array($i->type, ['llamada', 'visit'], true) && $i->scheduled_at && ! $i->completed_at
            && ! in_array($i->outcome, self::CANCELADAS, true);
    }

    /** Quién la atiende: en llamadas el responsable; en visitas el asesor del lead o cliente. */
    public static function responsable(Interaction $i): ?User
    {
        return $i->type === 'visit' ? $i->asesor() : $i->user;
    }

    /** El calendario donde va: el correo de Workspace del responsable (o null). */
    public static function calendarioDe(Interaction $i): ?string
    {
        $correo = mb_strtolower(trim((string) self::responsable($i)?->email));
        $dominio = mb_strtolower((string) config('services.google_calendar.dominio', 'homedelvalle.mx'));

        return $correo !== '' && str_ends_with($correo, '@' . $dominio) ? $correo : null;
    }

    // ─── Eventos del modelo (Interaction::booted) ──────────────────────────────

    public static function alCrear(Interaction $i): void
    {
        if (self::aplica($i) && $i->scheduled_at->gt(now()->subHour())) {
            self::crear($i);
        }
    }

    public static function alCambiar(Interaction $i): void
    {
        if ($i->wasChanged('outcome') && in_array($i->outcome, self::CANCELADAS, true)) {
            self::cancelar($i);

            return;
        }
        if ($i->wasChanged('scheduled_at') && self::aplica($i)) {
            $i->google_event_id ? self::mover($i) : self::crear($i);   // reprogramar una cancelada la vuelve a crear
        }
    }

    public static function alBorrar(Interaction $i): void
    {
        self::cancelar($i);
    }

    // ─── Crear, mover, cancelar ──────────────────────────────────────────────

    /** Crea el evento (con sala de Meet si es videollamada sin liga) y lo guarda en la interacción. true si quedó. */
    public static function crear(Interaction $i): bool
    {
        self::$ultimoError = null;
        if ($i->google_event_id || ! self::aplica($i)) {
            return false;
        }
        if (! self::disponible()) {
            return self::fallo('Google Calendar no está conectado.');
        }
        if (! ($cal = self::calendarioDe($i))) {
            return self::fallo('Quien la atiende no tiene correo @' . config('services.google_calendar.dominio') . '.');
        }
        $conMeet = $i->type === 'llamada' && $i->modalidad === 'video' && ! $i->meeting_url;
        try {
            $ev = self::evento($i);
            if ($conMeet) {
                $ev->setConferenceData(new ConferenceData(['createRequest' => new CreateConferenceRequest([
                    'requestId' => 'hdv-ll-' . $i->id . '-' . substr(md5((string) microtime(true)), 0, 8),
                    'conferenceSolutionKey' => new ConferenceSolutionKey(['type' => 'hangoutsMeet']),
                ])]));
            }
            $hecho = self::servicio($cal)->events->insert('primary', $ev, ['conferenceDataVersion' => 1, 'sendUpdates' => 'none']);
            $datos = ['google_event_id' => $hecho->getId(), 'google_calendar' => $cal];
            if ($conMeet) {
                $datos['meeting_url'] = $hecho->getHangoutLink()
                    ?: collect($hecho->getConferenceData()?->getEntryPoints() ?? [])->firstWhere('entryPointType', 'video')?->getUri();
            }
            $i->forceFill($datos)->saveQuietly();

            return ! $conMeet || ! empty($datos['meeting_url']) ?: self::fallo('Google creó el evento pero sin sala de Meet.');
        } catch (\Throwable $e) {
            report($e);

            return self::fallo(self::motivo($e));
        }
    }

    /** Nueva hora (desde la ficha, la app o arrastrando en el calendario). */
    public static function mover(Interaction $i): void
    {
        if (! $i->google_event_id || ! $i->google_calendar || ! self::disponible()) {
            return;
        }
        try {
            self::servicio($i->google_calendar)->events->patch('primary', $i->google_event_id, self::evento($i), ['sendUpdates' => 'none']);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function cancelar(Interaction $i): void
    {
        if (! $i->google_event_id || ! $i->google_calendar || ! self::disponible()) {
            return;
        }
        try {
            self::servicio($i->google_calendar)->events->delete('primary', $i->google_event_id, ['sendUpdates' => 'none']);
        } catch (\Throwable $e) {
            report($e);
        }
        if ($i->exists) {
            $i->forceFill(['google_event_id' => null, 'google_calendar' => null])->saveQuietly();
        }
    }

    /** `php artisan google:probar-meet {correo}`: crea un evento de prueba con Meet, lo borra y dice qué falta. */
    public static function probar(string $correo): array
    {
        if (! self::disponible()) {
            return [false, 'No encuentro la cuenta de servicio en ' . config('services.google_calendar.credentials_path') . '.'];
        }
        try {
            $ini = now()->addDay()->setTime(9, 0);
            $ev = new Event(['summary' => 'Prueba de Home del Valle (se borra sola)',
                'start' => new EventDateTime(['dateTime' => $ini->toIso8601String()]), 'end' => new EventDateTime(['dateTime' => $ini->copy()->addMinutes(15)->toIso8601String()]),
                'conferenceData' => new ConferenceData(['createRequest' => new CreateConferenceRequest(['requestId' => 'hdv-prueba-' . uniqid(),
                    'conferenceSolutionKey' => new ConferenceSolutionKey(['type' => 'hangoutsMeet'])])])]);
            $svc = self::servicio($correo);
            $hecho = $svc->events->insert('primary', $ev, ['conferenceDataVersion' => 1, 'sendUpdates' => 'none']);
            $liga = $hecho->getHangoutLink();
            $svc->events->delete('primary', $hecho->getId(), ['sendUpdates' => 'none']);

            return [(bool) $liga, $liga ? "Listo: creé y borré un evento en el calendario de {$correo} con la liga {$liga}." : 'Creó el evento pero sin sala de Meet: revisa que Meet esté activo para esa cuenta en admin.google.com.'];
        } catch (\Throwable $e) {
            return [false, self::motivo($e) . ' [' . mb_substr($e->getMessage(), 0, 300) . ']'];
        }
    }

    /** El evento: es el calendario del propio asesor, así que lleva nombre, teléfono y liga a la ficha. */
    private static function evento(Interaction $i): Event
    {
        $tz = config('app.timezone', 'America/Mexico_City');
        $ficha = $i->form_submission_id ? route('admin.form-submissions.show', $i->form_submission_id) : ($i->client_id ? route('clients.show', $i->client_id) : null);
        $nombre = Llamadas::nombre($i);
        $tel = Llamadas::telefono($i);
        if ($i->type === 'visit') {
            $min = 45;   // igual que el .ics de la visita
            $titulo = '🏠 Visita · ' . $nombre . ($i->property?->colony ? ' · ' . $i->property->colony : '');
            $lugar = VisitaCambios::direccion($i);
            $desc = collect([$i->property?->title ? 'Inmueble: ' . $i->property->title : null, $tel ? 'Tel. ' . $tel : null,
                $i->property_id ? 'Inmueble en el CRM: ' . route('properties.show', $i->property_id) : null])->filter()->implode("\n");
        } else {
            $min = $i->duracion_min ?: 30;
            $video = $i->modalidad === 'video';
            $titulo = ($video ? '🎥 Videollamada · ' : '📞 Llamada · ') . $nombre;
            $lugar = $video ? ($i->meeting_url ?: null) : ($tel ? 'Tel. ' . $tel : null);
            $desc = collect([trim(preg_replace('/^(🎥 Videollamada|📞 Llamada) agendada:?\s*/u', '', (string) $i->description)) ?: null,
                ! $video && $tel ? 'Llamar: tel:+52' . $tel : null, $video && $i->meeting_url ? 'Liga: ' . $i->meeting_url : null])->filter()->implode("\n");
        }

        return new Event(array_filter([
            'summary' => $titulo,
            'location' => $lugar,
            'description' => trim($desc . ($ficha ? "\n\nFicha en el CRM: {$ficha}" : '')),
            'start' => new EventDateTime(['dateTime' => $i->scheduled_at->toIso8601String(), 'timeZone' => $tz]),
            'end' => new EventDateTime(['dateTime' => $i->scheduled_at->copy()->addMinutes($min)->toIso8601String(), 'timeZone' => $tz]),
            'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => $i->type === 'visit' ? 60 : 10]]],
        ], fn ($v) => $v !== null && $v !== ''));
    }

    private static function servicio(string $correo)
    {
        if (self::$servicio) {
            return (self::$servicio)($correo);
        }
        $c = new GoogleClient();
        $c->setAuthConfig(base_path((string) config('services.google_calendar.credentials_path')));
        $c->setScopes([Calendar::CALENDAR_EVENTS]);
        $c->setSubject($correo);   // delegación de dominio: actúa como el responsable

        return new Calendar($c);
    }

    private static function motivo(\Throwable $e): string
    {
        $m = $e->getMessage();

        return match (true) {
            str_contains($m, 'unauthorized_client') => 'Falta el permiso calendar.events en la delegación de dominio (admin.google.com).',
            str_contains($m, 'accessNotConfigured') || str_contains($m, 'has not been used') => 'Falta habilitar Google Calendar API en Google Cloud.',
            str_contains($m, 'invalid_grant') => 'Google no reconoce ese correo del responsable en Workspace.',
            default => 'Google respondió: ' . mb_substr($m, 0, 160),
        };
    }

    private static function fallo(string $por): bool
    {
        self::$ultimoError = $por;

        return false;
    }
}
