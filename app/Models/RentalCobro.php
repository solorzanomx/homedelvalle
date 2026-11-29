<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cobro de la entrega de un trato de renta: depósito en garantía, primer mes… (2026-11-29).
 * Distinto de RentalPayment (calendario de rentas mensuales de la renta ya activa).
 * docs/funcionalidades/trato-renta-pendientes-y-cobros.md
 */
class RentalCobro extends Model
{
    protected $table = 'rental_cobros';

    protected $fillable = ['rental_process_id', 'concepto', 'monto', 'fecha', 'metodo', 'recibe', 'nota', 'document_id', 'registered_by'];

    protected $casts = ['fecha' => 'date', 'monto' => 'decimal:2'];

    public const CONCEPTOS = ['deposito' => 'Depósito en garantía', 'primer_mes' => 'Primer mes de renta', 'otro' => 'Otro'];
    public const METODOS = ['transferencia' => 'Transferencia', 'deposito' => 'Depósito bancario', 'efectivo' => 'Efectivo', 'cheque' => 'Cheque'];
    public const RECIBE = ['propietario' => 'El propietario', 'hdv' => 'Home del Valle'];

    public function rental() { return $this->belongsTo(RentalProcess::class, 'rental_process_id'); }
    public function document() { return $this->belongsTo(Document::class); }
    public function registeredBy() { return $this->belongsTo(User::class, 'registered_by'); }
}
