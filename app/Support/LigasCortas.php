<?php

namespace App\Support;

use App\Models\LigaCorta;
use App\Services\InteresadosService;
use Illuminate\Support\Str;

/**
 * Ligas cortas con nuestro dominio (2026-12-17, docs/funcionalidades/ligas-cortas.md). Alejandro: «¿podemos acortar estos
 * links como en bit.ly?» (https://homedelvalle.mx/guias/documentos-sucesion?l=360&signature=…).
 * Propias y no bit.ly: son ligas PERSONALES (id del lead + firma) y no deben pasar por un tercero; además en WhatsApp se ve
 * nuestro dominio. La liga corta solo redirige: la firma, la caducidad y el registro de apertura siguen en la liga larga.
 * Solo se acortan ligas de nuestro sitio. Si la tabla no existe (bases mínimas de pruebas), se devuelve la larga.
 */
class LigasCortas
{
    private const ALFABETO = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin 0/O, 1/l/I

    public static function para(string $url): string
    {
        $publica = rtrim((string) config('app.url'), '/');
        if (! str_starts_with($url, $publica . '/')) {
            return $url;   // solo las nuestras
        }

        return rescue(function () use ($url) {
            $hash = hash('sha256', $url);
            $liga = LigaCorta::where('hash', $hash)->first() ?? LigaCorta::create(['codigo' => self::codigoNuevo(), 'hash' => $hash, 'destino' => $url]);

            return InteresadosService::urlPublica('/l/' . $liga->codigo);
        }, $url, false);
    }

    /** A dónde lleva el código (y cuenta el clic); null si no existe. */
    public static function abrir(string $codigo): ?string
    {
        $liga = LigaCorta::where('codigo', $codigo)->first();
        if (! $liga) {
            return null;
        }
        $liga->increment('clics', 1, ['ultimo_clic_at' => now()]);

        return $liga->destino;
    }

    private static function codigoNuevo(): string
    {
        do {
            $c = '';
            for ($i = 0; $i < 7; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (LigaCorta::where('codigo', $c)->exists());

        return $c;
    }
}
