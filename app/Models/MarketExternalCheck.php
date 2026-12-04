<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Verificación externa mensual de una casilla del Observatorio (App\Services\Market\VerificadorExterno). */
class MarketExternalCheck extends Model
{
    /** Diferencia a partir de la cual el cierre marca la casilla para revisión. */
    public const ALERTA = 0.08;

    protected $fillable = ['market_zone_id', 'operation_type', 'property_type', 'period', 'fuente', 'n', 'nuevos', 'mediana', 'p25', 'p75', 'nuestra_mediana', 'nuestra_n', 'diferencia'];

    protected $casts = ['period' => 'date', 'diferencia' => 'float', 'mediana' => 'float', 'nuestra_mediana' => 'float'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(MarketZone::class, 'market_zone_id');
    }

    public function alerta(): bool
    {
        return $this->diferencia !== null && abs($this->diferencia) > self::ALERTA;
    }
}
