<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /** Nombres en español (2026-12-15: la lista mostraba «Ai_tools», «Commission»). */
    public const CATEGORIAS = ['commission' => 'Comisión', 'rent' => 'Renta', 'maintenance' => 'Mantenimiento', 'marketing' => 'Marketing',
        'salary' => 'Salario', 'office' => 'Oficina', 'tax' => 'Impuesto', 'ai_tools' => 'Herramientas IA', 'other' => 'Otro'];

    protected $fillable = ['type', 'category', 'description', 'amount', 'currency', 'date', 'deal_id', 'operation_id', 'rental_process_id', 'property_id', 'broker_id', 'user_id', 'payment_method', 'reference', 'notes'];
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function deal() { return $this->belongsTo(Deal::class); }
    public function operation() { return $this->belongsTo(Operation::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function broker() { return $this->belongsTo(Broker::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function scopeIncome($q) { return $q->where('type', 'income'); }
    public function scopeExpense($q) { return $q->where('type', 'expense'); }
}
