<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = ['user_id', 'deal_id', 'rental_process_id', 'operation_id', 'client_id', 'form_submission_id', 'property_id', 'title', 'description', 'priority', 'status', 'due_date', 'completed_at', 'source', 'tipo', 'hora'];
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
    /** Lead del recordatorio (tipo = recordatorio). docs/funcionalidades/recordatorios.md */
    public function formSubmission() { return $this->belongsTo(FormSubmission::class); }

    public function getEsRecordatorioAttribute(): bool
    {
        return $this->tipo === \App\Support\Recordatorios::TIPO;
    }

    /** Origen (null = manual). Ver docs/funcionalidades/tareas.md */
    public const SOURCES = ['automatizacion' => 'Automatización', 'portal' => 'Portal', 'sistema' => 'Sistema'];

    /** Vencida = la fecha límite ya pasó (ANTES de hoy). due_date es fecha a las 00:00: isPast() daba las de hoy por vencidas. */
    public function getVencidaAttribute(): bool
    {
        return $this->due_date && $this->due_date->lt(today()) && ! in_array($this->status, ['completed', 'cancelled'], true);
    }

    /** Liga de WhatsApp con el mensaje listo, si la tarea la trae (avisos de etapa, nutrición). 2026-12-15 */
    public function getWaUrlAttribute(): ?string
    {
        return preg_match('~https://wa\.me/\S+~', (string) $this->description, $m) ? $m[0] : null;
    }

    /** La descripción sin la liga larga de WhatsApp (se muestra como botón). */
    public function getDescripcionLimpiaAttribute(): string
    {
        return trim(preg_replace('~\n*Abrir WhatsApp:\s*https://wa\.me/\S+~', '', (string) $this->description));
    }

    public function scopePending($q) { return $q->where('status', 'pending'); }
    public function scopeOverdue($q) { return $q->where('status', '!=', 'completed')->where('due_date', '<', now()); }
}
