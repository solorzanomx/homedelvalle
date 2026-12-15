<?php

namespace App\Mail\Portal;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al dueño de su inmueble (2026-12-03, docs/funcionalidades/visitas-opinion-y-promocion.md): visita agendada,
 * opinión nueva de un visitante. Nunca lleva datos del visitante (nombre, teléfono): las opiniones son anónimas.
 * Pasa por el Mailer de Laravel (modo prueba: solo al equipo mientras esté prendido).
 */
class AvisoDuenoMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, string> $filas */
    public function __construct(
        public readonly string $asunto,
        public readonly string $eyebrow,
        public readonly string $titulo,
        public readonly string $texto,
        public readonly array $filas = [],
        public readonly ?string $nota = null,
        // Botón al Portal (2026-12-15): null = sin botón (cliente sin cuenta del Portal)
        public readonly ?string $botonTexto = 'Ver mi inmueble',
        public readonly string $botonRuta = '/mi-inmueble',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), config('mail.from.name')), subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.portal.aviso-dueno');
    }
}
