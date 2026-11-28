<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = ['user_id', 'deal_id', 'rental_process_id', 'operation_id', 'client_id', 'property_id', 'title', 'description', 'priority', 'status', 'due_date', 'completed_at', 'source'];
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function deal() { return $this->belongsTo(Deal::class); }
    public function rentalProcess() { return $this->belongsTo(RentalProcess::class); }
    public function operation() { return $this->belongsTo(Operation::class); }
    public function client() { return $this->belongsTo(Client::class); }
    public function property() { return $this->belongsTo(Property::class); }

    /** Origen (null = manual). Ver docs/funcionalidades/tareas.md */
    public const SOURCES = ['automatizacion' => 'Automatización', 'portal' => 'Portal', 'sistema' => 'Sistema'];

    /** Vencida = la fecha límite ya pasó (ANTES de hoy). due_date es fecha a las 00:00: isPast() daba las de hoy por vencidas. */
    public function getVencidaAttribute(): bool
    {
        return $this->due_date && $this->due_date->lt(today()) && ! in_array($this->status, ['completed', 'cancelled'], true);
    }

    public function scopePending($q) { return $q->where('status', 'pending'); }
    public function scopeOverdue($q) { return $q->where('status', '!=', 'completed')->where('due_date', '<', now()); }
}
