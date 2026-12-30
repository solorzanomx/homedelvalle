<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalProcess extends Model
{
    protected $fillable = ['operation_id', 'property_id', 'owner_client_id', 'tenant_client_id', 'broker_id', 'user_id', 'stage', 'monthly_rent', 'currency', 'deposit_amount', 'deposit_months', 'commission_amount', 'commission_percentage', 'broker_commission_amount', 'guarantee_type', 'aval_nombre', 'lease_start_date', 'lease_end_date', 'lease_duration_months', 'payment_frequency', 'payment_day', 'annual_increase_type', 'annual_increase_percentage', 'notes', 'status', 'completed_at', 'cancelled_at', 'proposed_tenant_at', 'tenant_approved_at', 'poliza_aseguradora', 'poliza_number', 'poliza_expiry', 'apartado_amount', 'apartado_paid_at', 'apartado_deadline', 'apartado_payment_method', 'apartado_notes', 'investigacion_amount', 'investigacion_paid_at', 'investigacion_payment_method', 'investigacion_notes', 'tenant_has_aval', 'guarantee_declared_at', 'poliza_plan_id', 'poliza_plan_selected_at', 'poliza_tenant_share', 'poliza_decided_by', 'poliza_quote_amount', 'poliza_emission_fee', 'poliza_tariff_sheet_id', 'poliza_payment_mode', 'poliza_tenant_paid_at', 'poliza_owner_paid_at', 'obligado_client_id', 'obligado_required', 'obligado_invited_at', 'co_tenant_client_id', 'management_contracted', 'management_contracted_at', 'mantenimiento_a_cargo', 'fecha_entrega', 'entregado_at'];

    const APARTADO_PAYMENT_METHODS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'cheque' => 'Cheque',
    ];

    // Mismas formas de pago que el apartado — cuota de investigación
    const INVESTIGACION_PAYMENT_METHODS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'cheque' => 'Cheque',
    ];

    const PAYMENT_FREQUENCIES = [
        'mensual'     => 'Mensual',
        'trimestral'  => 'Trimestral',
        'semestral'   => 'Semestral',
        'anual'       => 'Anual por adelantado',
    ];

    const ANNUAL_INCREASE_TYPES = [
        'none'  => 'Sin incremento',
        'inpc'  => 'INPC (inflación)',
        'fixed' => 'Porcentaje fijo',
    ];
    const STAGES = [
        'captacion' => 'Captación',
        'verificacion' => 'Verificación de documentos',
        'publicacion' => 'Publicación',
        'busqueda' => 'Búsqueda de inquilino',
        'investigacion' => 'Investigación / póliza',
        'contrato' => 'Contrato',
        'entrega' => 'Entrega',
        'activo' => 'Activo',
        'renovacion' => 'Renovación / cierre',
        'cerrado' => 'Cerrado',
    ];

    const STAGE_COLORS = [
        'captacion' => '#8b5cf6',
        'verificacion' => '#f59e0b',
        'publicacion' => '#3b82f6',
        'busqueda' => '#06b6d4',
        'investigacion' => '#ec4899',
        'contrato' => '#f97316',
        'entrega' => '#10b981',
        'activo' => '#22c55e',
        'renovacion' => '#eab308',
        'cerrado' => '#94a3b8',
    ];

    const GUARANTEE_TYPES = [
        'deposito'       => 'Depósito',            // default de la columna: NO es una decisión (TenantRoadmap lo trata como "sin definir")
        'deposito_garantia' => 'Depósito en garantía', // decisión explícita: sin póliza ni aval (2026-11-29)
        'obligado_pagares' => 'Obligado solidario + pagarés', // sin póliza ni aval: firma un obligado solidario y el inquilino firma pagarés (2026-11-29)
        'aval'           => 'Aval',
        'pagares'        => 'Pagarés',
        'aval_pagares'   => 'Aval + Pagarés',
        'poliza_juridica'=> 'Póliza Jurídica',
        'fianza'         => 'Fianza',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'commission_percentage' => 'decimal:2',
            'broker_commission_amount' => 'decimal:2',
            'annual_increase_percentage' => 'decimal:2',
            'payment_day' => 'integer',
            'lease_start_date' => 'date',
            'fecha_entrega' => 'date',
            'entregado_at' => 'datetime',
            'lease_end_date' => 'date',
            'tenant_has_aval' => 'boolean',
            'guarantee_declared_at' => 'datetime',
            'poliza_plan_selected_at' => 'datetime',
            'poliza_tenant_share' => 'integer',
            'poliza_quote_amount' => 'decimal:2',
            'poliza_emission_fee' => 'decimal:2',
            'poliza_tenant_paid_at' => 'datetime',
            'poliza_owner_paid_at' => 'datetime',
            'obligado_required' => 'boolean',
            'obligado_invited_at' => 'datetime',
            'management_contracted' => 'boolean',
            'management_contracted_at' => 'datetime',
            'completed_at'       => 'datetime',
            'cancelled_at'       => 'datetime',
            'proposed_tenant_at' => 'datetime',
            'tenant_approved_at' => 'datetime',
            'poliza_expiry'      => 'date',
            'apartado_amount'    => 'decimal:2',
            'apartado_paid_at'   => 'date',
            'apartado_deadline'  => 'date',
            'investigacion_amount'  => 'decimal:2',
            'investigacion_paid_at' => 'date',
        ];
    }

    // Relationships
    public function operation() { return $this->belongsTo(Operation::class); }
    public function providerCharges() { return $this->hasMany(ProviderCharge::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function ownerClient() { return $this->belongsTo(Client::class, 'owner_client_id'); }
    public function inventories() { return $this->hasMany(RentalInventory::class); }
    public function cobros() { return $this->hasMany(RentalCobro::class)->orderBy('fecha')->orderBy('id'); }
    public function tenantClient() { return $this->belongsTo(Client::class, 'tenant_client_id'); }
    public function broker() { return $this->belongsTo(Broker::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function documents() { return $this->hasMany(Document::class); }
    public function stageLogs() { return $this->hasMany(RentalStageLog::class); }
    public function tasks() { return $this->hasMany(Task::class); }
    public function poliza() { return $this->hasOne(PolizaJuridica::class); }
    public function investigation() { return $this->hasOne(TenantInvestigation::class); }
    const MANTENIMIENTO_A_CARGO = ['arrendatario' => 'La paga el inquilino a la administración', 'arrendador' => 'Incluida en la renta (la paga el dueño)', 'no_aplica' => 'No hay cuota de mantenimiento'];

    public function avales() { return $this->hasMany(\App\Models\RentalAval::class); }
    public function pagares() { return $this->hasMany(\App\Models\RentalPagare::class); }
    public function contracts() { return $this->hasMany(Contract::class); }
    public function payments()  { return $this->hasMany(RentalPayment::class)->orderBy('period'); }

    // Scopes
    public function scopeActive($q) { return $q->where('status', 'active'); }
    public function scopeByStage($q, $stage) { return $q->where('stage', $stage); }
    public function scopeExpiringSoon($q, $days = 30)
    {
        return $q->where('status', 'active')
            ->where('stage', 'activo')
            ->whereBetween('lease_end_date', [now(), now()->addDays($days)]);
    }

    // Accessors
    public function getStageLabelAttribute(): string
    {
        return self::STAGES[$this->stage] ?? ucfirst($this->stage);
    }

    public function getStageColorAttribute(): string
    {
        return self::STAGE_COLORS[$this->stage] ?? '#94a3b8';
    }

    public function getDaysUntilExpirationAttribute(): ?int
    {
        if (!$this->lease_end_date) return null;
        return (int) now()->diffInDays($this->lease_end_date, false);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->lease_end_date && $this->lease_end_date->isPast();
    }

    /** ¿La renta ya se entregó y está bajo administración continua de Home del Valle (cobro, seguimiento, renovaciones)? */
    public function getIsActiveUnderManagementAttribute(): bool
    {
        return (bool) $this->management_contracted && in_array($this->stage, ['entrega', 'activo', 'renovacion'], true);
    }

    public function getGuaranteeTypeLabelAttribute(): string
    {
        return self::GUARANTEE_TYPES[$this->guarantee_type] ?? $this->guarantee_type;
    }
    public function polizaPlan() { return $this->belongsTo(PolizaPlan::class, 'poliza_plan_id'); }
    public function obligado() { return $this->belongsTo(Client::class, 'obligado_client_id'); }
    /** Co-arrendatario: segundo inquilino del mismo contrato (ej. pareja que renta junta). No es un obligado solidario. */
    public function coTenant() { return $this->belongsTo(Client::class, 'co_tenant_client_id'); }

    /**
     * Fecha de entrega de llaves (2026-12-30): puede ser antes del inicio del contrato (días de gracia). Si no se capturó,
     * se entrega el día que empieza el contrato.
     */
    public function fechaDeEntrega(): ?\Illuminate\Support\Carbon
    {
        return $this->fecha_entrega ?? $this->lease_start_date;
    }

    /** Días de gracia: de la entrega de llaves al inicio del contrato (0 si no hay). */
    public function diasDeGracia(): int
    {
        if (! $this->fecha_entrega || ! $this->lease_start_date) {
            return 0;
        }

        return max(0, (int) $this->fecha_entrega->copy()->startOfDay()->diffInDays($this->lease_start_date->copy()->startOfDay(), false));
    }
}
