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
    public static function enviar(Client $c, string $asunto, string $texto, User $u, ?Message $respondeA = null): array
    {
        if ($b = self::bloqueo($c)) {
            return [false, $b];
        }
        $email = LeadResumen::correoReal($c->email);
        $asunto = trim($asunto) !== '' ? trim($asunto) : 'Home del Valle';
        $msg = Message::create(['client_id' => $c->id, 'user_id' => $u->id, 'channel' => 'email', 'direction' => 'outbound',
            'subject' => $asunto, 'body' => $texto, 'status' => 'queued', 'metadata' => array_filter(['to' => $email, 'responde_a' => $respondeA?->id])]);
        $html = view('emails.correo-asesor', ['texto' => $texto, 'asesor' => $u, 'cita' => $respondeA, 'cliente' => $c])->render();
        try {
            $ok = ModoPrueba::manual(fn () => app(\App\Services\EmailService::class)->send($email, $asunto, $html, $c->name, $texto, $u, [], $msg->id));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('CorreoCliente: ' . $e->getMessage());
            $ok = false;
        }
        $msg->refresh();
        if ($msg->status === 'queued') {   // ModoPrueba pudo marcarlo «detenido»
            $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null]);
        }
        if (! $ok) {
            return [false, 'No se pudo mandar el correo. Revisa la configuración de correo o escríbele por WhatsApp.'];
        }
        Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'email', 'completed_at' => now(),
            'description' => '✉️ Le escribiste por correo: «' . $asunto . '» — ' . Str::limit(preg_replace('/\s+/u', ' ', $texto), 200)]);
        $respondeA?->update(['replied_at' => $respondeA->replied_at ?? now()]);

        return [true, 'Correo enviado a ' . $email . '. Su respuesta aparecerá aquí y te aviso cuando llegue.'];
    }

    public static function asuntoRespuesta(Message $m): string
    {
        $a = CorreoTexto::asunto($m->subject);

        return preg_match('/^(re|rv|fw|fwd)\s*:/i', $a) ? $a : 'Re: ' . $a;
    }
}
