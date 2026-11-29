<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una persona dentro de un envío a interesados: su liga personal (token), correo, WhatsApp y clic. */
class PropertySendRecipient extends Model
{
    protected $fillable = [
        'property_send_id', 'property_id', 'form_submission_id', 'client_id', 'name', 'email', 'phone',
        'token', 'match', 'email_status', 'message_id', 'whatsapp_at', 'clicked_at', 'clicked_via', 'unsubscribed_at',
    ];

    protected $casts = [
        'match' => 'array',
        'whatsapp_at' => 'datetime',
        'clicked_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public const ESTADOS_CORREO = [
        'enviado' => 'Correo enviado',
        'detenido' => 'Detenido (modo prueba)',
        'fallido' => 'No se pudo enviar',
        'sin_correo' => 'Sin correo',
        'sin_permiso' => 'Sin permiso de correo',
        'no_elegido' => 'Solo WhatsApp',
    ];

    public function send(): BelongsTo { return $this->belongsTo(PropertySend::class, 'property_send_id'); }
    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function lead(): BelongsTo { return $this->belongsTo(FormSubmission::class, 'form_submission_id'); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function message(): BelongsTo { return $this->belongsTo(Message::class); }

    public function primerNombre(): string
    {
        $n = trim((string) $this->name);

        return $n === '' ? '' : mb_convert_case(mb_strtolower(explode(' ', $n)[0]), MB_CASE_TITLE);
    }
}
