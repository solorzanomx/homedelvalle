<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeveloperContact extends Model
{
    protected $fillable = [
        'developer_company_id', 'name', 'role', 'email', 'phone',
        'interest_zones', 'budget_min', 'budget_max', 'notes', 'status',
        // Qué compra, por escrito (2026-12-23)
        'terreno_min_m2', 'terreno_max_m2', 'zonificacion', 'niveles_min', 'viviendas_min', 'frente_min_m',
        'forma_pago', 'requisitos', 'criterios_confirmados_at',
    ];

    protected $casts = [
        'interest_zones' => 'array',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'zonificacion' => 'array',
        'frente_min_m' => 'decimal:2',
        'criterios_confirmados_at' => 'date',
    ];

    /** Lo que compra en una línea: «280–600 m² · H/5/20, H/6/Z · 4+ niveles · frente 10+ m · $15–30 M · contado». */
    public function criterios(): string
    {
        $m = fn ($v) => '$' . rtrim(rtrim(number_format($v / 1_000_000, 1), '0'), '.') . ' M';
        $p = [];
        if ($this->terreno_min_m2 || $this->terreno_max_m2) {
            $p[] = $this->terreno_min_m2 && $this->terreno_max_m2 ? "{$this->terreno_min_m2}–{$this->terreno_max_m2} m²"
                : ($this->terreno_min_m2 ? "{$this->terreno_min_m2}+ m²" : "hasta {$this->terreno_max_m2} m²");
        }
        if ($this->zonificacion) {
            $p[] = implode(', ', $this->zonificacion);
        }
        if ($this->niveles_min) {
            $p[] = "{$this->niveles_min}+ niveles";
        }
        if ($this->viviendas_min) {
            $p[] = "{$this->viviendas_min}+ viviendas";
        }
        if ((float) $this->frente_min_m > 0) {
            $p[] = 'frente ' . rtrim(rtrim((string) $this->frente_min_m, '0'), '.') . '+ m';
        }
        if ($this->budget_min || $this->budget_max) {
            $p[] = $this->budget_min && $this->budget_max ? str_replace(' M', '', $m($this->budget_min)) . '–' . ltrim($m($this->budget_max), '$')
                : ($this->budget_min ? 'desde ' . $m($this->budget_min) : 'hasta ' . $m($this->budget_max));
        }
        if ($this->forma_pago) {
            $p[] = $this->forma_pago;
        }

        return implode(' · ', $p);
    }

    /** ¿Ya nos dio sus criterios por escrito? (lo mínimo: terreno y zonificación o niveles). */
    public function tieneCriterios(): bool
    {
        return (bool) $this->criterios_confirmados_at && ($this->terreno_min_m2 || $this->zonificacion || $this->niveles_min);
    }

    public function developerCompany(): BelongsTo
    {
        return $this->belongsTo(DeveloperCompany::class);
    }

    public function isIndependent(): bool
    {
        return is_null($this->developer_company_id);
    }
}
