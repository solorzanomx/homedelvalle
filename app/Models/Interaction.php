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
    ];

    /** 2026-12-03: al agendar una visita (por cualquier camino) se avisa al dueño si tiene Portal y lo quiere. */
    protected static function booted(): void
    {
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
    public function whatsappConfirmationMessage(): string
    {
        $nombre    = explode(' ', trim($this->contactName() ?? ''))[0] ?: 'Hola';
        $prop      = $this->property;
        $direccion = $prop?->address
            ? $prop->address . ($prop->colony ? ', ' . $prop->colony : '')
            : 'la propiedad';
        $fecha = $this->scheduled_at
            ? $this->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm A')
            : 'la fecha que acordamos';
        $asesor     = $this->user?->name ? " Te acompaña {$this->user->name}." : '';
        $confirmUrl = url("/visit/{$this->visit_token}/confirm");

        return "Hola {$nombre}, soy de Home del Valle. Tu visita quedó agendada para el {$fecha} en {$direccion}.{$asesor} "
            . "Confirma tu asistencia aquí: {$confirmUrl}";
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

        return 'Hola' . ($nombre ? " {$nombre}" : '') . ", te recuerdo nuestra visita {$cuando} a las " . $this->scheduled_at->format('g:i a')
            . " en {$donde}. ¿Sigue en pie? Cualquier cambio, aquí estoy.";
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
        'confirmacion' => 'Confirmación', 'recordatorio' => 'Recordatorio', 'nueva_fecha' => 'Nueva fecha',
        'cancelacion' => 'Aviso de cancelación', 'cuestionario' => 'Cuestionario', 'cambio_fecha' => 'Cambiaste la fecha', 'cancelada' => 'Cancelaste la visita',
    ];

    public function registrarEnvio(string $tipo, string $via, ?User $user = null): void
    {
        $e = $this->envios ?? [];
        $e[] = ['tipo' => $tipo, 'via' => $via, 'at' => now()->toIso8601String(), 'user' => $user?->name];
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

            return (self::ENVIOS[$e['tipo']] ?? $e['tipo']) . $via . ' · ' . ($at->isToday() ? 'hoy ' . $at->format('g:i a') : $at->isoFormat('D MMM h:mm a'))
                . (! empty($e['user']) ? ' (' . explode(' ', $e['user'])[0] . ')' : '');
        })->all();
    }

    public function client() { return $this->belongsTo(Client::class); }
    public function formSubmission() { return $this->belongsTo(FormSubmission::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function valuation() { return $this->belongsTo(PropertyValuation::class, 'valuation_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
