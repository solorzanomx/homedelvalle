<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un interesado descartó un inmueble, con su motivo (2026-12-16, App\Support\RechazosInmueble). */
class InmuebleRechazo extends Model
{
    public const MOTIVOS = [
        'precio' => 'Le pareció caro',
        'zona' => 'No le gustó la zona',
        'tamano' => 'Le quedó chico o grande',
        'estado' => 'Por el estado o los acabados',
        'distribucion' => 'Por la distribución',
        'otro' => 'Otro motivo',
    ];

    protected $fillable = ['property_id', 'form_submission_id', 'client_id', 'inmueble_texto', 'precio', 'colonia', 'motivo', 'nota', 'user_id'];

    protected $casts = ['precio' => 'float'];

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }

    public function formSubmission(): BelongsTo { return $this->belongsTo(FormSubmission::class); }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }

    public function etiqueta(): string
    {
        return self::MOTIVOS[$this->motivo] ?? $this->motivo;
    }
}
