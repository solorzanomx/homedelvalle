<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Inventario fotográfico de un trato de renta (docs/funcionalidades/inventario-fotografico.md). */
class RentalInventory extends Model
{
    protected $fillable = ['rental_process_id', 'tipo', 'status', 'notas', 'created_by', 'closed_at', 'closed_by',
        'review_status', 'review_notes', 'reviewed_at', 'reviewed_by_client_id', 'document_id'];

    protected $casts = ['closed_at' => 'datetime', 'reviewed_at' => 'datetime'];

    /** Días que tiene el inquilino para revisar y dar conformidad u observaciones. */
    public const DIAS_REVISION = 5;

    public const REVIEW = ['conforme' => 'De acuerdo', 'observaciones' => 'Con observaciones'];

    public function rental() { return $this->belongsTo(RentalProcess::class, 'rental_process_id'); }
    public function spaces() { return $this->hasMany(RentalInventorySpace::class)->orderBy('orden')->orderBy('id'); }
    public function photos() { return $this->hasMany(RentalInventoryPhoto::class)->orderBy('id'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
    public function document() { return $this->belongsTo(Document::class); }

    public function cerrado(): bool
    {
        return $this->status === 'cerrado';
    }

    public function folio(): string
    {
        return 'INVF-' . str_pad((string) $this->rental_process_id, 5, '0', STR_PAD_LEFT) . ($this->tipo === 'salida' ? '-S' : '');
    }

    public function limiteRevision(): ?\Illuminate\Support\Carbon
    {
        return $this->closed_at?->copy()->addDays(self::DIAS_REVISION)->endOfDay();
    }
}
