<?php

namespace App\Services;

use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPMailer\PHPMailer\PHPMailer;

class EmailService
{
    /**
     * Resolve SMTP config for a given sender.
     *
     * Per-user: broker sends from their own @homedelvalle.mx email.
     * Uses user's credentials with the global SMTP server settings as base.
     * Falls back to global config if no user config or not active.
     */
    private function resolveSmtpConfig(?User $sender = null): ?object
    {
        $global = EmailSetting::first();

        // Try user-specific config
        if ($sender) {
            $userConfig = $sender->mailSetting;
            if ($userConfig && $userConfig->is_active && $userConfig->from_email) {
                // Resolver host y username
                $uHost = $userConfig->smtp_server ?: ($global->smtp_server ?? '');
                $uUser = $userConfig->username ?: ($global->username ?? $userConfig->from_email);
                // Resend requiere username literal "resend" — si hay un email como username, corregir
                if (str_contains($uHost, 'resend.com') && str_contains($uUser, '@')) {
                    $uUser = 'resend';
                }

                // Use user's email, but inherit SMTP credentials from global if not set
                return (object) [
                    'host' => $uHost,
                    'port' => $userConfig->port ?: ($global->port ?? 587),
                    'username' => $uUser,
                    'password' => $userConfig->password ?: ($global->password ?? ''),
                    'enable_ssl' => $userConfig->encryption !== 'none'
                        ? true
                        : ($global->enable_ssl ?? true),
                    'ssl_mode' => $userConfig->encryption !== 'tls' ? $userConfig->encryption : null,
                    'from_email' => $userConfig->from_email,
                    'from_name' => $userConfig->from_name ?: $sender->full_name,
                ];
            }
        }

        // Fallback to global
        if (!$global || !$global->from_email || !$global->smtp_server) {
            return null;
        }

        // Resend SMTP requiere username = "resend" literalmente.
        // Si el campo está vacío o contiene un email, usar 'resend'.
        $smtpUsername = $global->username;
        if (empty($smtpUsername) || str_contains($smtpUsername, '@')) {
            $smtpUsername = str_contains($global->smtp_server ?? '', 'resend.com') ? 'resend' : $smtpUsername;
        }

        return (object) [
            'host' => $global->smtp_server,
            'port' => $global->port,
            'username' => $smtpUsername ?: $global->from_email,
            'password' => $global->password,
            'enable_ssl' => $global->enable_ssl,
            'ssl_mode' => null,
            'from_email' => $global->from_email,
            'from_name' => $global->from_name ?? 'CRM Homedelvalle',
        ];
    }

    /**
     * Configure PHPMailer instance with SMTP settings.
     */
    private function configureMail(PHPMailer $mail, object $config): void
    {
        $mail->isSMTP();
        $mail->Host = $config->host;
        $mail->SMTPAuth = true;
        $mail->Username = $config->username;
        $mail->Password = $config->password;
        $mail->Port = $config->port;
        $mail->CharSet = 'UTF-8';

        if ($config->enable_ssl) {
            if ($config->ssl_mode === 'ssl' || $config->port == 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
    }

    /**
     * Send an email. If $sender is provided and has active SMTP config,
     * sends from their personal @homedelvalle.mx email.
     * Otherwise uses global system email.
     */
    /**
     * @param array $attachments  Rutas absolutas de archivos a adjuntar, ej. ['/storage/app/file.pdf']
     * @param int|null $messageRowId  ID de una fila Message ya creada — si se envia via Resend, se
     *        adjunta como header X-Message-Row-Id para que RecordSentMessage/HandleResendWebhook
     *        puedan correlacionar la apertura/click/rebote real de Resend con esa fila.
     */
    public function send(string $to, string $subject, string $htmlBody, ?string $toName = null, ?string $textBody = null, ?User $sender = null, array $attachments = [], ?int $messageRowId = null): bool
    {
        // Modo prueba: solo al equipo hasta que se activen los envíos (App\Support\ModoPrueba).
        if (! \App\Support\ModoPrueba::permitido($to)) {
            $motivo = \App\Models\Client::correoPausado($to) ? 'Cliente con envíos pausados' : 'Modo prueba';
            \App\Support\ModoPrueba::registrar($to, $subject, $motivo === 'Modo prueba' ? 'EmailService' : $motivo);
            \App\Support\ModoPrueba::marcarDetenido($messageRowId, $motivo);

            return false;
        }

        $config = $this->resolveSmtpConfig($sender);

        if (!$config) {
            Log::error('EmailService: No hay configuracion SMTP. Correo no enviado a ' . $to);
            return false;
        }

        // Resend: usar el mailer nativo de Laravel (API, no SMTP) para que los
        // webhooks de apertura/click/rebote de Resend tengan un email_id real
        // que correlacionar. Por SMTP puro (PHPMailer) ese ID nunca se captura.
        if (str_contains($config->host, 'resend.com') && config('resend.api_key')) {
            return $this->sendViaResendMailer($to, $subject, $htmlBody, $toName, $config, $attachments, $messageRowId);
        }

        return $this->sendViaSmtp($to, $subject, $htmlBody, $toName, $textBody, $config, $attachments);
    }

    private function sendViaResendMailer(string $to, string $subject, string $htmlBody, ?string $toName, object $config, array $attachments, ?int $messageRowId): bool
    {
        try {
            Mail::mailer('resend')->html($htmlBody, function ($message) use ($to, $toName, $subject, $config, $attachments, $messageRowId) {
                $message->to($to, $toName ?: '')
                    ->subject($subject)
                    ->from($config->from_email, $config->from_name);
                if ($rt = self::responderA($config)) {
                    $message->replyTo($rt, $config->from_name);   // que la respuesta llegue al buzón que revisa el sistema (2026-12-20)
                }

                foreach ($attachments as $path) {
                    if (file_exists($path)) {
                        $message->attach($path);
                    }
                }

                if ($messageRowId) {
                    $message->getHeaders()->addTextHeader('X-Message-Row-Id', (string) $messageRowId);
                }
            });

            Log::info('EmailService: Correo enviado (Resend API) a ' . $to . ' desde ' . $config->from_email . ' - Asunto: ' . $subject);
            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService: Error al enviar correo (Resend API) a ' . $to . ' - ' . $e->getMessage());
            return false;
        }
    }

    private function sendViaSmtp(string $to, string $subject, string $htmlBody, ?string $toName, ?string $textBody, object $config, array $attachments): bool
    {
        $mail = new PHPMailer(true);

        try {
            $this->configureMail($mail, $config);
            $mail->setFrom($config->from_email, $config->from_name);
            if ($rt = self::responderA($config)) {
                $mail->addReplyTo($rt, $config->from_name);
            }
            $mail->addAddress($to, $toName ?? '');

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?? strip_tags($htmlBody);

            foreach ($attachments as $path) {
                if (file_exists($path)) {
                    $mail->addAttachment($path, basename($path));
                }
            }

            $mail->send();

            Log::info('EmailService: Correo enviado (SMTP) a ' . $to . ' desde ' . $config->from_email . ' - Asunto: ' . $subject);
            return true;
        } catch (\Exception $e) {
            Log::error('EmailService: Error al enviar correo (SMTP) a ' . $to . ' - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Variables globales inyectadas automáticamente en todos los templates.
     */
    private function globalVariables(): array
    {
        try {
            $settings = \App\Models\SiteSetting::current();
            $logoPath = $settings?->logo_path;
            $logoUrl  = $logoPath
                ? url(\Illuminate\Support\Facades\Storage::url($logoPath))
                : null;
        } catch (\Throwable) {
            $logoUrl = null;
        }

        return array_filter([
            'LogoUrl'  => $logoUrl,
            'SiteUrl'  => config('app.url', 'https://homedelvalle.mx'),
            'SiteName' => config('app.name', 'Home del Valle'),
        ]);
    }

    /**
     * Send an email using a named template with variable replacement.
     */
    public function sendTemplate(string $templateName, string $to, array $variables, ?string $toName = null, ?User $sender = null, array $attachments = []): bool
    {
        $template = EmailTemplate::where('name', $templateName)->first();

        if (!$template) {
            Log::error('EmailService: Template "' . $templateName . '" no encontrado en BD.');
            return false;
        }

        // Inyectar variables globales automáticas (logo, URL del sitio)
        $variables = array_merge($this->globalVariables(), $variables);

        $rendered = $template->render($variables);

        return $this->send($to, $rendered['subject'], $rendered['body'], $toName, $rendered['body_text'] ?? null, $sender, $attachments);
    }

    /**
     * Send welcome email (always uses global/system email).
     */
    public function sendWelcomeEmail(string $name, string $email, string $password, string $role): bool
    {
        $siteName = \App\Models\SiteSetting::first()?->site_name ?? 'Homedelvalle';

        return $this->sendTemplate('BienvenidaUsuario', $email, [
            'Nombre' => $name,
            'Email' => $email,
            'Password' => $password,
            'Rol' => $role,
            'Fecha' => now()->format('d/m/Y H:i'),
            'Sitio' => $siteName,
        ], $name);
    }

    /**
     * Send portal welcome email to a client.
     * Picks the appropriate template based on the client's interest types.
     */
    public function sendPortalWelcome(string $name, string $email, string $password, array $interestTypes = []): bool
    {
        $settings  = \App\Models\SiteSetting::first();
        $siteName  = $settings?->site_name ?? 'Home del Valle';
        $portalUrl = url('/portal');
        $logoUrl   = $settings?->logo_path
            ? url('storage/' . $settings->logo_path)
            : null;

        // Pick template by dominant interest type
        if (in_array('venta', $interestTypes)) {
            $templateName = 'BienvenidaPortalVenta';
        } elseif (in_array('compra', $interestTypes)) {
            $templateName = 'BienvenidaPortalCompra';
        } elseif (array_intersect(['renta_propietario', 'renta_inquilino'], $interestTypes)) {
            $templateName = 'BienvenidaPortalRenta';
        } else {
            $templateName = 'BienvenidaPortal';
        }

        // Fall back to generic if specific template not found
        if (!\App\Models\EmailTemplate::where('name', $templateName)->exists()) {
            $templateName = 'BienvenidaPortal';
        }

        return $this->sendTemplate($templateName, $email, [
            'Nombre'    => $name,
            'Email'     => $email,
            'Password'  => $password,
            'PortalURL' => $portalUrl,
            'Fecha'     => now()->format('d/m/Y'),
            'Sitio'     => $siteName,
            'LogoURL'   => $logoUrl ?? '',
        ], $name);
    }

    /**
     * Test SMTP connection for a user's config or global.
     */
    public function testConnection(?User $user = null): array
    {
        $config = $this->resolveSmtpConfig($user);

        if (!$config) {
            return ['success' => false, 'message' => 'No hay configuracion SMTP guardada.'];
        }

        $mail = new PHPMailer(true);

        try {
            $this->configureMail($mail, $config);
            $mail->smtpConnect();
            $mail->smtpClose();

            return ['success' => true, 'message' => 'Conexion SMTP exitosa con ' . $config->from_email];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Buzón al que deben llegar las respuestas: el que revisa `email:check-replies` (IMAP), si es un correo válido y distinto
     * del remitente (p. ej. se envía desde noreply@ y se revisa contacto@). Así toda respuesta de un cliente queda en su ficha.
     */
    public static function responderA(object $config): ?string
    {
        $imap = rescue(fn () => \App\Models\EmailSetting::first()?->imap_enabled ? \App\Models\EmailSetting::first()->imap_username : null, null, false);

        return $imap && filter_var($imap, FILTER_VALIDATE_EMAIL) && strcasecmp($imap, (string) ($config->from_email ?? '')) !== 0 ? $imap : null;
    }
}
