<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOffer extends Model
{
    protected $fillable = [
        'operation_id', 'client_id', 'precio_ofertado', 'monto_apartado', 'pago_firma_contrato',
        'pago_firma_escritura', 'forma_pago', 'vigencia_dias', 'folio_real',
        'comentarios', 'status', 'offered_at', 'last_pdf_path',
        // Revisión de documentos en digital (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md)
        'revision_digital', 'plazo_revision_dias', 'revision_checks', 'sala_token', 'sala_abierta_at', 'sala_expira_at', 'sala_documentos',
        // Oferta desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md)
        'origen', 'confirmada_at', 'confirmada_ip', 'hecha_por',
        // Firmada fuera del CRM (DocuSign, papel) y aceptada (2026-12-20, docs/funcionalidades/oferta-firmada-y-aceptada.md)
        'firmada_path', 'firmada_at', 'firmada_via', 'aceptada_at', 'aceptacion_path', 'aceptacion_at',
    ];

    const STATUS_LABELS = [
        'pending'  => 'Pendiente',
        'accepted' => 'Aceptada',
        'rejected' => 'Rechazada',
        'expired'  => 'Vencida',
        'corregida' => 'Corregida (la reemplazó otra)',
    ];

    protected function casts(): array
    {
        return [
            'precio_ofertado'      => 'decimal:2',
            'monto_apartado'       => 'decimal:2',
            'pago_firma_contrato'  => 'decimal:2',
            'pago_firma_escritura' => 'decimal:2',
            'vigencia_dias'        => 'integer',
            'offered_at'           => 'datetime',
            'firmada_at'           => 'date',
            'aceptada_at'          => 'datetime',
            'aceptacion_at'        => 'date',
            'revision_digital'     => 'boolean',
            'revision_checks'      => 'array',
            'sala_documentos'      => 'array',
            'sala_abierta_at'      => 'datetime',
            'sala_expira_at'       => 'datetime',
            'confirmada_at'        => 'datetime',
        ];
    }

    public function salaVistas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PurchaseOfferSalaVista::class);
    }

    /** "CO-00012" */
    public function getFolioAttribute(): string
    {
        return 'CO-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function addendums()
    {
        return $this->hasMany(PurchaseOfferAddendum::class)->orderBy('numero');
    }

    /** La llenó alguien distinto del comprador (asesor o acompañante) y el comprador todavía no la confirma. */
    public function getPorConfirmarAttribute(): bool
    {
        return $this->origen !== 'portal' && ! $this->confirmada_at && ($this->status ?? 'pending') === 'pending';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getVigenteHastaAttribute(): \Illuminate\Support\Carbon
    {
        return $this->offered_at->copy()->addDays($this->vigencia_dias);
    }
}
