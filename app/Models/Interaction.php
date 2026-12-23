<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Interaction extends Model
{
    protected $fillable = [
        'client_id', 'form_submission_id', 'property_id', 'valuation_id', 'user_id', 'type', 'description',
        'scheduled_at', 'completed_at',
        'visit_token', 'confirmed_at', 'reminder_sent_at',
        'reschedule_requested_at', 'reschedule_message', 'send_confirmation_email',
        'visitor_reaction', 'visitor_comment', 'feedback_submitted_at', 'feedback_requested_at',
        'price_perception', 'advisor_rating',
        // Resultado de un intento de contacto a un lead (LeadSeguimiento::RESULTADOS)
        'outcome',
        // Lo que se le mandó de esta visita: [{tipo, via, at, user}] (2026-12-04)
        'envios',
        'modalidad', 'meeting_url', 'duracion_min',   // llamadas y videollamadas agendadas (2026-12-20)
        'google_event_id', 'google_calendar',   // videollamada con Google Meet en el calendario del responsable (2026-12-22)
        // Cuestionario más útil (2026-12-05): qué mencionó, en cuánto lo vería bien, lo que comentó en la visita
        'feedback_tags', 'price_suggested', 'comentario_visita',
        // El comentario llega al dueño solo ya revisado (2026-12-05): pendiente | aprobado | oculto
        'comentario_dueno_estado', 'comentario_dueno',
        // Aviso al asesor para llamar si a 3 h no ha confirmado (2026-12-13)
        'aviso_sin_confirmar_at',
    ];

    /** 2026-12-03: al agendar una visita (por cualquier camino) se avisa al dueño si tiene Portal y lo quiere. */
    protected static function booted(): void
    {
        // Google Calendar de quien la atiende: llamadas, videollamadas (con Meet) y visitas (2026-12-22, GoogleMeet).
        // Aquí y no en cada pantalla: así cuenta cualquier camino (CRM, app, formulario, calendario).
        static::created(fn (self $i) => in_array($i->type, ['llamada', 'visit'], true) ? \App\Support\GoogleMeet::alCrear($i) : null);
        static::updated(fn (self $i) => in_array($i->type, ['llamada', 'visit'], true) ? \App\Support\GoogleMeet::alCambiar($i) : null);
        static::deleted(fn (self $i) => $i->google_event_id ? \App\Support\GoogleMeet::alBorrar($i) : null);
        static::created(function (self $i) {
            if ($i->type === 'visit' && $i->property_id && $i->scheduled_at) {
                \App\Support\AvisosDueno::visitaAgendada($i);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'scheduled_at'             => 'datetime',
            'completed_at'             => 'datetime',
            'envios'                   => 'array',
            'feedback_tags'            => 'array',
            'price_suggested'          => 'decimal:2',
            'confirmed_at'             => 'datetime',
            'reminder_sent_at'         => 'datetime',
            'reschedule_requested_at'  => 'datetime',
            'send_confirmation_email'  => 'boolean',
            'feedback_submitted_at'    => 'datetime',
            'feedback_requested_at'    => 'datetime',
            'visitor_reaction'         => 'string',
            'price_perception'         => 'string',
            'advisor_rating'           => 'integer',
        ];
    }

    public function isVisit(): bool
    {
        return $this->type === 'visit';
    }

    /** Nombre del cliente si ya existe, o del lead (form_submission) si aun no se convierte. */
    public function contactName(): ?string
    {
        return $this->client?->name ?? $this->formSubmission?->full_name;
    }

    public function contactEmail(): ?string
    {
        return $this->client?->email ?? $this->formSubmission?->email;
    }

    public function contactPhone(): ?string
    {
        return $this->client?->phone ?? $this->formSubmission?->phone;
    }

    /**
     * Mensaje de confirmación de visita listo para WhatsApp — mismo dato
     * que lleva el correo (CitaMail/RecordatorioCitaMail), pero como texto
     * plano para el link wa.me. No hay integración real de WhatsApp Business
     * conectada (App\Services\WhatsAppService es un stub sin proveedor
     * configurado) — este es el mismo patrón "abre wa.me con el mensaje
     * precargado, el broker le da enviar" que ya se usa en Leads.
     */
    /**
     * 2026-12-04 (decisión de Alejandro): el aviso al agendar NO pide confirmar; la confirmación es el recordatorio del
     * MISMO DÍA (a los clientes se les olvida). Este método lo usan los botones viejos del CRM: el día de la cita manda
     * el recordatorio con ligas de confirmar/cambiar; antes, el aviso de cita agendada con la liga al calendario.
     */
    public function whatsappConfirmationMessage(): string
    {
        return $this->scheduled_at && $this->scheduled_at->isToday() ? $this->whatsappReminderMessage() : $this->whatsappAvisoMessage();
    }

    private function saludo(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: '';

        return 'Hola' . ($nombre ? ' ' . mb_convert_case($nombre, MB_CASE_TITLE) : '');
    }

    private function dondeTexto(): string
    {
        $prop = $this->property;

        return $prop?->address ? $prop->address . ($prop->colony ? ', ' . $prop->colony : '') : 'el inmueble';
    }

    /** Al agendar: fecha, dirección, quién lo atiende y la liga para guardarla en su calendario. */
    public function whatsappAvisoMessage(): string
    {
        $fecha = $this->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a');
        $a = $this->asesor();
        $asesor = $a?->name ? ', soy ' . $a->name . ' de Home del Valle' : ', te escribo de Home del Valle';

        return $this->saludo() . $asesor . ". Tu visita quedó agendada para el {$fecha} en " . $this->dondeTexto() . '. '
            . 'Aquí tienes la dirección, el mapa y puedes confirmar tu asistencia: ' . $this->urlVisita() . ' ¡Nos vemos!';
    }

    /** Nueva fecha después de un cambio. */
    public function whatsappNuevaFechaMessage(): string
    {
        $fecha = $this->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a');

        return $this->saludo() . ", quedó el cambio: tu visita ahora es el {$fecha} en " . $this->dondeTexto() . '. '
            . 'Confírmala aquí (también tienes la dirección y el mapa): ' . $this->urlVisita();
    }

    /** El comentario tal como lo ve el dueño: solo si el asesor lo aprobó (editado o tal cual). */
    public function comentarioParaDueno(): ?string
    {
        if ($this->comentario_dueno_estado !== 'aprobado') {
            return null;
        }
        $t = trim((string) ($this->comentario_dueno ?: $this->visitor_comment));

        return $t !== '' ? $t : null;
    }

    /** Página "Tu visita": inmueble, dirección, mapa, fecha, asesor y botón para confirmar (abrirla no confirma). */
    public function urlVisita(): string
    {
        return url("/visit/{$this->visit_token}");
    }

    public function urlCalendario(): string
    {
        return url("/visit/{$this->visit_token}/calendario.ics");
    }

    public function whatsappConfirmationUrl(): ?string
    {
        $phone = $this->contactPhone();
        if (!$phone || !$this->visit_token) {
            return null;
        }
        return $this->waUrl($this->whatsappConfirmationMessage());
    }

    /** Pedir la opinión de la visita por WhatsApp (2026-12-03): mismo cuestionario que el correo. */
    public function whatsappFeedbackMessage(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: 'Hola';
        $lugar = $this->property?->colony ? 'el inmueble en ' . $this->property->colony : 'el inmueble';

        return "Hola {$nombre}, gracias por visitar {$lugar}. ¿Qué te pareció? Son 3 preguntas, menos de un minuto, y nos ayuda mucho: "
            . url("/visit/{$this->visit_token}/feedback-form");
    }

    public function whatsappFeedbackUrl(): ?string
    {
        return $this->visit_token ? $this->waUrl($this->whatsappFeedbackMessage()) : null;
    }

    /**
     * wa.me al teléfono de la persona con el texto. Un número de 10 dígitos lleva 52 (antes la confirmación lo mandaba
     * sin 52 y WhatsApp abría otro número — 2026-12-04).
     */
    public function waUrl(string $texto): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $this->contactPhone());
        if (strlen($digits) < 10) {
            return null;
        }
        $digits = strlen($digits) === 10 ? '52' . $digits : $digits;

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($texto);
    }

    /** Recordatorio del mismo día por WhatsApp. */
    public function whatsappReminderMessage(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: '';
        $prop = $this->property;
        $donde = $prop?->address ? $prop->address . ($prop->colony ? ', ' . $prop->colony : '') : 'el inmueble';
        $cuando = $this->scheduled_at->isToday() ? 'hoy' : $this->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM');

        // El recordatorio ES la confirmación. 2026-12-13: se confirma RESPONDIENDO (casi nadie da clic a una liga);
        // el asesor lo marca con «✓ Confirmó». La liga queda para ver el mapa o cambiar la hora.
        return 'Hola' . ($nombre ? " {$nombre}" : '') . ", ¿nos vemos {$cuando} a las " . $this->scheduled_at->format('g:i a')
            . " en {$donde}? Respóndeme *SÍ* para confirmar, o dime si te acomoda mejor otra hora. Ubicación y detalles: " . $this->urlVisita();
    }

    /** «el depa en Narvarte» / «la casa en Del Valle» / «el inmueble» (mensajes de seguimiento). */
    public function lugarCorto(): string
    {
        $p = $this->property;
        $que = match ($p?->property_type) {
            'Apartment' => 'el depa', 'House', 'CondoHouse' => 'la casa', 'Land' => 'el terreno', 'Office' => 'la oficina', 'Commercial' => 'el local',
            default => 'el inmueble',
        };

        return $p?->colony ? "{$que} en {$p->colony}" : $que;
    }

    /** No llegó a la visita: sin reclamo, abrir la puerta a otra fecha (2026-12-13). */
    public function whatsappNoLlegoMessage(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: '';
        $lugar = $this->lugarCorto();

        return 'Hola' . ($nombre ? " {$nombre}" : '') . ", te esperábamos para ver {$lugar}. ¿Todo bien? Si se te complicó, buscamos otro día y hora que te acomoden mejor.";
    }

    /** Lo está pensando: seguimiento sin presión, una sola pregunta (2026-12-13). */
    public function whatsappPensandoMessage(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: '';
        $lugar = $this->lugarCorto();

        return 'Hola' . ($nombre ? " {$nombre}" : '') . ", ¿cómo vas con la decisión sobre {$lugar}? Si te quedó alguna duda (precio, mantenimiento, papeles) o quieres verlo otra vez con alguien, dime y lo vemos.";
    }

    /** Aviso de que la visita se canceló. */
    public function whatsappCancelMessage(): string
    {
        $nombre = explode(' ', trim($this->contactName() ?? ''))[0] ?: '';
        $lugar = $this->property?->colony ? 'el inmueble en ' . $this->property->colony : 'el inmueble';

        return 'Hola' . ($nombre ? " {$nombre}" : '') . ", te escribo para avisarte que tuvimos que cancelar la visita a {$lugar} del "
            . $this->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a') . '. ¿Te parece si buscamos otro día?';
    }

    /** Envíos de esta visita: tipo = confirmacion|recordatorio|nueva_fecha|cancelacion|cuestionario|cambio_fecha|cancelada. */
    public const ENVIOS = [
        'aviso' => 'Aviso de cita agendada', 'confirmacion' => 'Aviso de cita', 'recordatorio' => 'Recordatorio para confirmar', 'nueva_fecha' => 'Nueva fecha',
        'cancelacion' => 'Aviso de cancelación', 'cuestionario' => 'Cuestionario', 'cambio_fecha' => 'Cambiaste la fecha', 'cancelada' => 'Cancelaste la visita',
        'confirmo' => 'Confirmó (respondió)', 'no_llego' => 'Mensaje para reagendar (no llegó)', 'seguimiento' => 'Seguimiento (lo está pensando)',
    ];

    public function registrarEnvio(string $tipo, string $via, ?User $user = null, array $extra = []): void
    {
        $e = $this->envios ?? [];
        $e[] = ['tipo' => $tipo, 'via' => $via, 'at' => now()->toIso8601String(), 'user' => $user?->name] + $extra;
        $this->forceFill(['envios' => $e])->save();
    }

    /** Último envío de ese tipo: ['via' => …, 'at' => Carbon, 'user' => …] o null. */
    public function ultimoEnvio(string $tipo): ?array
    {
        $e = collect($this->envios ?? [])->where('tipo', $tipo)->last();

        return $e ? ['via' => $e['via'], 'at' => \Carbon\Carbon::parse($e['at']), 'user' => $e['user'] ?? null] : null;
    }

    /** "Confirmación por WhatsApp · hoy 5:10 pm (Ana)" — para la app y el CRM. */
    public function enviosTexto(): array
    {
        return collect($this->envios ?? [])->map(function ($e) {
            $at = \Carbon\Carbon::parse($e['at'])->locale('es');
            $via = ['whatsapp' => ' por WhatsApp', 'email' => ' por correo'][$e['via']] ?? '';

            $cambio = $e['tipo'] === 'cambio_fecha' && ! empty($e['de']) && ! empty($e['a'])
                ? ': ' . \Carbon\Carbon::parse($e['de'])->locale('es')->isoFormat('ddd D MMM h:mm a') . ' → ' . \Carbon\Carbon::parse($e['a'])->locale('es')->isoFormat('ddd D MMM h:mm a') : '';

            return (self::ENVIOS[$e['tipo']] ?? $e['tipo']) . $cambio . $via . ' · ' . ($at->isToday() ? 'hoy ' . $at->format('g:i a') : $at->isoFormat('D MMM h:mm a'))
                . (! empty($e['user']) ? ' (' . explode(' ', $e['user'])[0] . ')' : '');
        })->all();
    }

    public function client() { return $this->belongsTo(Client::class); }
    public function formSubmission() { return $this->belongsTo(FormSubmission::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function valuation() { return $this->belongsTo(PropertyValuation::class, 'valuation_id'); }
    public function user() { return $this->belongsTo(User::class); }

    /**
     * Quién atiende a la persona (2026-12-04): el RESPONSABLE del lead o cliente; si no tiene, quien agendó.
     * Es el nombre que ve el cliente (página "Tu visita", mensajes, calendario) y a quien le llegan los avisos.
     * Así alguien del equipo puede preparar la visita o los mensajes y todo sale a nombre de quien lleva al cliente.
     */
    public function asesor(): ?User
    {
        $id = $this->formSubmission?->assigned_to ?: $this->client?->assigned_user_id;
        if ($id && ($u = User::where('id', $id)->where('is_active', true)->first())) {
            return $u;
        }

        return $this->user;
    }
}
