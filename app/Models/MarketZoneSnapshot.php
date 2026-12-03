<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketZoneSnapshot extends Model
{
    protected $fillable = [
        'market_zone_id', 'operation_type', 'property_type', 'age_category', 'period',
        'price_m2_low', 'price_m2_avg', 'price_m2_high',
        'sample_size', 'listings_found', 'confidence',
        'source', 'source_raw', 'notes',
        'is_validated', 'validated_by', 'validated_at',
    ];

    protected $casts = [
        'period'        => 'date',
        'price_m2_low'  => 'decimal:2',
        'price_m2_avg'  => 'decimal:2',
        'price_m2_high' => 'decimal:2',
        'is_validated'  => 'boolean',
        'validated_at'  => 'datetime',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(MarketZone::class, 'market_zone_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForSale($q)      { $q->where('operation_type', 'sale'); }
    public function scopeForRent($q)      { $q->where('operation_type', 'rent'); }
    public function scopeValidated($q)    { $q->where('is_validated', true); }

    // ─── Validation helpers ───────────────────────────────────────────────────

    /**
     * ¿Tiene algún snapshot validado por agente en los últimos 3 meses?
     */
    public static function isZoneValidated(int $zoneId): bool
    {
        return static::where('market_zone_id', $zoneId)
            ->where('is_validated', true)
            ->where('period', '>=', now()->subMonths(3)->startOfMonth())
            ->exists();
    }

    /**
     * Nombre del agente que validó (el más reciente).
     */
    public static function validatedBy(int $zoneId): ?string
    {
        return static::where('market_zone_id', $zoneId)
            ->where('is_validated', true)
            ->orderByDesc('validated_at')
            ->value('validated_by');
    }

    /**
     * Marca todos los snapshots recientes de una zona como validados.
     */
    public static function validateZone(int $zoneId, string $agentName): int
    {
        return static::where('market_zone_id', $zoneId)
            ->where('period', '>=', now()->subMonths(3)->startOfMonth())
            ->update([
                'is_validated' => true,
                'validated_by' => $agentName,
                'validated_at' => now(),
            ]);
    }

    /**
     * Revoca la validación de una zona.
     */
    public static function revokeValidation(int $zoneId): int
    {
        return static::where('market_zone_id', $zoneId)
            ->update(['is_validated' => false, 'validated_by' => null, 'validated_at' => null]);
    }

    /** Mínimo de anuncios para PUBLICAR un precio en el sitio (el Observatorio calcula desde 3). */
    public const MIN_PUBLICAR = 5;

    /** p75/p25 máximo para publicar: más disperso que esto = muestra poco confiable (Portales dic-2026: 17k–38k). */
    public const MAX_DISPERSION = 1.8;

    /**
     * Lo que se puede mostrar en el sitio público (2026-12-02, docs/funcionalidades/observatorio-y-valuacion.md):
     * los datos de anuncios reales ('portales') solo con 5+ anuncios y un rango no disparatado; si no, se usa el
     * dato anterior. Los datos viejos (de la IA) se quedan como estaban.
     */
    public function scopePublicable($q)
    {
        $q->where(fn ($w) => $w->where('source', '!=', 'portales')->orWhereNull('source')
            ->orWhere(fn ($p) => $p->where('sample_size', '>=', self::MIN_PUBLICAR)
                ->whereRaw('price_m2_high <= price_m2_low * ?', [self::MAX_DISPERSION])));
    }

    public function esPublicable(): bool
    {
        return $this->source !== 'portales'
            || ((int) $this->sample_size >= self::MIN_PUBLICAR && (float) $this->price_m2_high <= (float) $this->price_m2_low * self::MAX_DISPERSION);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public static function latestForZone(
        int    $zoneId,
        string $operationType,
        string $propertyType,
        string $ageCategory = 'mid'
    ): ?self {
        return static::where('market_zone_id', $zoneId)
            ->where('operation_type',  $operationType)
            ->where('property_type',   $propertyType)
            ->where('age_category',    $ageCategory)
            ->publicable()
            ->orderByDesc('period')
            ->first();
    }

    /**
     * Rolling average de los últimos N meses por zona.
     * Devuelve un snapshot "virtual" (no persistido) con los valores promediados.
     * Resultado: ['sale' => ['apartment' => ['new' => snap, 'mid' => snap, ...], ...], 'rent' => ...]
     */
    public static function summaryForZone(int $zoneId, int $rollingMonths = 3): array
    {
        $cutoff = now()->subMonths($rollingMonths)->startOfMonth();

        $snaps = static::where('market_zone_id', $zoneId)
            ->where('period', '>=', $cutoff)
            ->publicable()
            ->orderByDesc('period')
            ->get();

        // Agrupar por operación / tipo / antigüedad
        $groups = [];
        foreach ($snaps as $snap) {
            $key = "{$snap->operation_type}.{$snap->property_type}.{$snap->age_category}";
            $groups[$key]['snaps'][]     = $snap;
            $groups[$key]['op']          = $snap->operation_type;
            $groups[$key]['prop']        = $snap->property_type;
            $groups[$key]['age']         = $snap->age_category;
        }

        $confWeight = ['high' => 3, 'medium' => 2, 'low' => 1];
        $result     = [];

        foreach ($groups as $group) {
            $col = collect($group['snaps']);

            // Promediar precio
            $avgLow  = $col->avg(fn($s) => (float) $s->price_m2_low);
            $avgMid  = $col->avg(fn($s) => (float) $s->price_m2_avg);
            $avgHigh = $col->avg(fn($s) => (float) $s->price_m2_high);

            // Mejor confianza del período
            $bestConf = $col->sortByDesc(fn($s) => $confWeight[$s->confidence] ?? 0)
                            ->first()->confidence;

            // Sumar listings de todos los meses
            $totalSamples = $col->sum('sample_size');

            // Período más reciente para mostrar
            $latestPeriod = $col->sortByDesc('period')->first()->period;

            // Snapshot virtual (no se persiste)
            $virtual                  = new static();
            $virtual->price_m2_low    = round($avgLow);
            $virtual->price_m2_avg    = round($avgMid);
            $virtual->price_m2_high   = round($avgHigh);
            $virtual->sample_size     = $totalSamples;
            $virtual->confidence      = $bestConf;
            $virtual->period          = $latestPeriod;

            $result[$group['op']][$group['prop']][$group['age']] = $virtual;
        }

        return $result;
    }

    /**
     * Datos históricos para la gráfica de evolución de precios.
     * Devuelve array ordenado por período (el más viejo primero).
     */
    public static function chartDataForZone(
        int    $zoneId,
        string $operationType,
        string $propertyType,
        string $ageCategory = 'mid',
        int    $months      = 12
    ): array {
        $cutoff = now()->subMonths($months)->startOfMonth();

        return static::where('market_zone_id', $zoneId)
            ->where('operation_type', $operationType)
            ->where('property_type',  $propertyType)
            ->where('age_category',   $ageCategory)
            ->where('period', '>=', $cutoff)
            ->publicable()
            ->orderBy('period')
            ->get()
            ->map(fn($s) => [
                'period'     => $s->period->format('Y-m'),
                'label'      => ucfirst($s->period->translatedFormat('M Y')),
                'avg'        => (int) $s->price_m2_avg,
                'low'        => (int) $s->price_m2_low,
                'high'       => (int) $s->price_m2_high,
                'samples'    => (int) $s->sample_size,
                'confidence' => $s->confidence,
            ])
            ->values()
            ->toArray();
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getConfidenceLabelAttribute(): string
    {
        return match($this->confidence) {
            'high'   => 'Alta',
            'medium' => 'Media',
            default  => 'Baja',
        };
    }

    public function getConfidenceColorAttribute(): string
    {
        return match($this->confidence) {
            'high'   => '#16a34a',
            'medium' => '#d97706',
            default  => '#94a3b8',
        };
    }
}
