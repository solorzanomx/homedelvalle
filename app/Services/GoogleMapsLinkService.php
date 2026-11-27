<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Liga de Google Maps → ubicación de la propiedad (2026-11-27).
 *
 * El broker copia la liga de Google Maps (la del botón "Compartir" — maps.app.goo.gl/… — o la de la
 * barra del navegador) y el CRM saca de ahí:
 *   - coordenadas exactas (para el mapa de la propiedad),
 *   - dirección, colonia y C.P. (texto del lugar que trae la liga; lo que falte, por geocodificación inversa).
 *
 * SEGURIDAD: solo se siguen redirecciones hacia hosts de Google (lista cerrada) — nunca se descarga
 * una URL arbitraria que pegue alguien (SSRF). Ver docs/funcionalidades/cliente-propietario-y-mapa.md.
 */
class GoogleMapsLinkService
{
    private const HOSTS_CORTOS = ['maps.app.goo.gl', 'goo.gl'];
    private const USER_AGENT = 'HomeDelValleCRM/1.0 (ubicacion de propiedades)';

    /** ¿Es una liga de Google Maps (corta o larga)? */
    public static function esLigaValida(?string $url): bool
    {
        $host = self::host($url);
        if (!$host) return false;
        if (in_array($host, self::HOSTS_CORTOS, true)) {
            return $host !== 'goo.gl' || str_starts_with((string) parse_url($url, PHP_URL_PATH), '/maps');
        }
        return self::esHostGoogle($host);
    }

    /**
     * @return array{lat: ?float, lng: ?float, address: ?string, colony: ?string, zipcode: ?string, city: ?string, url: string}|null
     */
    public function resolver(string $url): ?array
    {
        $url = trim($url);
        if (!self::esLigaValida($url)) {
            return null;
        }

        $larga = in_array(self::host($url), self::HOSTS_CORTOS, true) ? $this->expandir($url) : $url;
        if (!$larga) {
            return null;
        }

        $datos = self::parsear($larga);
        if ($datos['lat'] === null && $datos['address'] === null) {
            return null;
        }

        // Lo que la liga no trajo (colonia, C.P.), por geocodificación inversa
        if ($datos['lat'] !== null && (!$datos['colony'] || !$datos['zipcode'] || !$datos['address'])) {
            $inv = $this->inversa($datos['lat'], $datos['lng']);
            foreach (['address', 'colony', 'zipcode', 'city'] as $k) {
                $datos[$k] = $datos[$k] ?: ($inv[$k] ?? null);
            }
        }

        $datos['url'] = $url;
        return $datos;
    }

    /**
     * Saca coordenadas y texto del lugar de una liga larga, sin red.
     * Prioridad de coordenadas: !3d…!4d… (el pin del lugar) > q=/query=/ll= > @lat,lng (centro de la vista).
     */
    public static function parsear(string $url): array
    {
        $url = rawurldecode(str_replace('+', ' ', $url));
        $lat = $lng = null;

        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $url, $m)) {
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        } elseif (preg_match('/[?&](?:q|query|ll|center|destination)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/', $url, $m)) {
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        } elseif (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) {
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        }
        if ($lat !== null && (abs($lat) > 90 || abs($lng) > 180)) {
            $lat = $lng = null;
        }

        // Texto del lugar: /maps/place/<texto>/… o ?q=<texto>
        $texto = null;
        if (preg_match('#/maps/place/([^/@?]+)#', $url, $m)) {
            $texto = $m[1];
        } elseif (preg_match('/[?&](?:q|query)=([^&]+)/', $url, $m) && !preg_match('/^-?\d+\.\d+,\s*-?\d+\.\d+$/', $m[1])) {
            $texto = $m[1];
        }

        return ['lat' => $lat, 'lng' => $lng] + self::partesDireccion($texto);
    }

    /**
     * "Enrique Rébsamen 544, Narvarte Poniente, Benito Juárez, 03020 Ciudad de México, CDMX"
     *   → address "Enrique Rébsamen 544", colony "Narvarte Poniente", zipcode "03020", city "CDMX".
     * Si el texto es un nombre de negocio sin número ni coma, no se usa como dirección.
     */
    public static function partesDireccion(?string $texto): array
    {
        $vacio = ['address' => null, 'colony' => null, 'zipcode' => null, 'city' => null];
        $texto = trim((string) $texto);
        if ($texto === '') return $vacio;

        $partes = array_values(array_filter(array_map('trim', explode(',', $texto)), fn ($p) => $p !== ''));
        $cp = null;
        $idxCp = null;
        foreach ($partes as $i => $p) {
            if (preg_match('/\b(\d{5})\b/', $p, $m)) {
                $cp = $m[1];
                $idxCp = $i;
            }
        }

        $primera = $partes[0] ?? null;
        $address = ($primera && preg_match('/\d/', $primera) && $idxCp !== 0) ? $primera : null;
        $colony = (count($partes) > 2 && $idxCp !== 1) ? ($partes[1] ?? null) : null;
        if ($colony && preg_match('/^(col\.?|colonia)\s+/i', $colony)) {
            $colony = trim(preg_replace('/^(col\.?|colonia)\s+/i', '', $colony));
        }
        $ultima = mb_strtoupper(end($partes) ?: '');
        $city = (str_contains($ultima, 'CDMX') || str_contains($ultima, 'CIUDAD DE M')) ? 'CDMX' : null;

        return ['address' => $address, 'colony' => $colony, 'zipcode' => $cp, 'city' => $city];
    }

    /** Sigue las redirecciones de una liga corta (máx. 5 saltos, solo hosts de Google). */
    private function expandir(string $url): ?string
    {
        for ($i = 0; $i < 5; $i++) {
            try {
                $resp = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                    ->withoutRedirecting()->timeout(10)->get($url);
            } catch (\Throwable $e) {
                report($e);
                return null;
            }
            $loc = $resp->header('Location');
            if (!$resp->redirect() || !$loc) {
                return null;
            }
            if (str_starts_with($loc, '/')) {
                $loc = 'https://' . self::host($url) . $loc;
            }
            $host = self::host($loc);
            if (!$host || !(self::esHostGoogle($host) || in_array($host, self::HOSTS_CORTOS, true))) {
                return null;
            }
            if (self::esHostGoogle($host)) {
                return $loc;
            }
            $url = $loc;
        }
        return null;
    }

    /** Geocodificación inversa: Google si hay llave y responde; si no, OpenStreetMap (Nominatim). */
    private function inversa(float $lat, float $lng): array
    {
        $key = config('services.google_maps.key');
        if ($key) {
            try {
                $r = Http::timeout(10)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'latlng' => "{$lat},{$lng}", 'language' => 'es', 'key' => $key,
                ])->json();
                if (($r['status'] ?? null) === 'OK' && !empty($r['results'][0]['address_components'])) {
                    $c = collect($r['results'][0]['address_components']);
                    $tipo = fn (string $t) => $c->first(fn ($x) => in_array($t, $x['types'] ?? [], true))['long_name'] ?? null;
                    $calle = trim(($tipo('route') ?? '') . ' ' . ($tipo('street_number') ?? ''));
                    return [
                        'address' => $calle !== '' ? $calle : null,
                        'colony'  => $tipo('sublocality_level_1') ?? $tipo('neighborhood') ?? $tipo('sublocality'),
                        'zipcode' => $tipo('postal_code'),
                        'city'    => 'CDMX',
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        try {
            $r = Http::withHeaders(['User-Agent' => self::USER_AGENT])->timeout(10)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $lat, 'lon' => $lng, 'format' => 'jsonv2', 'accept-language' => 'es', 'zoom' => 18,
                ])->json();
            $a = $r['address'] ?? [];
            $calle = trim(($a['road'] ?? '') . ' ' . ($a['house_number'] ?? ''));
            return [
                'address' => $calle !== '' ? $calle : null,
                'colony'  => $a['suburb'] ?? $a['neighbourhood'] ?? $a['quarter'] ?? null,
                'zipcode' => $a['postcode'] ?? null,
                'city'    => 'CDMX',
            ];
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
    }

    private static function host(?string $url): ?string
    {
        if (!$url || !preg_match('#^https?://#i', trim($url))) return null;
        $h = parse_url(trim($url), PHP_URL_HOST);
        return $h ? strtolower($h) : null;
    }

    /** google.com, www.google.com.mx, maps.google.com… (no "google.com.evil.io"). */
    private static function esHostGoogle(string $host): bool
    {
        return (bool) preg_match('/^(?:(?:www|maps)\.)?google\.(?:com|com\.mx|mx)$/', $host);
    }

    /** URL de mapa embebible (sin llave). */
    public static function embed(float $lat, float $lng): string
    {
        return "https://maps.google.com/maps?q={$lat},{$lng}&z=17&output=embed";
    }
}
