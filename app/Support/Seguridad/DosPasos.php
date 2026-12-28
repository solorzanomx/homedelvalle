<?php

namespace App\Support\Seguridad;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Verificación en dos pasos del equipo (2026-12-28). Obligatoria para admins (sin ella el CRM solo deja configurarla),
 * opcional para el resto del equipo. Los clientes del Portal nunca la tienen. Dispositivo de confianza 90 días.
 * Dos métodos: 'correo' (lo más sencillo: un código de 6 dígitos al correo, vence en 10 min) o 'app' (TOTP con
 * Google/Microsoft Authenticator, más seguro, con códigos de respaldo).
 */
class DosPasos
{
    public const ROLES_OBLIGATORIA = ['admin', 'super_admin'];

    public const DIAS_CONFIANZA = 90;

    public const MINUTOS_CODIGO_CORREO = 10;

    public static function activa(User $u): bool
    {
        return $u->two_factor_confirmed_at !== null && (self::porCorreo($u) || filled($u->two_factor_secret));
    }

    public static function porCorreo(User $u): bool
    {
        return $u->two_factor_metodo === 'correo';
    }

    /** Manda un código de 6 dígitos al correo de la persona. Devuelve lo que se guarda en la sesión (solo la huella). */
    public static function mandarCodigoCorreo(User $u): array
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $min = self::MINUTOS_CODIGO_CORREO;
        $html = '<p>Hola, ' . e($u->name) . '.</p><p>Tu código para entrar al CRM de Home del Valle es:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;margin:16px 0;">' . $codigo . '</p>'
            . '<p>Vence en ' . $min . ' minutos. Si no intentaste entrar tú, no lo compartas con nadie y cambia tu contraseña.</p>';
        app(\App\Services\EmailService::class)->send($u->email, 'Tu código para entrar: ' . $codigo, $html, $u->name,
            'Tu código para entrar al CRM de Home del Valle es ' . $codigo . '. Vence en ' . $min . ' minutos.');

        return ['codigo' => self::huella($codigo), 'expira' => now()->addMinutes($min)->timestamp];
    }

    public static function codigoCorreoValido(?array $guardado, string $codigo): bool
    {
        $codigo = preg_replace('/\D/', '', $codigo);

        return $guardado && strlen($codigo) === 6 && ($guardado['expira'] ?? 0) > time()
            && hash_equals((string) ($guardado['codigo'] ?? ''), self::huella($codigo));
    }

    public static function activarCorreo(User $u): void
    {
        $u->forceFill(['two_factor_metodo' => 'correo', 'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => now(), 'two_factor_ultimo_paso' => null])->save();
    }

    public static function obligatoria(User $u): bool
    {
        return in_array($u->role, self::ROLES_OBLIGATORIA, true);
    }

    public static function esEquipo(User $u): bool
    {
        return $u->role !== 'client';
    }

    /** Valida un código (correo, app o respaldo) y lo consume. Devuelve 'correo', 'app', 'respaldo' o null. */
    public static function comprobar(User $u, string $codigo, ?array $codigoCorreo = null): ?string
    {
        if (! self::activa($u)) {
            return null;
        }
        if (self::porCorreo($u)) {
            return self::codigoCorreoValido($codigoCorreo, $codigo) ? 'correo' : null;
        }
        if ($paso = Totp::verificar($u->two_factor_secret, $codigo, $u->two_factor_ultimo_paso)) {
            $u->forceFill(['two_factor_ultimo_paso' => $paso])->save();

            return 'app';
        }

        return self::usarRespaldo($u, $codigo) ? 'respaldo' : null;
    }

    /** 8 códigos de respaldo de un solo uso. Se guardan solo sus huellas; se muestran una vez. */
    public static function nuevosRespaldos(User $u): array
    {
        $codigos = collect(range(1, 8))->map(fn () => strtoupper(Str::random(4) . '-' . Str::random(4)))->all();
        $u->forceFill(['two_factor_recovery_codes' => json_encode(array_map([self::class, 'huella'], $codigos))])->save();

        return $codigos;
    }

    public static function respaldosRestantes(User $u): int
    {
        return count(json_decode($u->two_factor_recovery_codes ?: '[]', true) ?: []);
    }

    private static function usarRespaldo(User $u, string $codigo): bool
    {
        $codigo = strtoupper(trim($codigo));
        if (! preg_match('/^[A-Z0-9]{4}-?[A-Z0-9]{4}$/', $codigo)) {
            return false;
        }
        $codigo = substr($codigo, 0, 4) . '-' . substr($codigo, -4);
        $lista = json_decode($u->two_factor_recovery_codes ?: '[]', true) ?: [];
        $h = self::huella($codigo);
        foreach ($lista as $i => $guardada) {
            if (hash_equals($guardada, $h)) {
                unset($lista[$i]);
                $u->forceFill(['two_factor_recovery_codes' => json_encode(array_values($lista))])->save();

                return true;
            }
        }

        return false;
    }

    private static function huella(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, config('app.key'));
    }

    public static function activar(User $u, string $secreto, int $paso): array
    {
        $u->forceFill(['two_factor_metodo' => 'app', 'two_factor_secret' => $secreto, 'two_factor_confirmed_at' => now(), 'two_factor_ultimo_paso' => $paso])->save();

        return self::nuevosRespaldos($u);
    }

    public static function quitar(User $u): void
    {
        $u->forceFill(['two_factor_metodo' => null, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_ultimo_paso' => null])->save();
    }

    // ── Dispositivo de confianza (cookie firmada; cambiar el secreto la invalida) ──

    private static function cookie(User $u): string
    {
        return 'hdv_2p_' . $u->id;
    }

    private static function firma(User $u, int $hasta): string
    {
        // cambiar o quitar la verificación invalida los dispositivos de confianza
        $llave = $u->two_factor_secret ?: ($u->two_factor_metodo . '|' . $u->two_factor_confirmed_at?->timestamp);

        return hash_hmac('sha256', $u->id . '|' . $hasta . '|' . $llave, config('app.key'));
    }

    public static function confiable(Request $r, User $u): bool
    {
        $v = (string) $r->cookie(self::cookie($u));
        if (! self::activa($u) || ! str_contains($v, '|')) {
            return false;
        }
        [$hasta, $firma] = explode('|', $v, 2);

        return (int) $hasta > time() && hash_equals(self::firma($u, (int) $hasta), $firma);
    }

    public static function recordarDispositivo(User $u): void
    {
        $hasta = now()->addDays(self::DIAS_CONFIANZA)->timestamp;
        Cookie::queue(self::cookie($u), $hasta . '|' . self::firma($u, $hasta), self::DIAS_CONFIANZA * 1440, null, null, null, true, false, 'lax');
    }
}
