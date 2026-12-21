<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Escribir y contestar correos desde la ficha del cliente (2026-12-20, docs/funcionalidades/correo-desde-la-ficha.md).
 * Alejandro: «necesito poder escribir desde el cliente para poder responder y que me avise cuando llegan correos».
 *  - Sale por EmailService + ModoPrueba::manual (envío uno a uno de una persona): respeta el modo prueba y la pausa de envíos.
 *  - Queda como Message (saliente, con autor) + nota en el historial; la respuesta del cliente entra por email:check-replies.
 *  - Contestar un correo recibido: asunto «Re: …» y el mensaje anterior citado abajo.
 */
class CorreoCliente
{
    /** Correos con este cliente (recibidos y enviados), el más reciente primero. */
    public static function historial(Client $c, int $n = 12): Collection
    {
        return Message::with('user:id,name')->where('client_id', $c->id)->where('channel', 'email')
            ->whereNotIn('status', ['skipped'])->latest()->limit($n)->get();
    }

    /**
     * Lo que se le puede adjuntar: la Presentación (si tiene captación) y su Opinión de valor finalizada o entregada.
     *
     * @return array<string, array{label: string, modelo: mixed}>
     */
    public static function adjuntables(Client $c): array
    {
        $out = [];
        $cap = \App\Models\Captacion::where('client_id', $c->id)->latest()->first();
        if ($cap) {
            $out['presentacion'] = ['label' => 'Presentación de Home del Valle (PDF + liga para saber si la abrió)', 'modelo' => $cap];
        }
        $v = rescue(fn () => \App\Models\PropertyValuation::whereIn('property_id', \App\Models\Property::where('client_id', $c->id)->pluck('id'))
            ->whereIn('status', ['final', 'delivered'])->whereNull('archived_at')->latest()->first(), null, false);
        if ($v) {
            $out['opinion'] = ['label' => 'Opinión de Valor ' . EntregaOpinionValor::folio($v) . ' (PDF)', 'modelo' => $v];
        }

        return $out;
    }

    /** Por qué no se puede escribirle ahora (o null). */
    public static function bloqueo(Client $c): ?string
    {
        $email = LeadResumen::correoReal($c->email);

        return match (true) {
            ! $email => 'No tiene correo registrado. Agrégalo en su ficha (✎ Editar).',
            (bool) ($c->envios_pausados_at ?? null) => 'Sus envíos están en pausa: ningún correo le sale, ni escrito a mano. Reanúdalos en «Envíos pausados» (columna derecha) si ya quieres escribirle.',
            ! ModoPrueba::permitidoManual($email) => 'El sistema está en modo prueba y los correos a clientes están detenidos. Actívalos en Correo → Configuración o escríbele por WhatsApp.',
            default => null,
        };
    }

    /** @return array{0: bool, 1: string} [enviado, mensaje para la pantalla] */
    public static function enviar(Client $c, string $asunto, string $texto, User $u, ?Message $respondeA = null, array $adjuntos = []): array
    {
        if ($b = self::bloqueo($c)) {
            return [false, $b];
        }
        $email = LeadResumen::correoReal($c->email);
        $asunto = trim($asunto) !== '' ? trim($asunto) : 'Home del Valle';
        $msg = Message::create(['client_id' => $c->id, 'user_id' => $u->id, 'channel' => 'email', 'direction' => 'outbound',
            'subject' => $asunto, 'body' => $texto, 'status' => 'queued', 'metadata' => array_filter(['to' => $email, 'responde_a' => $respondeA?->id])]);
        // Adjuntos (2026-12-20): Presentación (con liga rastreable) y Opinión de valor
        $disp = self::adjuntables($c);
        $archivos = [];
        $botones = [];
        $tmp = storage_path('app/tmp/correo-' . $msg->id);
        $send = null;
        $valuacion = null;
        foreach (array_intersect(array_keys($disp), $adjuntos) as $k) {
            try {
                if ($k === 'presentacion') {
                    $cap = $disp[$k]['modelo'];
                    $pdf = app(\App\Services\PresentationGeneratorService::class)->pdfVigente($cap);
                    $send = \App\Models\PresentationSend::create(['captacion_id' => $cap->id, 'channel' => 'email', 'sent_by_user_id' => $u->id,
                        'recipient_email' => $email, 'tracking_token' => Str::random(48), 'sent_at' => now()]);
                    $archivos[] = self::copia($pdf, $tmp, 'Presentacion-Home-del-Valle.pdf');
                    $botones[] = ['texto' => 'Ver la presentación en línea', 'url' => route('presentation.public', $send->tracking_token)];
                } elseif ($k === 'opinion') {
                    $valuacion = $disp[$k]['modelo'];
                    $ruta = SecureFiles::locate($valuacion->pdf_path) ?: SecureFiles::locate(EntregaOpinionValor::guardarPdf($valuacion, $u));
                    $archivos[] = self::copia($ruta, $tmp, 'Opinion-de-Valor-' . EntregaOpinionValor::folio($valuacion) . '.pdf');
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('CorreoCliente adjunto ' . $k . ': ' . $e->getMessage());

                return [false, 'No se pudo preparar el adjunto (' . $disp[$k]['label'] . '). Intenta de nuevo.'];
            }
        }
        $archivos = array_values(array_filter($archivos));
        $msg->update(['metadata' => array_merge((array) $msg->metadata, $adjuntos ? ['adjuntos' => array_values(array_intersect(array_keys($disp), $adjuntos))] : [])]);

        $html = view('emails.correo-asesor', ['texto' => $texto, 'asesor' => $u, 'cita' => $respondeA, 'cliente' => $c, 'botones' => $botones])->render();
        try {
            $ok = ModoPrueba::manual(fn () => app(\App\Services\EmailService::class)->send($email, $asunto, $html, $c->name, $texto, $u, $archivos, $msg->id));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('CorreoCliente: ' . $e->getMessage());
            $ok = false;
        } finally {
            foreach ($archivos as $a) {
                @unlink($a);
            }
            @rmdir($tmp);
        }
        if (! $ok) {
            $send?->delete();   // no salió: que no cuente como Presentación enviada
        } else {
            if ($send) {
                app(\App\Services\PresentationGeneratorService::class)->marcarPasoEnviada($send->captacion, $u);
            }
            if ($valuacion) {
                EntregaOpinionValor::registrarEnvio($valuacion, $c, $u, 'correo');
            }
        }
        $msg->refresh();
        if ($msg->status === 'queued') {   // ModoPrueba pudo marcarlo «detenido»
            $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null]);
        }
        if (! $ok) {
            return [false, 'No se pudo mandar el correo. Revisa la configuración de correo o escríbele por WhatsApp.'];
        }
        Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'email', 'completed_at' => now(),
            'description' => '✉️ Le escribiste por correo: «' . $asunto . '»' . ($adjuntos ? ' (adjunto: ' . implode(' y ', array_map(fn ($k) => ['presentacion' => 'Presentación', 'opinion' => 'Opinión de valor'][$k] ?? $k, array_intersect(array_keys($disp), $adjuntos))) . ')' : '') . ' — ' . Str::limit(preg_replace('/\s+/u', ' ', $texto), 200)]);
        $respondeA?->update(['replied_at' => $respondeA->replied_at ?? now()]);
        // Escribió un correo nuevo en vez de «Responder»: igual le contestó lo que tenía pendiente (2026-12-20, caso real)
        if (! $respondeA) {
            Message::where('client_id', $c->id)->where('channel', 'email')->where('direction', 'inbound')->whereNull('replied_at')
                ->where('created_at', '>=', now()->subDays(30))->update(['replied_at' => now()]);
        }

        return [true, 'Correo enviado a ' . $email . '. Su respuesta aparecerá aquí y te aviso cuando llegue.'];
    }

    private static function copia(?string $origen, string $dir, string $nombre): ?string
    {
        if (! $origen || ! is_file($origen)) {
            return null;
        }
        @mkdir($dir, 0775, true);
        $dest = $dir . '/' . $nombre;
        copy($origen, $dest);

        return $dest;
    }

    public static function asuntoRespuesta(Message $m): string
    {
        $a = CorreoTexto::asunto($m->subject);

        return preg_match('/^(re|rv|fw|fwd)\s*:/i', $a) ? $a : 'Re: ' . $a;
    }
}
