<?php

namespace App\Listeners;

use App\Models\Broker;
use App\Models\ClientEmail;
use App\Models\Message;
use Resend\Laravel\Events\EmailBounced;
use Resend\Laravel\Events\EmailClicked;
use Resend\Laravel\Events\EmailComplained;
use Resend\Laravel\Events\EmailDelivered;
use Resend\Laravel\Events\EmailFailed;
use Resend\Laravel\Events\EmailOpened;

/**
 * Traduce los webhooks de Resend (llegan como eventos de Laravel gracias al
 * paquete resend/resend-laravel) al estado real de nuestra tabla Message.
 * external_id guarda el ID que Resend regresó al enviar (email_id, para
 * envíos vía Mail::mailer('resend')) — se busca también por message_id por
 * si algún envío solo dejó ese identificador.
 */
class HandleResendWebhook
{
    public function handleOpened(EmailOpened $event): void
    {
        $message = $this->findMessage($event->payload);
        if (!$message) {
            return;
        }

        $isFirstOpen = is_null($message->opened_at);
        $message->markOpened();

        // Denormalizado en Broker para el badge "Abrió el correo" en la
        // lista de Brokers Externos, sin join en esa vista.
        if ($isFirstOpen && $message->trackable_type === Broker::class && $message->trackable_id) {
            Broker::whereKey($message->trackable_id)->update(['email_opened_at' => now()]);
        }

        // Propaga la apertura real (detectada por Resend) a ClientEmail, que
        // es lo que lee la ficha del cliente y la pantalla "Ver correo".
        $clientEmailId = $message->metadata['client_email_id'] ?? null;
        if ($clientEmailId) {
            ClientEmail::find($clientEmailId)?->markAsOpened();
        }
    }

    public function handleClicked(EmailClicked $event): void
    {
        $message = $this->findMessage($event->payload);
        if (! $message) {
            return;
        }
        $primero = is_null($message->clicked_at);
        $message->markClicked();

        // Primer clic de un lead (2026-12-17, caso real: Resend decía «clicked» y la ficha «Enviado»): es la mejor señal para
        // escribirle → caliente + nota en su historial
        if ($primero && $message->trackable_type === \App\Models\FormSubmission::class && ($lead = \App\Models\FormSubmission::find($message->trackable_id))) {
            if ($lead->lead_temperature !== 'hot' && ! in_array($lead->status, ['lost', 'won'], true)) {
                $lead->update(['lead_temperature' => 'hot']);
            }
            \App\Models\Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id,
                'user_id' => \App\Support\LeadNutricion::responsableId($lead), 'type' => 'note',
                'description' => '🖱 Abrió el correo «' . \Illuminate\Support\Str::limit((string) $message->subject, 80) . '» y dio clic (buen momento para escribirle).']);
        }
    }

    public function handleDelivered(EmailDelivered $event): void
    {
        $this->findMessage($event->payload)?->markDelivered();
    }

    public function handleBounced(EmailBounced $event): void
    {
        $message = $this->findMessage($event->payload);
        $message?->markBounced();
        // Correo inválido: deja de usarse en "Enviar a interesados" (docs/funcionalidades/enviar-a-interesados.md)
        if ($to = $message?->metadata['to'] ?? null) {
            \App\Models\ContactConsent::registrar('email', 'bounced', $to, null, 'rebote');
        }
    }

    public function handleComplained(EmailComplained $event): void
    {
        $message = $this->findMessage($event->payload);
        $message?->markComplained();
        // Lo marcó como spam: equivale a darse de baja del correo.
        if ($to = $message?->metadata['to'] ?? null) {
            \App\Models\ContactConsent::registrar('email', 'optout', $to, null, 'spam');
        }
    }

    public function handleFailed(EmailFailed $event): void
    {
        $this->findMessage($event->payload)?->markFailed();
    }

    private function findMessage(array $payload): ?Message
    {
        $data = $payload['data'] ?? [];
        $emailId = $data['email_id'] ?? null;
        $messageId = $data['message_id'] ?? null;

        if (!$emailId && !$messageId) {
            return null;
        }

        return Message::where(function ($q) use ($emailId, $messageId) {
            if ($emailId) {
                $q->orWhere('external_id', $emailId);
            }
            if ($messageId) {
                $q->orWhere('external_id', $messageId);
            }
        })->first();
    }
}
