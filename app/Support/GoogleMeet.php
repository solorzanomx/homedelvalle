<?php

namespace App\Support;

use App\Models\Interaction;
use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\ConferenceData;
use Google\Service\Calendar\ConferenceSolutionKey;
use Google\Service\Calendar\CreateConferenceRequest;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;

/**
 * Videollamadas con liga de Google Meet automática (2026-12-22, docs/funcionalidades/agenda-llamadas-y-calendario.md).
 * Alejandro: «conectar mi Google business para agendar videollamadas y que se agenden en la app del video».
 *
 * Al agendar una 🎥 videollamada SIN liga pegada, el CRM crea el evento en el Google Calendar de quien la atiende,
 * con su sala de Meet. Usa la cuenta de servicio con delegación de dominio y el permiso `calendar.events`, actuando
 * como el responsable (su correo debe ser de Workspace). Así aparece en Calendar y en la app de Meet.
 * Mover → cambia el evento; cancelar → lo borra. Google NO le manda nada al cliente (`sendUpdates=none`): la liga
 * le llega por el WhatsApp o el correo del CRM, que respetan el modo prueba. NUNCA bloquea: si Google falla, la
 * llamada se agenda igual y la liga se pega a mano.
 */
class GoogleMeet
{
    /** Para pruebas: fn (string $correo) => objeto con ->events (insert/patch/delete). */
    public static $servicio = null;

    public static ?string $ultimoError = null;

    public static function disponible(): bool
    {
        return (bool) config('services.google_calendar.activo', true)
            && (self::$servicio !== null || is_file(base_path((string) config('services.google_calendar.credentials_path'))));
    }

    /** El calendario donde va: el correo de Workspace del responsable (o null y por qué no). */
    public static function calendarioDe(Interaction $i): ?string
    {
        $correo = mb_strtolower(trim((string) $i->user?->email));
        $dominio = mb_strtolower((string) config('services.google_calendar.dominio', 'homedelvalle.mx'));

        return $correo !== '' && str_ends_with($correo, '@' . $dominio) ? $correo : null;
    }

    /** Crea el evento con su sala de Meet y guarda la liga en la llamada. true si quedó. */
    public static function crear(Interaction $i): bool
    {
        self::$ultimoError = null;
        if ($i->modalidad !== 'video' || $i->meeting_url || $i->google_event_id || ! $i->scheduled_at) {
            return false;
        }
        if (! self::disponible()) {
            return self::fallo('Google Meet no está conectado.');
        }
        if (! ($cal = self::calendarioDe($i))) {
            return self::fallo('El responsable no tiene correo @' . config('services.google_calendar.dominio') . '.');
        }
        try {
            $ev = self::evento($i);
            $ev->setConferenceData(new ConferenceData(['createRequest' => new CreateConferenceRequest([
                'requestId' => 'hdv-ll-' . $i->id . '-' . substr(md5((string) microtime(true)), 0, 8),
                'conferenceSolutionKey' => new ConferenceSolutionKey(['type' => 'hangoutsMeet']),
            ])]));
            $hecho = self::servicio($cal)->events->insert('primary', $ev, ['conferenceDataVersion' => 1, 'sendUpdates' => 'none']);
            $liga = $hecho->getHangoutLink() ?: collect($hecho->getConferenceData()?->getEntryPoints() ?? [])->firstWhere('entryPointType', 'video')?->getUri();
            $i->forceFill(['google_event_id' => $hecho->getId(), 'google_calendar' => $cal, 'meeting_url' => $liga ?: null])->save();

            return (bool) $liga ?: self::fallo('Google creó el evento pero sin sala de Meet.');
        } catch (\Throwable $e) {
            report($e);

            return self::fallo(self::motivo($e));
        }
    }

    /** Nueva hora (desde la ficha o arrastrando en el calendario). */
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

    /** Título sin datos sensibles más allá del nombre (es el calendario del propio asesor) y liga a la ficha. */
    private static function evento(Interaction $i): Event
    {
        $fin = $i->scheduled_at->copy()->addMinutes($i->duracion_min ?: 30);
        $tz = config('app.timezone', 'America/Mexico_City');
        $ficha = $i->form_submission_id ? route('admin.form-submissions.show', $i->form_submission_id) : ($i->client_id ? route('clients.show', $i->client_id) : null);

        return new Event([
            'summary' => 'Videollamada · ' . Llamadas::nombre($i) . ' · Home del Valle',
            'description' => trim(preg_replace('/^🎥 Videollamada agendada:?\s*/u', '', (string) $i->description) . ($ficha ? "\n\nFicha en el CRM: {$ficha}" : '')),
            'start' => new EventDateTime(['dateTime' => $i->scheduled_at->toIso8601String(), 'timeZone' => $tz]),
            'end' => new EventDateTime(['dateTime' => $fin->toIso8601String(), 'timeZone' => $tz]),
            'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => 10]]],
        ]);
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
