<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Galería de fotos de propiedades (2026-12-03, docs/funcionalidades/galeria-fotos.md).
 *  - calidad(): medida con GD, sin IA (oscura, borrosa, vertical) + huella dHash para detectar repetidas.
 *  - analizarIA(): Haiku 5.5 dice qué espacio es y escribe el texto alternativo (solo si estaba vacío).
 *  - ordenSugerido() / faltan(): el orden que vende y qué espacios faltan, según el tipo de inmueble.
 *  - girar(): 90° o enderezar unos grados (recorta las esquinas vacías).
 */
class FotoInmueble
{
    /** Orden que vende: lo primero que ve el comprador. En casa, la fachada abre; en depto, la sala. */
    private const ORDEN = [
        'casa' => ['fachada', 'sala', 'comedor', 'cocina', 'recamara', 'bano', 'estudio', 'jardin', 'terraza', 'roof', 'vista', 'amenidad', 'estacionamiento', 'lavado', 'pasillo', 'plano', 'otro'],
        'depto' => ['sala', 'vista', 'comedor', 'cocina', 'recamara', 'bano', 'estudio', 'terraza', 'roof', 'jardin', 'amenidad', 'fachada', 'estacionamiento', 'lavado', 'pasillo', 'plano', 'otro'],
        'otro' => ['fachada', 'sala', 'estudio', 'cocina', 'bano', 'terraza', 'roof', 'jardin', 'vista', 'amenidad', 'estacionamiento', 'pasillo', 'lavado', 'comedor', 'recamara', 'plano', 'otro'],
    ];

    /** Espacios que un comprador espera ver, por tipo. */
    private const ESPERADOS = [
        'House' => ['fachada', 'sala', 'cocina', 'recamara', 'bano'],
        'CondoHouse' => ['fachada', 'sala', 'cocina', 'recamara', 'bano'],
        'Apartment' => ['sala', 'cocina', 'recamara', 'bano'],
    ];

    // ── Calidad (GD, sin costo) ────────────────────────────────────────────────────────────────────────────────

    /** @return array{calidad: array, hash: ?string} */
    public static function calidad(PropertyPhoto $foto): array
    {
        $img = self::abrir($foto->path);
        if (! $img) {
            return ['calidad' => [], 'hash' => null];
        }
        $w = imagesx($img);
        $h = imagesy($img);
        // Muestra chica en escala de grises
        $s = imagecreatetruecolor(96, 96);
        imagecopyresampled($s, $img, 0, 0, 0, 0, 96, 96, $w, $h);
        $g = [];
        $suma = 0;
        for ($y = 0; $y < 96; $y++) {
            for ($x = 0; $x < 96; $x++) {
                $c = imagecolorat($s, $x, $y);
                $l = 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);
                $g[$y][$x] = $l;
                $suma += $l;
            }
        }
        $lum = $suma / (96 * 96);
        // Nitidez: varianza del laplaciano (bajo = borrosa)
        $vals = [];
        for ($y = 1; $y < 95; $y++) {
            for ($x = 1; $x < 95; $x++) {
                $vals[] = 4 * $g[$y][$x] - $g[$y - 1][$x] - $g[$y + 1][$x] - $g[$y][$x - 1] - $g[$y][$x + 1];
            }
        }
        $m = array_sum($vals) / count($vals);
        $var = array_sum(array_map(fn ($v) => ($v - $m) ** 2, $vals)) / count($vals);
        imagedestroy($s);

        // Huella dHash 8×8 (fotos casi iguales tienen huellas a ≤ 6 bits)
        $d = imagecreatetruecolor(9, 8);
        imagecopyresampled($d, $img, 0, 0, 0, 0, 9, 8, $w, $h);
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $bits .= self::gris($d, $x, $y) < self::gris($d, $x + 1, $y) ? '1' : '0';
            }
        }
        imagedestroy($d);
        imagedestroy($img);
        $hash = str_pad(base_convert(substr($bits, 0, 32), 2, 16), 8, '0', STR_PAD_LEFT) . str_pad(base_convert(substr($bits, 32), 2, 16), 8, '0', STR_PAD_LEFT);

        return ['calidad' => array_filter([
            'oscura' => $lum < 55,
            'borrosa' => $var < 40,
            'vertical' => $h > $w * 1.1,
            'chica' => max($w, $h) < 900,
            'lum' => (int) round($lum), 'nitidez' => (int) round($var), 'w' => $w, 'h' => $h,
        ], fn ($v) => $v !== false), 'hash' => $hash];
    }

    public static function medir(PropertyPhoto $foto): void
    {
        $r = self::calidad($foto);
        $foto->update(['calidad' => $r['calidad'], 'hash' => $r['hash']]);
    }

    /** ids de fotos que son casi iguales a otra anterior de la misma propiedad. */
    public static function repetidas(Property $p): array
    {
        $fotos = $p->photos()->whereNotNull('hash')->get(['id', 'hash']);
        $rep = [];
        foreach ($fotos as $i => $a) {
            foreach ($fotos->slice(0, $i) as $b) {
                if (! in_array($b->id, $rep, true) && self::distancia($a->hash, $b->hash) <= 6) {
                    $rep[] = $a->id;
                    break;
                }
            }
        }

        return $rep;
    }

    // ── IA: espacio y texto alternativo ────────────────────────────────────────────────────────────────────────

    public static function analizarIA(PropertyPhoto $foto): void
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($foto->path)) {
            return;
        }
        $bytes = $disk->get($foto->path);
        $mime = match (strtolower(pathinfo($foto->path, PATHINFO_EXTENSION))) {
            'webp' => 'image/webp', 'png' => 'image/png', 'gif' => 'image/gif', default => 'image/jpeg',
        };
        $espacios = implode(', ', array_keys(PropertyPhoto::ESPACIOS));
        $prompt = <<<PROMPT
Es una foto de un inmueble en venta o renta en la Ciudad de México. Responde ÚNICAMENTE con un JSON válido:
{"espacio": "uno de: {$espacios}", "descripcion": "texto alternativo en español, máximo 110 caracteres"}
Reglas:
- "espacio": el espacio principal que se ve. Áreas comunes del edificio (gimnasio, alberca, lobby, salón) = "amenidad". Un plano o render de planta = "plano".
- "descripcion": describe lo que se ve de forma concreta y atractiva (ej. "Sala con ventanal amplio y piso de madera"). Sin direcciones, nombres, precios ni adjetivos exagerados.
PROMPT;
        try {
            $raw = (new AnthropicProvider())->completeVision(base64_encode($bytes), $mime, $prompt, null,
                ['_service' => 'propiedades.fotos', 'max_tokens' => 600, 'effort' => 'low']);
            $data = preg_match('/\{.*\}/s', $raw, $m) ? json_decode($m[0], true) : null;
        } catch (\Throwable $e) {
            Log::warning('FotoInmueble: IA', ['foto' => $foto->id, 'error' => $e->getMessage()]);

            return;
        }
        $espacio = is_array($data) && isset(PropertyPhoto::ESPACIOS[$data['espacio'] ?? '']) ? $data['espacio'] : 'otro';
        $desc = is_array($data) ? trim(mb_substr((string) ($data['descripcion'] ?? ''), 0, 160)) : '';
        $foto->update(array_filter([
            'espacio' => $espacio,
            'analizada_at' => now(),
            // Nunca reemplaza lo que el asesor escribió
            'description' => trim((string) $foto->description) === '' && $desc !== '' ? $desc : null,
        ], fn ($v) => $v !== null));
    }

    // ── Orden y faltantes ──────────────────────────────────────────────────────────────────────────────────────

    /** ids en el orden sugerido: por espacio según el tipo; dentro de cada espacio, el orden actual; con problemas de calidad, al final. */
    public static function ordenSugerido(Property $p): array
    {
        $orden = self::ORDEN[match ($p->property_type) { 'House', 'CondoHouse' => 'casa', 'Apartment' => 'depto', default => 'otro' }];
        $rep = self::repetidas($p);

        return $p->photos()->orderBy('sort_order')->get()
            ->sortBy(function ($f) use ($orden, $rep) {
                $mala = ! empty($f->calidad['oscura']) || ! empty($f->calidad['borrosa']) || in_array($f->id, $rep, true);
                $pos = array_search($f->espacio ?? 'otro', $orden, true);

                return [$mala ? 1 : 0, $pos === false ? 99 : $pos, $f->sort_order];
            })->pluck('id')->values()->all();
    }

    /** Espacios esperados para su tipo que todavía no tienen foto (solo cuenta fotos ya analizadas). */
    public static function faltan(Property $p): array
    {
        $esperados = self::ESPERADOS[$p->property_type] ?? [];
        $fotos = $p->photos()->get(['espacio', 'analizada_at']);
        if (! $esperados || $fotos->whereNotNull('analizada_at')->isEmpty()) {
            return [];
        }
        $hay = $fotos->pluck('espacio')->filter()->unique()->all();

        return array_values(array_map(fn ($e) => PropertyPhoto::ESPACIOS[$e], array_diff($esperados, $hay)));
    }

    // ── Girar / enderezar ──────────────────────────────────────────────────────────────────────────────────────

    /** Gira la foto (90, -90, 180 o un ajuste fino de −15° a 15° que recorta las esquinas vacías). Nuevo archivo. */
    public static function girar(PropertyPhoto $foto, float $grados): bool
    {
        $img = self::abrir($foto->path);
        if (! $img) {
            return false;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        // GD gira en sentido contrario a las manecillas: negativo = a la derecha
        $rot = imagerotate($img, -$grados, imagecolorallocate($img, 255, 255, 255));
        imagedestroy($img);
        if (! $rot) {
            return false;
        }
        if (abs($grados) < 45) {
            // Rectángulo más grande sin esquinas vacías, con la proporción original
            $a = deg2rad(abs($grados));
            $f = 1 / (cos($a) + max($w / $h, $h / $w) * sin($a));
            $cw = (int) floor($w * $f);
            $ch = (int) floor($h * $f);
            $rw = imagesx($rot);
            $rh = imagesy($rot);
            $crop = imagecrop($rot, ['x' => (int) (($rw - $cw) / 2), 'y' => (int) (($rh - $ch) / 2), 'width' => $cw, 'height' => $ch]);
            imagedestroy($rot);
            $rot = $crop;
        }
        $nuevo = preg_replace('/(-r\d+)?\.(\w+)$/', '-r' . substr((string) time(), -6) . '.webp', $foto->path);
        $tmp = tempnam(sys_get_temp_dir(), 'rot');
        imagewebp($rot, $tmp, 84);
        imagedestroy($rot);
        $disk = Storage::disk('public');
        $disk->put($nuevo, file_get_contents($tmp));
        @unlink($tmp);
        if ($nuevo !== $foto->path) {
            $disk->delete($foto->path);
        }
        $foto->update(['path' => $nuevo]);
        if ($foto->is_primary) {
            $foto->property?->update(['photo' => $nuevo]);
        }
        self::medir($foto->fresh());

        return true;
    }

    // ── Datos para la galería (JSON) ───────────────────────────────────────────────────────────────────────────

    public static function datos(PropertyPhoto $f, array $repetidas = []): array
    {
        $c = $f->calidad ?? [];

        return [
            'id' => $f->id, 'url' => $f->url(), 'description' => $f->description, 'is_primary' => (bool) $f->is_primary,
            'espacio' => $f->espacio, 'espacio_label' => PropertyPhoto::ESPACIOS[$f->espacio] ?? null, 'analizada' => (bool) $f->analizada_at,
            'avisos' => array_values(array_filter([
                ! empty($c['oscura']) ? 'Oscura' : null, ! empty($c['borrosa']) ? 'Borrosa' : null,
                ! empty($c['vertical']) ? 'Vertical' : null, ! empty($c['chica']) ? 'Baja resolución' : null,
                in_array($f->id, $repetidas, true) ? 'Repetida' : null,
            ])),
        ];
    }

    public static function lista(Property $p): array
    {
        $rep = self::repetidas($p);

        return ['fotos' => $p->photos()->orderBy('sort_order')->get()->map(fn ($f) => self::datos($f, $rep))->all(),
            'faltan' => self::faltan($p), 'max' => PropertyPhoto::MAX];
    }

    // ── Internos ───────────────────────────────────────────────────────────────────────────────────────────────

    private static function abrir(string $path): \GdImage|false
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return false;
        }
        $img = @imagecreatefromstring($disk->get($path));

        return $img ?: false;
    }

    private static function gris(\GdImage $i, int $x, int $y): float
    {
        $c = imagecolorat($i, $x, $y);

        return 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);
    }

    private static function distancia(string $a, string $b): int
    {
        $n = 0;
        foreach ([[0, 8], [8, 8]] as [$o, $l]) {
            $x = hexdec(substr($a, $o, $l)) ^ hexdec(substr($b, $o, $l));
            for (; $x; $x >>= 1) {
                $n += $x & 1;
            }
        }

        return $n;
    }
}
