<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketComparable extends Model
{
    protected $fillable = [
        'market_colonia_id', 'property_type', 'subtipo', 'titulo',
        'address_hint', 'm2_total', 'm2_construction',
        'bedrooms', 'bathrooms', 'parking', 'age_years', 'floor',
        'list_price', 'sale_price', 'price_m2',
        'transaction_date', 'source', 'source_url', 'is_verified',
        // Observatorio v2 (2026-11-29): cada anuncio de la búsqueda mensual
        'market_zone_id', 'operation_type', 'age_category', 'colonia_raw', 'period',
        // Observatorio v3 (2026-12-02): anuncio de portal con su número, visto/precio en el tiempo, ficha leída
        'portal', 'portal_id', 'first_seen_at', 'last_seen_at', 'price_history', 'maintenance_fee', 'ficha_at',
    ];

    protected $casts = [
        'first_seen_at'    => 'datetime',
        'last_seen_at'     => 'datetime',
        'ficha_at'         => 'datetime',
        'price_history'    => 'array',
        'list_price'       => 'decimal:2',
        'sale_price'       => 'decimal:2',
        'price_m2'         => 'decimal:2',
        'transaction_date' => 'date',
        'period'           => 'date',
        'is_verified'      => 'boolean',
    ];

    public function colonia(): BelongsTo
    {
        return $this->belongsTo(MarketColonia::class, 'market_colonia_id');
    }
}
