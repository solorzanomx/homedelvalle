<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Mapa de "zona aproximada" para la ficha técnica a constructoras (versión sin número exterior).
 *
 * - Mosaicos de OpenStreetMap (no requiere llave), unidos con GD, con el crédito obligatorio
 *   "© OpenStreetMap". Política de uso de OSM: User-Agent propio y caché local de mosaicos —
 *   cada mosaico se descarga una sola vez (storage/app/map-tiles).
 * - Círculo de ~1–2 manzanas (radio 130 m) que NO está centrado en el predio: el centro se
 *   desplaza 35–65 m en una dirección fija por propiedad (semilla = id), para que el centro no
 *   delate la ubicación. El predio siempre queda dentro (desplazamiento ≤ la mitad del radio).
 */
class ZonaMapaService
{
    public const ZOOM = 17;        // se distinguen calles y manzanas
    public const ANCHO = 1000;
    public const ALTO = 420;
    public const RADIO_M = 130;    // ~1–2 manzanas de Narvarte/Del Valle (pedido de Alejandro 2026-11-27)
    private const TILE_URL = 'https://tile.openstreetmap.org/%d/%d/%d.png';
    private const USER_AGENT = 'HomeDelValleCRM/1.0 (fichas tecnicas de predios)';

    /** Ruta absoluta al PNG (cacheado por coordenadas + semilla), o null si no se pudo armar. */
    public function png(float $lat, float $lng, int $semilla): ?string
    {
        $dir = storage_path('app/fichas-tecnicas/mapas');
        File::ensureDirectoryExists($dir);
        $file = $dir . '/' . md5(implode('|', [round($lat, 6), round($lng, 6), $semilla, self::ZOOM, self::RADIO_M, self::ANCHO])) . '.png';
        if (is_file($file)) {
            return $file;
        }

        try {
            [$cLat, $cLng] = self::centroDesplazado($lat, $lng, $semilla);
            $img = $this->componer($cLat, $cLng);
            if (!$img) return null;

            // Círculo de zona
            $mpp = self::metrosPorPixel($cLat, self::ZOOM);
            $r = (int) round(self::RADIO_M / $mpp);
            $cx = intdiv(self::ANCHO, 2);
            $cy = intdiv(self::ALTO, 2);
            imagealphablending($img, true);
            $relleno = imagecolorallocatealpha($img, 37, 99, 235, 100);   // azul de marca, ~20% opaco
            $borde   = imagecolorallocatealpha($img, 30, 27, 75, 20);     // navy
            imagefilledellipse($img, $cx, $cy, $r * 2, $r * 2, $relleno);
            imagesetthickness($img, 3);
            imagearc($img, $cx, $cy, $r * 2, $r * 2, 0, 360, $borde);
            imagearc($img, $cx, $cy, $r * 2 + 1, $r * 2 + 1, 0, 360, $borde);

            // Crédito obligatorio de OpenStreetMap
            $txt = '© OpenStreetMap contributors';
            $blanco = imagecolorallocatealpha($img, 255, 255, 255, 30);
            $gris = imagecolorallocate($img, 70, 70, 70);
            $w = imagefontwidth(2) * strlen($txt) + 8;
            imagefilledrectangle($img, self::ANCHO - $w, self::ALTO - 16, self::ANCHO, self::ALTO, $blanco);
            imagestring($img, 2, self::ANCHO - $w + 4, self::ALTO - 15, $txt, $gris);

            imagepng($img, $file, 6);
            imagedestroy($img);

            return $file;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Centro del círculo desplazado del predio: 35–65 m en un ángulo derivado de la semilla.
     * Siempre ≤ la mitad del radio, así que el predio queda dentro con holgura.
     */
    public static function centroDesplazado(float $lat, float $lng, int $semilla): array
    {
        $h = crc32('zona-' . $semilla);
        $angulo = deg2rad($h % 360);
        $dist = 35 + ($h >> 9) % 31; // 35–65 m
        $dLat = ($dist * cos($angulo)) / 111_320;
        $dLng = ($dist * sin($angulo)) / (111_320 * cos(deg2rad($lat)));
        return [$lat + $dLat, $lng + $dLng];
    }

    public static function metrosPorPixel(float $lat, int $zoom): float
    {
        return 156543.03392 * cos(deg2rad($lat)) / (2 ** $zoom);
    }

    /** Distancia en metros (haversine) — para el test de "el predio queda dentro del círculo". */
    public static function distancia(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R = 6_371_000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $R * asin(min(1, sqrt($a)));
    }

    /** Une los mosaicos necesarios alrededor de (lat, lng) en una imagen ANCHO×ALTO centrada ahí. */
    private function componer(float $lat, float $lng)
    {
        $n = 2 ** self::ZOOM;
        // Coordenadas en píxeles "mundo" del centro
        $px = ($lng + 180) / 360 * $n * 256;
        $latRad = deg2rad($lat);
        $py = (1 - log(tan($latRad) + 1 / cos($latRad)) / M_PI) / 2 * $n * 256;

        $x0 = $px - self::ANCHO / 2;
        $y0 = $py - self::ALTO / 2;
        $tx0 = (int) floor($x0 / 256);
        $ty0 = (int) floor($y0 / 256);
        $tx1 = (int) floor(($x0 + self::ANCHO) / 256);
        $ty1 = (int) floor(($y0 + self::ALTO) / 256);

        $img = imagecreatetruecolor(self::ANCHO, self::ALTO);
        imagefill($img, 0, 0, imagecolorallocate($img, 242, 239, 233));

        for ($tx = $tx0; $tx <= $tx1; $tx++) {
            for ($ty = $ty0; $ty <= $ty1; $ty++) {
                $tile = $this->tile($tx, $ty);
                if (!$tile) return null;
                $t = @imagecreatefromstring($tile);
                if (!$t) return null;
                imagecopy($img, $t, (int) round($tx * 256 - $x0), (int) round($ty * 256 - $y0), 0, 0, 256, 256);
                imagedestroy($t);
            }
        }

        return $img;
    }

    private function tile(int $x, int $y): ?string
    {
        $z = self::ZOOM;
        $cache = storage_path("app/map-tiles/{$z}/{$x}/{$y}.png");
        if (is_file($cache)) {
            return file_get_contents($cache);
        }
        $resp = Http::withHeaders(['User-Agent' => self::USER_AGENT])->timeout(20)->get(sprintf(self::TILE_URL, $z, $x, $y));
        if (!$resp->successful()) {
            return null;
        }
        File::ensureDirectoryExists(dirname($cache));
        file_put_contents($cache, $resp->body());
        return $resp->body();
    }
}
