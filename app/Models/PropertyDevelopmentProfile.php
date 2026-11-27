<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyDevelopmentProfile extends Model
{
    protected $fillable = [
        'property_id',
        'frente', 'fondo', 'forma_terreno',
        'uso_suelo', 'zonificacion_key', 'cos', 'cus', 'niveles_permitidos',
        'restricciones', 'colindancias', 'servicios', 'libre_gravamen', 'situacion_legal',
        'notes',
        'seduvi_calle', 'seduvi_numero', 'seduvi_data', 'seduvi_document_id', 'ocultar_numero',
        'entre_calles', 'superficie_escritura', 'esquemas', 'entorno', 'precio_venta_m2',
    ];

    protected $casts = [
        'frente' => 'decimal:2',
        'fondo' => 'decimal:2',
        'cos' => 'decimal:2',
        'cus' => 'decimal:2',
        'niveles_permitidos' => 'integer',
        'libre_gravamen' => 'boolean',
        'seduvi_data' => 'array',
        'ocultar_numero' => 'boolean',
        'esquemas' => 'array',
        'superficie_escritura' => 'decimal:2',
        'precio_venta_m2' => 'decimal:2',
    ];

    /** Esquemas de operación que acepta el propietario (se muestran en la ficha a constructoras). */
    public const ESQUEMAS = [
        'contado'    => 'Venta de contado',
        'permuta'    => 'Permuta (pago parcial en departamentos)',
        'asociacion' => 'Asociación / aportación a fideicomiso',
    ];

    public function seduviDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'seduvi_document_id');
    }

    public const FORMAS = [
        'rectangular'  => 'Rectangular',
        'irregular'    => 'Irregular',
        'trapezoidal'  => 'Trapezoidal',
        'en_escuadra'  => 'En escuadra',
        'otro'         => 'Otro',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function getZonificacionLabelAttribute(): ?string
    {
        return \App\Services\ConstructorValuationService::ZONIFICACIONES[$this->zonificacion_key]['label'] ?? null;
    }

    public function getFormaLabelAttribute(): string
    {
        return self::FORMAS[$this->forma_terreno] ?? ($this->forma_terreno ?: '—');
    }
}
