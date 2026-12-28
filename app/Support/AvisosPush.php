<?php

namespace App\Support;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Avisos en el teléfono de la app "Home del Valle" (/m), 2026-12-04, docs/funcionalidades/seguimiento-movil.md.
 * Web Push estándar (iPhone 16.4+ con la app en la pantalla de inicio; Android con Chrome). Solo al EQUIPO (nunca a
 * clientes), así que no pasa por el modo prueba. Se manda después de responder (defer) para no frenar formularios.
 */
class AvisosPush
{
    /** Tipos de aviso que cada quien puede prender/apagar (todos prendidos por default). */
    public const TIPOS = [
        'lead_nuevo' => 'Entró un lead nuevo',
        'resumen' => 'Resumen de la mañana (9:00)',
        'visitas' => 'Una visita confirmó o pidió cambiar de fecha',
        'opiniones' => 'Llegó la opinión de una visita',
        'ofertas' => 'Un comprador hizo su oferta en el Portal',
        'redes' => 'Piloto de redes: lo que sale mañana y el reporte semanal',
        'llamadas' => 'Una llamada o videollamada agendada empieza en 10 minutos',
        'correos' => 'Un cliente o lead te contestó por correo',
        'seguridad' => 'Seguridad: entrada desde un dispositivo nuevo, intentos fallidos, nuevo admin',
    ];

    public static function configurado(): bool
    {
        return (bool) (config('services.webpush.public_key') && config('services.webpush.private_key'));
    }

    public static function quiere(User $u, string $tipo): bool
    {
        return (bool) (($u->push_avisos ?? [])[$tipo] ?? true);
    }

    /**
     * @param  iterable<User>|User  $usuarios
     * @return int avisos entregados
     */
    public static function enviar(iterable|User $usuarios, string $tipo, string $titulo, string $cuerpo, string $url, ?int $badge = null, bool $ahora = false): int
    {
        if (! self::configurado()) {
            return 0;
        }
        $ids = collect($usuarios instanceof User ? [$usuarios] : $usuarios)->filter(fn ($u) => $u && self::quiere($u, $tipo))->pluck('id')->unique();
        if ($ids->isEmpty()) {
            return 0;
        }
        $mandar = fn () => self::mandar($ids->all(), $tipo, $titulo, $cuerpo, $url, $badge);
        if ($ahora || app()->runningInConsole()) {
            return $mandar();
        }
        // Después de responder: el formulario del lead o la confirmación de visita no esperan al envío
        app()->terminating($mandar);

        return 0;
    }

    private static function mandar(array $userIds, string $tipo, string $titulo, string $cuerpo, string $url, ?int $badge): int
    {
        $subs = PushSubscription::whereIn('user_id', $userIds)->get();
        if ($subs->isEmpty()) {
            return 0;
        }
        try {
            $wp = new WebPush(['VAPID' => ['subject' => config('services.webpush.subject'), 'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key')]], ['TTL' => 3600 * 12, 'urgency' => 'high'], new \GuzzleHttp\Client(['timeout' => 8]));
            $payload = json_encode(['titulo' => $titulo, 'cuerpo' => $cuerpo, 'url' => $url, 'tipo' => $tipo, 'badge' => $badge], JSON_UNESCAPED_UNICODE);
            foreach ($subs as $s) {
                $wp->queueNotification(Subscription::create(['endpoint' => $s->endpoint, 'keys' => ['p256dh' => $s->p256dh, 'auth' => $s->auth], 'contentEncoding' => 'aes128gcm']), $payload);
            }
            $ok = 0;
            foreach ($wp->flush() as $r) {
                $sub = $subs->first(fn ($s) => $s->endpoint === $r->getEndpoint());
                if ($r->isSuccess()) {
                    $ok++;
                    $sub?->update(['ultimo_envio_at' => now()]);
                } elseif ($r->isSubscriptionExpired()) {
                    $sub?->delete();   // el teléfono desinstaló la app o quitó el permiso
                } else {
                    Log::warning('AvisosPush', ['motivo' => $r->getReason()]);
                }
            }

            return $ok;
        } catch (\Throwable $e) {
            Log::warning('AvisosPush: ' . $e->getMessage());

            return 0;
        }
    }

    /** El equipo que puede usar la app (mismos roles que el CRM). */
    public static function equipo()
    {
        return User::whereIn('role', ['admin', 'super_admin', 'editor', 'viewer', 'broker'])->where('is_active', true)->get();
    }
}
