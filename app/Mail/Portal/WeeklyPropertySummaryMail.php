<?php

namespace App\Mail\Portal;

use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Resumen semanal al dueño con el embudo de promoción (2026-12-03, App\Support\PromocionInmueble). */
class WeeklyPropertySummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $owner,
        public readonly Property $property,
        public readonly array $semana,
        public readonly array $total,
        public readonly Carbon $weekStart,
    ) {}

    public function envelope(): Envelope
    {
        $v = $this->semana['vistas'];

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Tu inmueble esta semana: ' . number_format($v) . ($v === 1 ? ' persona lo vio' : ' personas lo vieron')
                . ($this->semana['visitas'] ? ', ' . $this->semana['visitas'] . ($this->semana['visitas'] === 1 ? ' visita' : ' visitas') : ''),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.portal.weekly-property-summary', with: ['portalUrl' => rtrim(config('portal.url'), '/') . '/mi-inmueble']);
    }
}
