<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = ['user_id', 'deal_id', 'rental_process_id', 'operation_id', 'client_id', 'form_submission_id', 'property_id', 'title', 'description', 'priority', 'status', 'due_date', 'completed_at', 'source', 'tipo', 'hora', 'broker_id', 'contacto_historico_id'];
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
    public function broker() { return $this->belongsTo(Broker::class); }
    public function contactoHistorico() { return $this->belongsTo(ContactoHistorico::class); }

    /**
     * A dónde lleva la tarea al dar clic (2026-12-31, docs/funcionalidades/tareas.md): lo más específico primero —
     * renta, venta (en la Ruta a la escritura si viene de ahí), lead, cliente, trato de compra, broker, contacto
     * histórico, inmueble. Sin relación → null (el clic abre la tarea para editarla).
     * @return array{url: string, etiqueta: string, ir: string}|null
     */
    public function destino(): ?array
    {
        $r = \Illuminate\Support\Facades\Route::class;
        $d = match (true) {
            (bool) $this->rental_process_id && $r::has('rentals.show') => ['url' => route('rentals.show', $this->rental_process_id), 'etiqueta' => 'la renta'],
            (bool) $this->operation_id && $r::has('operations.show') => ['url' => route('operations.show', $this->operation_id) . ($this->source === 'ruta' ? '#ruta' : ''),
                'etiqueta' => $this->source === 'ruta' ? 'la Ruta a la escritura' : 'la operación'],
            (bool) $this->form_submission_id && ! $this->client_id && $r::has('admin.form-submissions.show') => ['url' => route('admin.form-submissions.show', $this->form_submission_id), 'etiqueta' => 'el lead'],
            (bool) $this->client_id && $r::has('clients.show') => ['url' => route('clients.show', $this->client_id), 'etiqueta' => 'el cliente'],
            (bool) $this->form_submission_id && $r::has('admin.form-submissions.show') => ['url' => route('admin.form-submissions.show', $this->form_submission_id), 'etiqueta' => 'el lead'],
            (bool) $this->deal_id && $r::has('deals.show') => ['url' => route('deals.show', $this->deal_id), 'etiqueta' => 'el trato'],
            (bool) $this->broker_id && $r::has('brokers.show') => ['url' => route('brokers.show', $this->broker_id), 'etiqueta' => 'el broker'],
            (bool) $this->contacto_historico_id && $r::has('admin.contactos-historicos.index') => ['url' => route('admin.contactos-historicos.index', ['q' => $this->contactoHistorico?->email ?: $this->contactoHistorico?->telefono]), 'etiqueta' => 'el contacto histórico'],
            (bool) $this->property_id && $r::has('properties.show') => ['url' => route('properties.show', $this->property_id), 'etiqueta' => 'el inmueble'],
            default => null,
        };

        // «Ir al lead», «Ir a la renta»
        return $d ? $d + ['ir' => 'Ir ' . (str_starts_with($d['etiqueta'], 'el ') ? 'al ' . substr($d['etiqueta'], 3) : 'a ' . $d['etiqueta'])] : null;
    }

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
