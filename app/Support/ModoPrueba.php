<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mime\Email;

/**
 * Modo prueba de envíos (2026-11-29). docs/funcionalidades/modo-prueba-envios.md
 *
 * Mientras `site_settings.envios_externos_activos` = false, ningún correo sale a alguien que no sea del
 * equipo (usuario con rol de personal o dominio @homedelvalle.mx): ni automatizaciones, ni acuses de
 * formularios, ni recordatorios, ni botones manuales. Candado en los DOS caminos de correo:
 *  - EmailService::send() (PHPMailer/Resend, no pasa por eventos de Laravel)
 *  - evento MessageSending (Mailables y notificaciones de Laravel) → AppServiceProvider
 * Lo detenido se registra en el log y en una lista corta (caché) que se ve en Correo → Configuración.
 * WhatsApp no envía nada solo (WhatsAppService es mock; los botones abren wa.me en tu teléfono).
 */
class ModoPrueba
{
    public const ROLES_EQUIPO = ['super_admin', 'admin', 'broker', 'editor', 'viewer', 'assistant'];
    public const DOMINIO_EQUIPO = '@homedelvalle.mx';
    private const CACHE_LISTA = 'modo_prueba:detenidos';

    private static ?bool $memo = null;

    private static ?bool $memoManuales = null;

    /** true mientras corre un envío manual (una persona lo manda con un botón, a UNA persona). */
    private static bool $enManual = false;

    /** Para pruebas o tras cambiar el interruptor en la misma petición. */
    public static function olvidar(): void
    {
        self::$memo = null;
        self::$memoManuales = null;
    }

    /**
     * 2026-12-04: con el modo prueba prendido, ¿salen los correos que una persona manda uno a uno con un botón?
     * (responder a un lead que solo dejó correo, aviso o cuestionario de una visita). Los automáticos siguen detenidos.
     */
    public static function manualesActivos(): bool
    {
        return self::$memoManuales ??= (function () {
            try {
                return ! Schema::hasColumn('site_settings', 'envios_manuales_activos')
                    || (bool) (DB::table('site_settings')->value('envios_manuales_activos') ?? true);
            } catch (\Throwable) {
                return false;
            }
        })();
    }

    /**
     * Corre un envío MANUAL (uno a uno, lo manda una persona). Solo para botones: nunca automatizaciones,
     * recordatorios, nutrición ni envíos masivos.
     */
    public static function manual(callable $enviar): mixed
    {
        $antes = self::$enManual;
        self::$enManual = true;
        try {
            return $enviar();
        } finally {
            self::$enManual = $antes;
        }
    }

    /** ¿Saldría un correo manual a esta dirección? (para decidir si mostrar el botón o "detenido"). */
    public static function permitidoManual(?string $email): bool
    {
        return ! self::activo() || self::manualesActivos() || self::esDelEquipo($email);
    }

    public static function activo(): bool
    {
        return self::$memo ??= self::leer();
    }

    private static function leer(): bool
    {
        try {
            if (! Schema::hasColumn('site_settings', 'envios_externos_activos')) {
                return false;   // sin la columna (antes del migrate) se comporta como antes
            }

            return ! (bool) DB::table('site_settings')->value('envios_externos_activos');
        } catch (\Throwable) {
            return false;
        }
    }

    /** ¿Puede salir un correo a esta dirección ahora? */
    public static function permitido(?string $email): bool
    {
        // Cliente con envíos pausados: no le sale nada, ni manual (2026-12-07)
        if (\App\Models\Client::correoPausado($email)) {
            return false;
        }
        if (! self::activo() || (self::$enManual && self::manualesActivos())) {
            return true;
        }

        return self::esDelEquipo($email);
    }

    public static function esDelEquipo(?string $email): bool
    {
        $e = mb_strtolower(trim((string) $email));
        if ($e === '') {
            return false;
        }
        if (str_ends_with($e, self::DOMINIO_EQUIPO)) {
            return true;
        }
        try {
            return User::whereRaw('LOWER(email) = ?', [$e])->whereIn('role', self::ROLES_EQUIPO)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Para el evento MessageSending: false (= no enviar) si algún destinatario es externo.
     * Un correo mixto (equipo + cliente) se detiene completo: mejor no mandar que mandar a medias.
     */
    public static function filtrarMensaje(Email $message): bool
    {
        $destinos = array_map(fn ($a) => $a->getAddress(), array_merge($message->getTo(), $message->getCc(), $message->getBcc()));
        // Cliente con envíos pausados: se detiene aunque el modo prueba esté apagado o sea manual (2026-12-07)
        $pausados = array_values(array_filter($destinos, fn ($d) => \App\Models\Client::correoPausado($d)));
        if ($pausados) {
            self::registrar(implode(', ', $pausados), (string) $message->getSubject(), 'Cliente con envíos pausados');
            self::marcarDetenido(self::rowId($message), 'Cliente con envíos pausados');

            return false;
        }
        if (! self::activo() || (self::$enManual && self::manualesActivos())) {
            return true;
        }
        $externos = array_values(array_filter($destinos, fn ($d) => ! self::esDelEquipo($d)));
        if ($externos) {
            self::registrar(implode(', ', $externos), (string) $message->getSubject(), 'Laravel Mail');
            self::marcarDetenido(self::rowId($message), 'Modo prueba');

            return false;
        }

        return true;
    }

    /**
     * La fila de «Mensajes» de un correo que el candado no dejó salir queda «detenido» (2026-12-15).
     * Antes quedaba «Fallido» o «En cola» para siempre y parecía un error de envío.
     */
    public static function marcarDetenido(?int $messageRowId, string $motivo): void
    {
        if (! $messageRowId) {
            return;
        }
        try {
            $m = \App\Models\Message::find($messageRowId);
            if ($m && in_array($m->status, ['queued', 'failed', null], true)) {
                $m->update(['status' => 'detenido', 'metadata' => array_merge((array) $m->metadata, ['detenido' => $motivo])]);
            }
        } catch (\Throwable) {
        }
    }

    private static function rowId(Email $message): ?int
    {
        $h = $message->getHeaders()->get('X-Message-Row-Id');

        return $h ? ((int) $h->getBodyAsString() ?: null) : null;
    }

    public static function registrar(string $para, string $asunto, string $via): void
    {
        Log::info("ModoPrueba: correo DETENIDO a {$para} — {$asunto} ({$via})");
        try {
            $lista = Cache::get(self::CACHE_LISTA, []);
            array_unshift($lista, ['fecha' => now()->toDateTimeString(), 'para' => $para, 'asunto' => $asunto, 'via' => $via]);
            Cache::put(self::CACHE_LISTA, array_slice($lista, 0, 50), now()->addDays(30));
        } catch (\Throwable) {
            // la caché no debe romper un envío
        }
    }

    /** Últimos correos detenidos (máx. 50, 30 días). */
    public static function detenidos(): array
    {
        try {
            return Cache::get(self::CACHE_LISTA, []);
        } catch (\Throwable) {
            return [];
        }
    }
}
