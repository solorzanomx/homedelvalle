<?php

namespace App\Support\Seguridad;

use App\Models\Acceso;
use App\Models\User;
use App\Services\EmailService;
use App\Support\AvisosPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Registro de accesos del equipo y alertas (2026-12-28, docs/funcionalidades/seguridad-accesos.md):
 * entrada desde un dispositivo nuevo, muchos intentos fallidos, alguien que gana rol de admin o el rol 'user'
 * (que solo nacía del registro público del incidente de julio) y verificación en dos pasos quitada.
 * Avisa al celular (AvisosPush 'seguridad') y por correo a los admins (son del equipo: el modo prueba lo deja pasar).
 */
class Accesos
{
    public const FALLIDOS_POR_CORREO = 5;   // en 15 minutos

    public const FALLIDOS_POR_IP = 10;      // en 15 minutos

    public static function dispositivo(Request $r): string
    {
        $id = (string) $r->cookie('hdv_disp');
        if (strlen($id) < 32) {
            $id = Str::random(40);
            Cookie::queue('hdv_disp', $id, 60 * 24 * 730, null, null, null, true, false, 'lax');
        }

        return hash('sha256', $id);
    }

    public static function registrar(Request $r, ?User $u, ?string $email, string $resultado): Acceso
    {
        $disp = self::dispositivo($r);
        $nuevo = false;
        if ($u && $resultado === 'ok') {
            $yaEntro = Acceso::where('user_id', $u->id)->where('resultado', 'ok');
            // la primera vez que alguien entra después de instalar esto no es "nuevo": no hay contra qué comparar
            $nuevo = (clone $yaEntro)->exists() && ! (clone $yaEntro)->where('dispositivo', $disp)->exists();
        }
        $a = Acceso::create([
            'user_id' => $u?->id,
            'email' => $email ? Str::lower(Str::limit($email, 150, '')) : $u?->email,
            'resultado' => $resultado,
            'ip' => $r->ip(),
            'pais' => Str::limit((string) $r->header('CF-IPCountry'), 5, '') ?: null,
            'navegador' => self::navegador((string) $r->userAgent()),
            'dispositivo' => $disp,
            'dispositivo_nuevo' => $nuevo,
            'created_at' => now(),
        ]);

        if ($nuevo) {
            self::alertar('Entrada desde un dispositivo nuevo',
                ($u->full_name ?? $u->name) . ' entró desde ' . $a->navegador . ($a->pais ? ' (' . $a->pais . ')' : '') . '. Si no fue esa persona, cámbiale la contraseña.',
                $u);
        }
        if ($resultado !== 'ok') {
            self::revisarFallidos($r, $email);
        }

        return $a;
    }

    private static function revisarFallidos(Request $r, ?string $email): void
    {
        $desde = now()->subMinutes(15);
        $email = $email ? Str::lower($email) : null;
        $porCorreo = $email ? Acceso::where('email', $email)->where('resultado', '!=', 'ok')->where('created_at', '>=', $desde)->count() : 0;
        $porIp = Acceso::where('ip', $r->ip())->where('resultado', '!=', 'ok')->where('created_at', '>=', $desde)->count();

        if ($email && $porCorreo >= self::FALLIDOS_POR_CORREO && Cache::add('seg:fallidos:' . $email, 1, 3600)) {
            self::alertar('Intentos fallidos de entrar', $porCorreo . ' intentos fallidos con ' . $email . ' en 15 minutos (IP ' . $r->ip() . ').');
        } elseif ($porIp >= self::FALLIDOS_POR_IP && Cache::add('seg:fallidos-ip:' . $r->ip(), 1, 3600)) {
            self::alertar('Intentos fallidos de entrar', $porIp . ' intentos fallidos desde la IP ' . $r->ip() . ' en 15 minutos.');
        }
    }

    /** Altas y cambios de rol sensibles (lo llama User::saved). */
    public static function vigilarUsuario(User $u): void
    {
        $rolNuevo = $u->wasRecentlyCreated || $u->wasChanged('role');
        if ($rolNuevo && in_array($u->role, DosPasos::ROLES_OBLIGATORIA, true)) {
            self::alertar('Nuevo administrador', ($u->full_name ?? $u->name) . ' (' . $u->email . ') ahora es administrador. Si no lo diste de alta tú, revísalo ya.');
        }
        if ($rolNuevo && $u->role === 'user') {
            self::alertar('Cuenta sospechosa', 'Apareció una cuenta con rol "user" (' . $u->email . '): ese rol solo nacía del registro público cerrado en julio.');
        }
        if ($u->wasChanged('two_factor_confirmed_at') && $u->two_factor_confirmed_at === null && ! $u->wasRecentlyCreated) {
            self::alertar('Se quitó la verificación en dos pasos', 'La cuenta de ' . ($u->full_name ?? $u->name) . ' ya no pide el código del celular.', $u);
        }
    }

    public static function alertar(string $titulo, string $texto, ?User $tambien = null, ?string $url = null): void
    {
        try {
            $admins = User::whereIn('role', DosPasos::ROLES_OBLIGATORIA)->where('is_active', true)->get();
            $todos = $admins->push($tambien)->filter()->unique('id');
            $url ??= route('admin.seguridad.accesos');
            AvisosPush::enviar($todos, 'seguridad', '🛡 ' . $titulo, $texto, $url);
            if (app()->runningUnitTests()) {
                return;
            }
            $html = '<p>' . e($texto) . '</p><p><a href="' . e($url) . '">Ver en el CRM</a></p>';
            foreach ($todos as $u) {
                if ($u->email) {
                    app(EmailService::class)->send($u->email, 'Seguridad: ' . $titulo, $html, $u->name, $texto);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Accesos::alertar: ' . $e->getMessage());
        }
    }

    public static function navegador(string $ua): string
    {
        $sis = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Otro',
        };
        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            $ua === '' => 'sin navegador',
            default => 'otro navegador',
        };

        return $sis . ' · ' . $nav;
    }
}
