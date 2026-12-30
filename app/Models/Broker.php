<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Broker extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'license_number',
        'commission_rate', 'company_name', 'bio', 'status', 'photo',
        'broker_company_id', 'type', 'specialty', 'referral_source', 'birth_date',
        'interest_zones', 'website', 'operations_per_year',
        'verification_token', 'verification_sent_at', 'verification_completed_at',
        'email_opened_at',
        // Cuestionario (2026-12-22, docs/funcionalidades/brokers-externos.md)
        'operaciones', 'tipos_inmueble', 'precio_min', 'precio_max', 'tipos_cliente', 'otras_zonas', 'ampi', 'ampi_seccion',
        'ampi_numero', 'conocer', 'registro_estado', 'comparte_comision', 'constancia_path', 'privacidad_aceptada_at',
        'credenciales_revisadas_at', 'credenciales_revisadas_por', 'cuestionario_ciclo_at', 'cuestionario_recordatorios', 'cuestionario_tarea_at',
    ];

    public const OPERATIONS_PER_YEAR_LABELS = [
        '1-5'  => '1 a 5 al año',
        '6-15' => '6 a 15 al año',
        '15+'  => 'Más de 15 al año',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'birth_date' => 'date',
        'interest_zones' => 'array',
        'verification_sent_at' => 'datetime',
        'verification_completed_at' => 'datetime',
        'email_opened_at' => 'datetime',
        'operaciones' => 'array',
        'tipos_inmueble' => 'array',
        'tipos_cliente' => 'array',
        'ampi' => 'boolean',
        'conocer' => 'boolean',
        'comparte_comision' => 'boolean',
        'privacidad_aceptada_at' => 'datetime',
        'credenciales_revisadas_at' => 'datetime',
        'cuestionario_ciclo_at' => 'datetime',
        'cuestionario_tarea_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(BrokerCompany::class, 'broker_company_id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function messages(): MorphMany
    {
        return $this->morphMany(Message::class, 'trackable');
    }
}
