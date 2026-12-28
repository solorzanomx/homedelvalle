<?php

namespace App\Support\Seguridad;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Verificación en dos pasos del equipo (2026-12-28). Obligatoria para admins (sin ella el CRM solo deja configurarla),
 * opcional para el resto del equipo. Los clientes del Portal nunca la tienen. Dispositivo de confianza 30 días.
 */
class DosPasos
{
    public const ROLES_OBLIGATORIA = ['admin', 'super_admin'];

    public const DIAS_CONFIANZA = 30;

    public static function activa(User $u): bool
    {
        return $u->two_factor_confirmed_at !== null && filled($u->two_factor_secret);
    }

    public static function obligatoria(User $u): bool
    {
        return in_array($u->role, self::ROLES_OBLIGATORIA, true);
    }

    public static function esEquipo(User $u): bool
    {
        return $u->role !== 'client';
    }

    /** Valida un código de la app (o de respaldo) y lo consume. Devuelve 'app', 'respaldo' o null. */
    public static function comprobar(User $u, string $codigo): ?string
    {
        if (! self::activa($u)) {
            return null;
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
        $u->forceFill(['two_factor_secret' => $secreto, 'two_factor_confirmed_at' => now(), 'two_factor_ultimo_paso' => $paso])->save();

        return self::nuevosRespaldos($u);
    }

    public static function quitar(User $u): void
    {
        $u->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_ultimo_paso' => null])->save();
    }

    // ── Dispositivo de confianza (cookie firmada; cambiar el secreto la invalida) ──

    private static function cookie(User $u): string
    {
        return 'hdv_2p_' . $u->id;
    }

    private static function firma(User $u, int $hasta): string
    {
        return hash_hmac('sha256', $u->id . '|' . $hasta . '|' . $u->two_factor_secret, config('app.key'));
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
