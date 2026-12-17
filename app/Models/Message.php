<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Message extends Model
{
    protected $fillable = [
        'client_id', 'user_id', 'enrollment_id', 'channel', 'direction',
        'subject', 'body', 'status', 'external_id',
        'sent_at', 'delivered_at', 'opened_at', 'replied_at', 'clicked_at',
        'open_count', 'click_count', 'metadata', 'trackable_type', 'trackable_id',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'opened_at' => 'datetime',
            'replied_at' => 'datetime',
            'clicked_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo     { return $this->belongsTo(Client::class); }
    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function enrollment(): BelongsTo { return $this->belongsTo(AutomationEnrollment::class); }
    public function trackable(): MorphTo    { return $this->morphTo(); }

    /**
     * El transporte de Resend agrega el header X-Resend-Email-ID al mensaje
     * enviado (ver ResendTransportFactory::doSend) — es el ID que después
     * llega en los webhooks (data.email_id), así correlacionamos sin pixel.
     */
    public static function resendIdFrom($sentMessage): ?string
    {
        try {
            $original = $sentMessage?->getSymfonySentMessage()?->getOriginalMessage();
            $header = $original?->getHeaders()->get('X-Resend-Email-ID');
            return $header?->getBodyAsString();
        } catch (\Throwable) {
            return null;
        }
    }

    // ── Scopes ────────────────────────────────────────
    public function scopeChannel($q, string $ch)  { return $q->where('channel', $ch); }
    public function scopeEmails($q)                { return $q->channel('email'); }
    public function scopeWhatsapp($q)              { return $q->channel('whatsapp'); }
    public function scopeSent($q)                  { return $q->where('status', '!=', 'queued'); }
    public function scopeOpened($q)                { return $q->whereNotNull('opened_at'); }

    // ── Helpers ───────────────────────────────────────
    public function markSent(): void    { $this->update(['status' => 'sent', 'sent_at' => now()]); }
    public function markOpened(): void  { $this->increment('open_count'); $this->update(['status' => $this->status === 'clicked' ? 'clicked' : 'opened', 'opened_at' => $this->opened_at ?? now()]); }   // no baja un «clic» a «abierto» si los avisos llegan en otro orden
    // Un clic implica que lo abrió (2026-12-17: el píxel de apertura suele bloquearse y la ficha se quedaba en «Enviado»)
    public function markClicked(): void { $this->increment('click_count'); $this->update(['status' => 'clicked', 'clicked_at' => $this->clicked_at ?? now(), 'opened_at' => $this->opened_at ?? now()]); }
    public function markReplied(): void { $this->update(['status' => 'replied', 'replied_at' => now()]); }
    public function markFailed(): void  { $this->update(['status' => 'failed']); }
    /** Texto legible del cuerpo para listas (los correos guardan el HTML completo, con <head> y estilos). */
    public function vistaPrevia(int $max = 90): string
    {
        $t = preg_replace('#<(head|style|script)\b[^>]*>.*?</\1>#si', ' ', (string) $this->body);
        $t = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/tr|/h\d)\b[^>]*>#i', ' ', $t)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $t)), $max);
    }

    public function markSkipped(): void { $this->update(['status' => 'skipped']); }
    public function markBounced(): void { $this->update(['status' => 'bounced']); }
    public function markComplained(): void { $this->update(['status' => 'complained']); }

    /** 'delivered' puede llegar después de 'opened'/'clicked' por orden de webhooks — no retroceder el estado. */
    public function markDelivered(): void
    {
        if (in_array($this->status, ['opened', 'clicked', 'replied'], true)) {
            $this->update(['delivered_at' => $this->delivered_at ?? now()]);
            return;
        }
        $this->update(['status' => 'delivered', 'delivered_at' => $this->delivered_at ?? now()]);
    }
}
