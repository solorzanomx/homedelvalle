<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Sugerir accesos cercanos" del Perfil técnico (2026-11-29): Metro, Metrobús, avenidas principales y comercio
 * alrededor del predio, desde OpenStreetMap (Overpass, sin llave). Devuelve un texto SUGERIDO que el broker revisa
 * y guarda en "Ubicación y entorno"; nunca escribe solo en la ficha. docs/funcionalidades/ficha-tecnica-constructoras.md
 *
 * Minutos a pie redondeados a bloques de 5 (y "menos de 5"): con minutos exactos a varios puntos se podría
 * triangular el predio cuando la ficha va sin número exterior.
 */
class AccesosCercanosService
{
    // El servidor principal se satura a ratos (2026-11-29: 20 s o timeout); se prueban espejos en orden.
    public const ENDPOINTS = [
        'https://overpass-api.de/api/interpreter',
        'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
        'https://overpass.private.coffee/api/interpreter',
    ];
    private const RADIO_TRANSPORTE = 1300;   // m en línea recta (~20 min a pie)
    private const RADIO_VIALIDAD = 450;
    private const RADIO_COMERCIO = 1000;
    private const M_POR_MIN = 80;            // caminando
    private const FACTOR_CALLES = 1.3;       // la calle real es más larga que la línea recta

    /** @return array{lat: float, lng: float}|null */
    public static function coordenadas(Property $p): ?array
    {
        if ($p->latitude && $p->longitude) {
            return ['lat' => (float) $p->latitude, 'lng' => (float) $p->longitude];
        }
        $mapa = $p->developmentProfile?->seduvi_data['ficha']['mapa'] ?? $p->developmentProfile?->seduvi_data['mapa'] ?? null;
        if ($mapa && preg_match('/q=(-?\d+\.\d+),(-?\d+\.\d+)/', (string) $mapa, $m)) {
            return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
        }

        return null;
    }

    /** ['metro'=>[], 'metrobus'=>[], 'vialidades'=>[], 'comercio'=>[], 'texto'=>string] o null si no se pudo consultar. */
    public function sugerir(float $lat, float $lng): ?array
    {
        $clave = 'accesos:' . round($lat, 4) . ',' . round($lng, 4);

        return Cache::remember($clave, now()->addDays(30), function () use ($lat, $lng) {
            $json = $this->consultar($lat, $lng);

            return $json ? $this->interpretar($json, $lat, $lng) : null;
        });   // un fallo (null) no se queda en caché: Laravel lo toma como "no hay" y reintenta
    }

    private function consultar(float $lat, float $lng): ?array
    {
        $p = $lat . ',' . $lng;
        $t = self::RADIO_TRANSPORTE;
        $v = self::RADIO_VIALIDAD;
        $c = self::RADIO_COMERCIO;
        $q = "[out:json][timeout:25];"
            . "(nwr(around:$t,$p)[railway=station][station=subway];nwr(around:$t,$p)[railway=station][subway=yes];nwr(around:$t,$p)[public_transport=station][network~\"Metro\",i];)->.metro;"
            . "rel(around:$t,$p)[route=bus][network~\"Metrob\",i]->.mbr;node(r.mbr)(around:$t,$p)[name]->.mbs;"
            . "way(around:$v,$p)[highway~\"^(trunk|primary|secondary)$\"][name]->.vias;"
            . "nwr(around:$c,$p)[shop~\"^(supermarket|mall|department_store)$\"][name]->.com;"
            . ".metro out center tags;.mbs out tags center;.mbr out tags;.vias out geom tags;.com out center tags;";
        foreach (self::ENDPOINTS as $url) {
            try {
                $r = Http::timeout(20)->withUserAgent('HomeDelValle-CRM/1.0 (ficha tecnica)')->asForm()->post($url, ['data' => $q]);
                if ($r->successful() && is_array($r->json('elements'))) {
                    return $r->json();
                }
            } catch (\Throwable) {
                // siguiente espejo
            }
        }

        return null;
    }

    public function interpretar(array $json, float $lat, float $lng): array
    {
        $metro = $metrobus = $vias = $comercio = [];
        $lineasMb = [];

        foreach ($json['elements'] ?? [] as $e) {
            $t = $e['tags'] ?? [];
            $name = trim((string) ($t['name'] ?? ''));
            if ($e['type'] === 'relation') {   // líneas de Metrobús que pasan cerca
                if (preg_match('/L[ií]nea\s*(\d+)|^L?(\d+)$/iu', ($t['name'] ?? '') . ' ' . ($t['ref'] ?? ''), $m)) {
                    $lineasMb[] = $m[1] ?: $m[2];
                }
                continue;
            }
            if ($name === '') {
                continue;
            }
            $d = $this->distancia($e, $lat, $lng);
            if ($d === null) {
                continue;
            }

            if (($e['type'] ?? '') === 'way' && isset($t['highway'])) {
                $n = self::nombreVia($name, $t['ref'] ?? null);
                $vias[$n] = min($vias[$n] ?? INF, $d);
            } elseif (isset($t['shop'])) {
                $n = self::nombreComercio($name);
                $comercio[$n] = min($comercio[$n] ?? INF, $d);
            } elseif (($t['highway'] ?? '') === 'bus_stop' || ($t['public_transport'] ?? '') === 'platform' || ($t['public_transport'] ?? '') === 'stop_position') {
                $n = self::nombreEstacion($name);
                $metrobus[$n] = min($metrobus[$n] ?? INF, $d);
            } else {
                $n = self::nombreEstacion($name);
                $metro[$n] = min($metro[$n] ?? INF, $d);
            }
        }
        // "Etiopía/Plaza de la Transparencia" y "Etiopía" son la misma estación: se queda el nombre largo
        foreach ([&$metro, &$metrobus] as &$lista) {
            foreach (array_keys($lista) as $a) {
                foreach (array_keys($lista) as $b) {
                    if ($a !== $b && isset($lista[$a], $lista[$b]) && Str::lower(trim(explode('/', $a)[0])) === Str::lower(trim(explode('/', $b)[0])) && mb_strlen($a) >= mb_strlen($b)) {
                        $lista[$a] = min($lista[$a], $lista[$b]);
                        unset($lista[$b]);
                    }
                }
            }
        }
        unset($lista);

        $orden = fn (array $a, int $max) => collect($a)->sort()->take($max)
            ->map(fn ($d, $n) => ['nombre' => $n, 'metros' => (int) round($d), 'minutos' => self::minutos($d)])->values()->all();
        $res = [
            // El 2.º Metro solo si queda a ~15 min o menos; uno a 20 min no suma
            'metro' => collect($orden($metro, 2))->filter(fn ($x, $i) => $i === 0 || $x['metros'] <= 1000)->values()->all(),
            'metrobus' => $orden($metrobus, 1),
            'metrobus_lineas' => array_values(array_unique($lineasMb)),
            'vialidades' => $orden($vias, 3),
            'comercio' => $orden($comercio, 3),
        ];
        sort($res['metrobus_lineas'], SORT_NUMERIC);
        $res['texto'] = self::texto($res);

        return $res;
    }

    /** "menos de 5 min", "5 min", "10 min"… (bloques de 5, ver nota de la clase). */
    public static function minutos(float $metrosLineaRecta): string
    {
        $min = $metrosLineaRecta * self::FACTOR_CALLES / self::M_POR_MIN;
        if ($min < 4.5) {
            return 'menos de 5 min';
        }

        return (int) (round($min / 5) * 5) . ' min';
    }

    public static function texto(array $r): string
    {
        $partes = [];
        if ($r['metro']) {
            $m = collect($r['metro'])->map(fn ($x) => 'Metro ' . $x['nombre'] . ' (' . $x['minutos'] . ')')->implode(' y ');
            $partes[] = 'A pie: ' . $m . '.';
        }
        if ($r['metrobus']) {
            $l = $r['metrobus_lineas'] ? ' Línea ' . implode(' y ', $r['metrobus_lineas']) : '';
            $partes[] = 'Metrobús' . $l . ', estación ' . $r['metrobus'][0]['nombre'] . ' (' . $r['metrobus'][0]['minutos'] . ').';
        }
        if ($r['vialidades']) {
            $partes[] = 'Salida rápida a ' . self::lista(array_column($r['vialidades'], 'nombre')) . '.';
        }
        if ($r['comercio']) {
            $partes[] = 'Comercio y servicios cerca: ' . self::lista(array_column($r['comercio'], 'nombre')) . '.';
        }
        if ($partes) {
            $partes[] = 'Tiempos aproximados caminando.';
        }

        return implode(' ', $partes);
    }

    private function distancia(array $e, float $lat, float $lng): ?float
    {
        $puntos = [];
        if (isset($e['geometry'])) {
            $puntos = $e['geometry'];
        } elseif (isset($e['lat'])) {
            $puntos = [['lat' => $e['lat'], 'lon' => $e['lon']]];
        } elseif (isset($e['center'])) {
            $puntos = [$e['center']];
        }
        $min = null;
        foreach ($puntos as $pt) {
            $dy = ($pt['lat'] - $lat) * 111320;
            $dx = ($pt['lon'] - $lng) * 111320 * cos(deg2rad($lat));
            $d = sqrt($dx * $dx + $dy * $dy);
            $min = $min === null ? $d : min($min, $d);
        }

        return $min;
    }

    /** "L7 - Metro Mixcoac", "Mixcoac L12", "Metro Insurgentes Sur" → "Mixcoac" / "Insurgentes Sur". */
    public static function nombreEstacion(string $n): string
    {
        $n = preg_replace('/^L\d+\s*-\s*/iu', '', $n);
        $n = preg_replace('/^(?:(?:Metro|Metrob[uú]s|Estaci[oó]n)\s+)+/iu', '', $n);
        $n = preg_replace('/\s+L\d+$/iu', '', $n);

        return trim($n);
    }

    /** "Calle Holbein" (ref EJE 6 SUR) → "Eje 6 Sur"; "Avenida de los Insurgentes Sur" → "Av. de los Insurgentes Sur". */
    public static function nombreVia(string $n, ?string $ref): string
    {
        if ($ref && preg_match('/^EJE\b/iu', $ref)) {
            $eje = Str::title(Str::lower(preg_split('/[;,]/', $ref)[0]));
            return preg_replace(['/\bPte\.?$/u', '/\bOte\.?$/u'], ['Poniente', 'Oriente'], $eje);
        }

        return preg_replace('/^Avenida\s+/u', 'Av. ', $n);
    }

    /** Cadenas repetidas (Walmart Express, Walmart Supercenter) cuentan como una. */
    public static function nombreComercio(string $n): string
    {
        return trim(preg_replace('/\s+(Express|Supercenter)$/iu', '', $n));
    }

    private static function lista(array $xs): string
    {
        $xs = array_values($xs);

        return count($xs) > 1 ? implode(', ', array_slice($xs, 0, -1)) . ' y ' . end($xs) : ($xs[0] ?? '');
    }
}
