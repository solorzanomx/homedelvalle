<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una versión de la estrategia de anuncio de una propiedad (docs/funcionalidades/estrategia-anuncio.md). */
class PropertyListingStrategy extends Model
{
    protected $fillable = [
        'property_id', 'version', 'status', 'diagnosis', 'result', 'error', 'model',
        'generated_by', 'generated_at', 'applied_at', 'applied_by', 'applied_previous', 'broker_notes',
    ];

    protected $casts = [
        'diagnosis'        => 'array',
        'result'           => 'array',
        'applied_previous' => 'array',
        'generated_at'     => 'datetime',
        'applied_at'       => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
