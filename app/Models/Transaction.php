<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /** Nombres en español (2026-12-15: la lista mostraba «Ai_tools», «Commission»). */
    public const CATEGORIAS = ['commission' => 'Comisión', 'portales' => 'Portales inmobiliarios', 'marketing' => 'Marketing y publicidad',
        'software' => 'Software y suscripciones', 'telefono' => 'Teléfono e internet', 'office' => 'Oficina', 'rent' => 'Renta',
        'maintenance' => 'Mantenimiento', 'salary' => 'Sueldos y honorarios', 'tax' => 'Impuestos', 'ai_tools' => 'Inteligencia artificial', 'other' => 'Otro'];

    public const METODOS = ['card' => 'Tarjeta', 'transfer' => 'Transferencia', 'cash' => 'Efectivo', 'check' => 'Cheque', 'other' => 'Otro'];

    protected $fillable = ['type', 'category', 'description', 'amount', 'currency', 'date', 'deal_id', 'operation_id', 'rental_process_id', 'property_id', 'broker_id', 'user_id', 'payment_method', 'reference', 'notes', 'gasto_recurrente_id', 'por_confirmar'];
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
            'por_confirmar' => 'boolean',
        ];
    }

    public function deal() { return $this->belongsTo(Deal::class); }
    public function operation() { return $this->belongsTo(Operation::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function broker() { return $this->belongsTo(Broker::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function gastoRecurrente() { return $this->belongsTo(GastoRecurrente::class); }

    public function scopeIncome($q) { return $q->where('type', 'income'); }
    public function scopeExpense($q) { return $q->where('type', 'expense'); }
}
