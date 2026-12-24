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
use Resend\Laravel\Events\EmailSuppressed;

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

        // En qué liga dio clic (2026-12-23): Resend lo manda en data.click.link; antes no se guardaba
        $liga = (string) ($event->payload['data']['click']['link'] ?? '');
        if ($liga !== '') {
            $meta = (array) $message->metadata;
            $meta['clics'] = array_slice(array_merge((array) ($meta['clics'] ?? []), [['liga' => mb_substr($liga, 0, 300), 'at' => now()->toDateTimeString()]]), -10);
            $message->update(['metadata' => $meta]);
        }
        $esBaja = self::esLigaDeBaja($liga);
        $esTemporada = \App\Support\FelicitacionTemporada::esAsunto((string) $message->subject);

        // Un clic en «Darme de baja» o en una felicitación masiva NO es señal de interés (2026-12-23, Navidad: los leads
        // que daban clic en la baja o en la liga del sitio salían «calientes»). La felicitación deja solo una nota.
        if ($primero && ! $esBaja && $esTemporada && $message->trackable_type === \App\Models\FormSubmission::class
            && ($lead = \App\Models\FormSubmission::find($message->trackable_id))) {
            \App\Models\Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id,
                'user_id' => \App\Support\LeadNutricion::responsableId($lead), 'type' => 'note',
                'description' => '🎄 Dio clic en la felicitación «' . \Illuminate\Support\Str::limit((string) $message->subject, 60) . '» (no es señal de interés por sí sola).']);
        }

        // Primer clic de un lead (2026-12-17, caso real: Resend decía «clicked» y la ficha «Enviado»): es la mejor señal para
        // escribirle → caliente + nota en su historial
        if ($primero && ! $esBaja && ! $esTemporada && $message->trackable_type === \App\Models\FormSubmission::class && ($lead = \App\Models\FormSubmission::find($message->trackable_id))) {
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
        $rebote = (array) ($event->payload['data']['bounce'] ?? []);
        $this->anotarMotivo($message, 'rebote', $rebote);
        // Correo inválido: deja de usarse en "Enviar a interesados" (docs/funcionalidades/enviar-a-interesados.md).
        // Solo si el rebote es PERMANENTE y no es buzón lleno (2026-12-23: Héctor, cuenta de iCloud que 2 días antes
        // recibió su Panorama; antes cualquier rebote lo marcaba inválido para siempre).
        if (self::esInvalido($rebote['type'] ?? null, $rebote['subType'] ?? null, $rebote['message'] ?? null)
            && ($to = $message?->metadata['to'] ?? null)) {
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

    /**
     * Suprimido (2026-12-23): Resend no lo entregó porque el correo ya rebotó antes o alguien lo marcó como spam. Para el
     * CRM es un correo que no sirve: igual que un rebote (deja de usarse en felicitaciones, nutrición, Enviar a interesados).
     */
    public function handleSuppressed(EmailSuppressed $event): void
    {
        $message = $this->findMessage($event->payload);
        $message?->update(['status' => 'suppressed']);
        $sup = (array) ($event->payload['data']['suppressed'] ?? []);
        $this->anotarMotivo($message, 'suprimido', $sup);
        $to = $message?->metadata['to'] ?? (is_array($event->payload['data']['to'] ?? null) ? ($event->payload['data']['to'][0] ?? null) : ($event->payload['data']['to'] ?? null));
        // Buzón lleno (2026-12-23, Erick): Resend también suprime por eso, pero la cuenta existe; no es correo inválido
        if ($to && ! self::esTemporal($sup['message'] ?? null)) {
            \App\Models\ContactConsent::registrar('email', 'bounced', $to, null, 'suprimido');
            if (\Illuminate\Support\Facades\Schema::hasTable('envios_temporada')) {
                \Illuminate\Support\Facades\DB::table('envios_temporada')->where('email', mb_strtolower(trim($to)))->update(['estado' => 'suprimido', 'updated_at' => now()]);
            }
        }
    }

    /** Rebote que vuelve inválido el correo: permanente y que no sea buzón lleno ni algo temporal. */
    public static function esInvalido(?string $tipo, ?string $subtipo, ?string $mensaje): bool
    {
        return strcasecmp((string) $tipo, 'Permanent') === 0
            && ! in_array(strtolower((string) $subtipo), ['mailboxfull', 'messagetoolarge', 'contentrejected', 'attachmentrejected'], true)
            && ! self::esTemporal($mensaje);
    }

    /** Buzón lleno, cuota, «intenta más tarde»: la cuenta existe. */
    public static function esTemporal(?string $mensaje): bool
    {
        return (bool) preg_match('/inbox is full|mailbox (is )?full|over quota|quota exceeded|no available space|storage|try again later|temporar/i', (string) $mensaje);
    }

    /** Guarda el motivo que dio Resend en el mensaje (para leerlo sin entrar a Resend). */
    private function anotarMotivo(?Message $message, string $clave, array $detalle): void
    {
        if ($message && $detalle) {
            $meta = (array) $message->metadata;
            $meta[$clave] = array_intersect_key($detalle, array_flip(['type', 'subType', 'message']));
            $message->update(['metadata' => $meta]);
        }
    }

    /** La liga de baja del correo (Entregabilidad::ligaBaja) o la de nutrición. */
    public static function esLigaDeBaja(string $liga): bool
    {
        return str_contains($liga, '/correo/baja/') || str_contains($liga, '/nutricion/baja/') || str_contains($liga, '/baja/');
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
