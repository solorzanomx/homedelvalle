<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Clic a WhatsApp o «Llamar» desde la ficha de un inmueble del sitio (docs/funcionalidades/contacto-desde-ficha-inmueble.md). */
class ContactoClic extends Model
{
    protected $fillable = ['code', 'canal', 'property_id', 'ubicacion', 'referrer', 'utm_source', 'utm_campaign', 'form_submission_id'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** Resumen por canal de un inmueble en los últimos N días. @return array{whatsapp:int, telefono:int} */
    public static function resumen(int $propertyId, int $dias = 30): array
    {
        $n = static::where('property_id', $propertyId)->where('created_at', '>=', now()->subDays($dias))
            ->selectRaw('canal, COUNT(*) as n')->groupBy('canal')->pluck('n', 'canal');

        return ['whatsapp' => (int) ($n['whatsapp'] ?? 0), 'telefono' => (int) ($n['telefono'] ?? 0)];
    }
}
