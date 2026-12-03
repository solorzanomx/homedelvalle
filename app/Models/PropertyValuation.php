<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\MarketPriceSnapshot;
use App\Models\MarketZoneSnapshot;

class PropertyValuation extends Model
{
    protected $fillable = [
        'property_id', 'created_by',
        'input_colonia_id', 'input_colonia_raw', 'input_address', 'input_type',
        'input_m2_total', 'input_m2_const', 'input_age_years',
        'input_condition', 'input_bedrooms', 'input_bathrooms', 'input_half_bathrooms', 'input_parking',
        'input_parking_type', 'input_building_condition',
        'input_floor', 'input_has_elevator', 'input_has_rooftop',
        'input_has_balcony', 'input_has_service_room', 'input_has_storage',
        'input_has_doorman', 'input_has_intercom', 'input_has_security_cameras', 'input_has_alarm',
        'input_has_gym', 'input_has_pool', 'input_has_lobby',
        'input_has_natural_gas', 'input_has_cistern',
        'input_street_type', 'input_views', 'input_legal_status', 'input_m2_exterior', 'input_water_supply',
        'input_maintenance_fee', 'input_renovation_year', 'input_base_price_override',
        'input_unit_position', 'input_orientation', 'input_seismic_status',
        'input_notes', 'seduvi_data',
        'base_price_m2', 'adjusted_price_m2',
        'total_value_low', 'total_value_mid', 'total_value_high', 'suggested_list_price',
        'price_override', 'price_override_notes', 'price_override_by', 'price_override_at', 'price_override_authorized',
        'market_trend', 'diagnosis', 'confidence', 'base_meta', 'archived_at',
        'snapshot_id', 'zone_snapshot_id', 'snapshot_source',
        'used_perplexity', 'perplexity_query', 'perplexity_response',
        'status', 'delivered_at', 'pdf_path',
        'actual_sale_price', 'accuracy_pct', 'sale_recorded_at',
        'ai_narrative', 'narrative_status', 'narrative_error',
    ];

    protected $casts = [
        // Tipos reales (2026-11-29): al recalcular desde el formulario los números llegaban como TEXTO y el motor
        // compara con === (p. ej. "1" === 1 es falso → 1 cajón caía en "3+ cajones: +10%").
        'input_m2_total' => 'float', 'input_m2_const' => 'float', 'input_age_years' => 'integer',
        'input_bedrooms' => 'integer', 'input_bathrooms' => 'integer', 'input_half_bathrooms' => 'integer',
        'input_parking' => 'integer', 'input_floor' => 'integer', 'input_renovation_year' => 'integer',
        'input_maintenance_fee' => 'float',
        'base_meta' => 'array', 'archived_at' => 'datetime',
        'seduvi_data'                  => 'array',
        'input_has_elevator'           => 'boolean',
        'input_has_rooftop'            => 'boolean',
        'input_has_balcony'            => 'boolean',
        'input_has_service_room'       => 'boolean',
        'input_has_storage'            => 'boolean',
        'input_has_doorman'            => 'boolean',
        'input_has_intercom'           => 'boolean',
        'input_has_security_cameras'   => 'boolean',
        'input_has_alarm'              => 'boolean',
        'input_has_gym'                => 'boolean',
        'input_has_pool'               => 'boolean',
        'input_has_lobby'              => 'boolean',
        'input_has_natural_gas'        => 'boolean',
        'input_has_cistern'            => 'boolean',
        'input_base_price_override'    => 'decimal:2',
        'used_perplexity'              => 'boolean',
        'base_price_m2'         => 'decimal:2',
        'adjusted_price_m2'     => 'decimal:2',
        'delivered_at'          => 'datetime',
        'sale_recorded_at'      => 'datetime',
        'ai_narrative'          => 'array',
        'price_override'            => 'decimal:2',
        'price_override_at'         => 'datetime',
        'price_override_authorized' => 'boolean',
    ];

    // ── Relationships ──────────────────────────────────────────────────────

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function colonia(): BelongsTo
    {
        return $this->belongsTo(MarketColonia::class, 'input_colonia_id');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(MarketPriceSnapshot::class, 'snapshot_id');
    }

    public function zoneSnapshot(): BelongsTo
    {
        return $this->belongsTo(MarketZoneSnapshot::class, 'zone_snapshot_id');
    }

    public function priceOverrideUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_override_by');
    }

    /** Devuelve el snapshot activo (zona o colonia) */
    public function activeSnapshot(): MarketPriceSnapshot|MarketZoneSnapshot|null
    {
        return $this->snapshot_source === 'zone'
            ? $this->zoneSnapshot
            : $this->snapshot;
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ValuationAdjustment::class, 'valuation_id')->orderBy('sort_order');
    }

    public function comparables(): HasMany
    {
        return $this->hasMany(ValuationComparable::class, 'valuation_id');
    }

    // ── Accessors ─────────────────────────────────────────────────────────

    public function getTypeLabelAttribute(): string
    {
        return match($this->input_type) {
            'apartment' => 'Departamento',
            'house'     => 'Casa',
            'condo_house' => 'Casa en condominio',
            'land'      => 'Terreno',
            'office'    => 'Oficina',
            default     => $this->input_type,
        };
    }

    public function getConditionLabelAttribute(): string
    {
        return match($this->input_condition) {
            'excellent' => 'Excelente / Remodelado',
            'good'      => 'Bueno',
            'fair'      => 'Regular',
            'poor'      => 'Necesita remodelación',
            default     => $this->input_condition,
        };
    }

    public function getBathroomsDisplayAttribute(): string
    {
        $full = (int) ($this->input_bathrooms ?? 1);
        $half = (int) ($this->input_half_bathrooms ?? 0);
        if ($half > 0) {
            return "{$full} completo(s) + {$half} medio(s)";
        }
        return (string) $full;
    }

    public function getParkingTypeLabelAttribute(): string
    {
        return match($this->input_parking_type ?? 'regular') {
            'tandem' => 'En fila (tándem)',
            'lift'   => 'Eleva autos (elevador mecánico)',
            default  => 'Independiente (cajones regulares)',
        };
    }

    public function getBuildingConditionLabelAttribute(): ?string
    {
        return match($this->input_building_condition) {
            'excellent' => 'Excelente',
            'good'      => 'Bueno',
            'fair'      => 'Regular',
            'poor'      => 'Necesita remodelación',
            default     => null,
        };
    }

    public function getFinalPriceAttribute(): ?int
    {
        if ($this->price_override && $this->price_override_authorized) {
            return (int) $this->price_override;
        }
        return $this->suggested_list_price;
    }

    public function getDiagnosisLabelAttribute(): string
    {
        return match($this->diagnosis) {
            'on_market'        => 'En línea con el mercado',
            'above_market'     => 'Arriba del mercado',
            'opportunity'      => 'Por debajo de comparables',
            'insufficient_data'=> 'Datos insuficientes',
            default            => '—',
        };
    }

    public function getDiagnosisColorAttribute(): string
    {
        return match($this->diagnosis) {
            'on_market'    => 'green',
            'above_market' => 'red',
            'opportunity'  => 'blue',
            default        => 'yellow',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'draft'     => 'Borrador',
            'final'     => 'Finalizada',
            'delivered' => 'Entregada',
            default     => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'final'     => 'blue',
            'delivered' => 'green',
            default     => 'yellow',
        };
    }

    /** M² de construcción, o m² total si no está disponible */
    public function getEffectiveM2Attribute(): float
    {
        return (float) ($this->input_m2_const ?? $this->input_m2_total);
    }

    public function getAgeCategoryAttribute(): string
    {
        // Misma clasificación que el Observatorio: 0–5 nuevo, 6–20 seminuevo, más de 20 antiguo (2026-12-02).
        // Antes 0–10 / 11–30 / 31+: un depto de 8 años se comparaba contra obra nueva.
        return \App\Services\Market\PrecioMercado::categoria((int) $this->input_age_years) ?? 'mid';
    }

    public function getStreetTypeLabelAttribute(): string
    {
        return match($this->input_street_type) {
            'quiet'       => 'Calle tranquila / interior',
            'residential' => 'Calle residencial',
            'principal'   => 'Avenida principal',
            'commercial'  => 'Zona comercial / concurrida',
            'dead_end'    => 'Callejón / cerrada',
            default       => '—',
        };
    }

    public function getViewsLabelAttribute(): string
    {
        return match($this->input_views) {
            'city'    => 'Vista a la ciudad / panorámica',
            'park'    => 'Vista a parque o área verde',
            'garden'  => 'Vista a jardín / patio',
            'street'  => 'Vista a calle',
            'interior'=> 'Vista a patio interior',
            default   => '—',
        };
    }

    public function getLegalStatusLabelAttribute(): string
    {
        return match($this->input_legal_status) {
            'clear'        => 'Libre de gravámenes',
            'mortgage'     => 'Con hipoteca / gravamen',
            'pending_deed' => 'Escrituración pendiente',
            'unknown'      => 'Estado legal desconocido',
            default        => '—',
        };
    }
}
