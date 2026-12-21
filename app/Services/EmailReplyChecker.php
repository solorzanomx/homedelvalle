<?php

namespace App\Services;

use App\Models\AutomationEnrollment;
use App\Models\Client;
use App\Models\EmailSetting;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\ClientManager;

/**
 * Se encarga UNICAMENTE de: dado un mensaje IMAP ya identificado como venido
 * de un Client conocido, registrar la respuesta y detener sus automations.
 * La conexion IMAP y el recorrido de la bandeja viven en EmailInboxProcessor
 * (que tambien delega a Inmuebles24LeadImporter) — asi solo hay UNA conexion
 * y UN recorrido de mensajes por corrida del scheduler.
 */
class EmailReplyChecker
{
    public function testConnection(): array
    {
        $settings = EmailSetting::first();

        if (!$settings || !$settings->imap_host || !$settings->imap_username) {
            return ['success' => false, 'message' => 'IMAP no configurado.'];
        }

        try {
            $client = $this->makeClient($settings);
            $client->connect();
            $client->disconnect();

            return ['success' => true, 'message' => 'Conexion IMAP exitosa con ' . $settings->imap_username];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function findClientByEmail(string $email): ?Client
    {
        return Client::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
    }

    /** Lead abierto con ese correo (sin convertir a cliente): para reconocer también sus respuestas. */
    public function findLeadByEmail(string $email): ?\App\Models\FormSubmission
    {
        return \App\Models\FormSubmission::whereRaw('LOWER(email) = ?', [strtolower($email)])->whereNull('client_id')
            ->whereNull('duplicate_of_id')->whereNotIn('status', ['won'])->latest()->first();
    }

    /** [asunto legible, cuerpo legible completo] de un mensaje IMAP (2026-12-20: antes con «=?Windows-1252?Q?…» y 500 caracteres). */
    public static function leer($imapMessage): array
    {
        $asunto = \App\Support\CorreoTexto::asunto((string) ($imapMessage->getSubject() ?? ''));
        $cuerpo = \App\Support\CorreoTexto::cuerpo((string) ($imapMessage->getTextBody() ?: ''), (string) ($imapMessage->getHTMLBody() ?: ''));

        return [$asunto, $cuerpo !== '' ? $cuerpo : '(sin texto)'];
    }

    public function recordReply(Client $clientModel, $imapMessage): void
    {
        [$subject, $cuerpo] = self::leer($imapMessage);
        $bodySnippet = Str::limit(preg_replace('/\s+/u', ' ', $cuerpo), 300);

        // Marca el ultimo correo saliente sin respuesta como respondido
        $lastOutbound = Message::where('client_id', $clientModel->id)
            ->where('channel', 'email')
            ->where('direction', 'outbound')
            ->whereNull('replied_at')
            ->latest('sent_at')
            ->first();
        $lastOutbound?->markReplied();

        $msg = Message::create([
            'client_id' => $clientModel->id,
            'channel' => 'email',
            'direction' => 'inbound',
            'subject' => $subject,
            'body' => $cuerpo,   // completo y legible: se lee en la tarjeta ✉️ Correo de la ficha
            'status' => 'replied',
            'sent_at' => now(),
        ]);

        $userId = $clientModel->assigned_user_id
            ?? User::where('role', 'admin')->value('id')
            ?? User::value('id');

        Interaction::create([
            'client_id' => $clientModel->id,
            'user_id' => $userId,
            'type' => 'email',
            'description' => '✉️ Te escribió por correo: «' . $subject . '» — ' . $bodySnippet,
            'completed_at' => now(),
        ]);

        // El cliente ya respondio: no tiene caso seguir con la cadencia de "sin respuesta"
        AutomationEnrollment::where('client_id', $clientModel->id)
            ->where('status', 'active')
            ->get()
            ->each(fn (AutomationEnrollment $e) => $e->markCompleted());

        self::avisar($userId ? User::find($userId) : null, $clientModel->name, $subject, $bodySnippet,
            route('clients.show', $clientModel) . '#correo', $msg->id);
    }

    /** Un lead que contesta por correo: queda «Contestó» en su seguimiento y se avisa a su responsable. */
    public function recordLeadReply(\App\Models\FormSubmission $lead, $imapMessage): void
    {
        [$subject, $cuerpo] = self::leer($imapMessage);
        $snippet = Str::limit(preg_replace('/\s+/u', ' ', $cuerpo), 300);
        Message::create(['trackable_type' => \App\Models\FormSubmission::class, 'trackable_id' => $lead->id, 'channel' => 'email',
            'direction' => 'inbound', 'subject' => $subject, 'body' => $cuerpo, 'status' => 'replied', 'sent_at' => now()]);
        \App\Support\LeadSeguimiento::registrar($lead, 'contesto', '✉️ Contestó por correo: «' . $subject . '» — ' . $snippet);
        $resp = $lead->assigned_to ? User::find($lead->assigned_to) : User::where('role', 'admin')->first();
        self::avisar($resp, \App\Support\LeadResumen::nombreLista($lead), $subject, $snippet, route('admin.form-submissions.show', $lead), null);
    }

    /** Campanita del CRM + aviso al celular (tipo «correos»). Nunca frena el registro del correo. */
    public static function avisar(?User $u, string $quien, string $asunto, string $snippet, string $url, ?int $messageId): void
    {
        if (! $u) {
            return;
        }
        $titulo = '✉️ ' . $quien . ' te escribió';
        rescue(fn () => \App\Models\Notification::create(['user_id' => $u->id, 'type' => 'correo_recibido', 'title' => $titulo,
            'body' => '«' . $asunto . '» — ' . Str::limit($snippet, 140), 'data' => ['url' => $url, 'message_id' => $messageId]]), null, true);
        rescue(fn () => \App\Support\AvisosPush::configurado()
            ? \App\Support\AvisosPush::enviar($u, 'correos', $titulo, Str::limit($asunto, 90), parse_url($url, PHP_URL_PATH) . (parse_url($url, PHP_URL_FRAGMENT) ? '#' . parse_url($url, PHP_URL_FRAGMENT) : ''))
            : null, null, true);
    }

    public function makeClient(EmailSetting $settings)
    {
        $manager = new ClientManager();

        return $manager->make([
            'host' => $settings->imap_host,
            'port' => $settings->imap_port ?: 993,
            'encryption' => $settings->imap_encryption ?: 'ssl',
            'validate_cert' => true,
            'username' => $settings->imap_username,
            'password' => $settings->imap_password,
            'protocol' => 'imap',
        ]);
    }
}
