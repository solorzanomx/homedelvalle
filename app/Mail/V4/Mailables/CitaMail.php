<?php

namespace App\Mail\V4\Mailables;

use App\Mail\V4\Data\CitaData;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CitaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(private readonly CitaData $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: "Tu visita está agendada — {$this->data->dia_semana} {$this->data->dia} de {$this->data->mes}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.v4.cita',
            with: [
                'data'     => $this->data,
                'logoUrl'  => $this->getLogoUrl(),
                'iconBase' => rtrim(url('img/email'), '/') . '/',
            ]
        );
    }

    /** El evento de calendario adjunto (Gmail/Outlook/iPhone muestran "Agregar al calendario") — 2026-12-04. */
    public function attachments(): array
    {
        $v = \App\Models\Interaction::with(['property', 'user'])->where('visit_token', $this->data->visit_token)->first();
        if (! $v?->scheduled_at) {
            return [];
        }

        return [\Illuminate\Mail\Mailables\Attachment::fromData(fn () => \App\Support\VisitaCambios::ics($v), 'visita-home-del-valle.ics')
            ->withMime('text/calendar; charset=utf-8; method=PUBLISH')];
    }

    private function getLogoUrl(): ?string
    {
        try {
            $settings = \App\Models\SiteSetting::current();
            if ($settings?->logo_path) {
                $url = \Illuminate\Support\Facades\Storage::url($settings->logo_path);
                return url($url);
            }
        } catch (\Throwable $e) {
            // Si hay error, retorna null y usa fallback
        }
        return null;
    }
}
