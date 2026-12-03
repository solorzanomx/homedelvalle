<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyPhoto extends Model
{
    /** Máximo de fotos por propiedad (2026-12-03: antes 20; los portales aceptan 30 o más). */
    public const MAX = 40;

    /** Espacios que reconoce la IA (App\Support\FotoInmueble). */
    public const ESPACIOS = [
        'fachada' => 'Fachada', 'sala' => 'Sala', 'comedor' => 'Comedor', 'cocina' => 'Cocina', 'recamara' => 'Recámara',
        'bano' => 'Baño', 'estudio' => 'Estudio', 'terraza' => 'Terraza / balcón', 'roof' => 'Roof garden', 'jardin' => 'Jardín / patio',
        'vista' => 'Vista', 'amenidad' => 'Amenidad', 'estacionamiento' => 'Estacionamiento', 'lavado' => 'Cuarto de lavado / servicio',
        'pasillo' => 'Pasillo / escalera', 'plano' => 'Plano', 'otro' => 'Otro',
    ];

    protected $fillable = ['property_id', 'path', 'description', 'is_primary', 'sort_order', 'espacio', 'calidad', 'hash', 'analizada_at'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'calidad' => 'array',
            'analizada_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** URL pública con versión (al girar una foto cambia y el navegador no muestra la vieja). */
    public function url(): string
    {
        return asset('storage/' . $this->path) . '?v=' . ($this->updated_at?->timestamp ?? 0);
    }
}
