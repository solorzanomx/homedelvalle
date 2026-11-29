<?php

namespace App\Support;

use App\Models\Property;
use App\Models\SiteSetting;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Str;

/**
 * Datos de la Ficha del inmueble (PDF para compradores/inquilinos), 2026-11-29.
 * docs/funcionalidades/ficha-inmueble-pdf.md
 *
 * Decisiones de Alejandro: NUNCA número exterior (calle y colonia), ubicación APROXIMADA
 * (ZonaMapaService: círculo desplazado, sin llave). Identidad de marca de pdf/_brand_data.php.
 */
class FichaInmuebleData
{
    public const TIPOS = [
        'House' => 'Casa', 'CondoHouse' => 'Casa en condominio', 'Apartment' => 'Departamento', 'Land' => 'Terreno',
        'Office' => 'Oficina', 'Commercial' => 'Local comercial', 'Warehouse' => 'Bodega', 'Building' => 'Edificio',
    ];

    public const OPERACION = ['sale' => 'Venta', 'rental' => 'Renta', 'temporary_rental' => 'Renta temporal'];

    /** Letrero de estado (solo si NO está disponible). */
    public const LETRERO = ['reserved' => 'Reservada', 'sold' => 'Vendida', 'rented' => 'Rentada'];

    public const AMENIDADES = [
        'pool' => 'Alberca', 'gym' => 'Gimnasio', 'garden' => 'Jardín', 'terrace' => 'Terraza',
        'security' => 'Seguridad 24/7', 'elevator' => 'Elevador', 'rooftop' => 'Roof garden', 'bbq' => 'Asador',
        'playground' => 'Área de juegos', 'pet_friendly' => 'Pet friendly', 'laundry' => 'Cuarto de lavado',
        'storage' => 'Bodega', 'concierge' => 'Recepción', 'business_center' => 'Business center',
        'cinema' => 'Sala de cine', 'spa' => 'Spa', 'jacuzzi' => 'Jacuzzi', 'sauna' => 'Sauna',
        'tennis' => 'Cancha de tenis', 'paddle' => 'Cancha de pádel', 'co_working' => 'Co-working',
    ];

    public const FOTOS_GALERIA = 6;

    public static function para(Property $p, bool $conAsesor = true): array
    {
        $p->loadMissing(['photos', 'broker', 'marketColonia']);
        $tipo = self::TIPOS[$p->property_type] ?? ($p->property_type ? Str::headline($p->property_type) : 'Inmueble');
        $op = self::OPERACION[$p->operation_type] ?? null;
        $esRenta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $colonia = self::bonito($p->marketColonia?->name ?: $p->colony);
        $alcaldia = $p->marketColonia?->alcaldia;
        $calle = self::calleSinNumero($p->address);

        // Fotos: principal + hasta 2 de apoyo en la portada, y galería en la página 2 (comprimidas)
        $fotos = $p->photos->sortByDesc('is_primary')->values();
        $rutas = $fotos->pluck('path')->filter()->values();
        if ($rutas->isEmpty() && $p->photo) {
            $rutas = collect([$p->photo]);
        }
        $src = fn ($ruta, $ancho) => self::foto($ruta, $ancho);
        $portada = $rutas->take(3)->values();
        $galeria = $rutas->slice(3, self::FOTOS_GALERIA)->values();

        $area = (float) ($p->construction_area ?: $p->area);
        $precio = (float) $p->price;

        return [
            'ref' => 'HDV-' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT),
            'fecha' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'titulo' => $tipo . ($colonia ? " en {$colonia}" : ''),
            'tipo' => $tipo,
            'operacion' => $op,
            'ubicacion' => implode(' · ', array_filter([$calle, $colonia, $alcaldia ?: self::ciudad($p->city)])),
            // Cerrada = "Rentada" si es renta y "Vendida" si es venta (aunque el status capturado diga otra cosa)
            'letrero' => in_array($p->status, ['sold', 'rented'], true) ? ($esRenta ? 'Rentada' : 'Vendida') : (self::LETRERO[$p->status] ?? null),
            'precio' => $precio > 0 ? '$' . number_format($precio, 0) : null,
            'moneda' => $p->currency ?: 'MXN',
            'precio_lbl' => $esRenta ? 'Renta mensual' : 'Precio de venta',
            'precio_m2' => (! $esRenta && $precio > 0 && $area > 0) ? '$' . number_format($precio / $area, 0) . ' por m²' : null,
            'mantenimiento' => (float) $p->maintenance_fee > 0 ? '$' . number_format((float) $p->maintenance_fee, 0) . ' de mantenimiento al mes' : null,
            'datos' => self::datos($p),
            'specs' => self::specs($p, $tipo),
            'amenidades' => collect((array) ($p->amenities ?? []))->map(fn ($a) => self::AMENIDADES[$a] ?? Str::ucfirst(str_replace('_', ' ', $a)))->values()->all(),
            'descripcion' => self::descripcion($p->description),
            'foto_principal' => $portada->isNotEmpty() ? $src($portada[0], 1400) : null,
            'fotos_apoyo' => $portada->slice(1)->map(fn ($r) => $src($r, 700))->filter()->values()->all(),
            'galeria' => $galeria->map(fn ($r) => $src($r, 800))->filter()->values()->all(),
            'fotos_mas' => max(0, $rutas->count() - 3 - self::FOTOS_GALERIA),
            'mapa' => self::mapa($p),
            'zona_txt' => trim(($colonia ?: '') . ($alcaldia ? ", {$alcaldia}" : ''), ', '),
            'url' => route('propiedades.show', ['id' => $p->id, 'slug' => $p->slug]),
            'qr' => self::qr(route('propiedades.show', ['id' => $p->id, 'slug' => $p->slug])),
            'asesor' => self::asesor($p, $conAsesor),
        ];
    }

    /** "heriberto frias 903 int 2" → "Heriberto Frías"… nunca el número exterior. */
    public static function calleSinNumero(?string $direccion): ?string
    {
        if (! $direccion || ! trim($direccion)) {
            return null;
        }
        $calle = null;
        try {
            $calle = FichaPredioData::calleSinNumero($direccion);
        } catch (\Throwable) {
        }
        // Respaldo: todo lo que va desde el primer número (o #, No., Int.) se corta
        $base = $calle ?: trim(preg_split('/[,;]/', $direccion)[0]);
        $base = preg_replace('/\s*(#|\bno\.?\s|\bn[uú]m\.?|\bint\.?|\bdepto\.?)?\s*\d.*$/iu', '', $base);
        $base = trim((string) $base, " \t-#");

        return $base !== '' ? self::bonito($base) : null;
    }

    /** Capitaliza solo si viene todo en minúsculas o mayúsculas (respeta lo bien capturado). */
    public static function bonito(?string $s): ?string
    {
        $s = trim((string) $s);
        if ($s === '') {
            return null;
        }
        if ($s === mb_strtolower($s) || $s === mb_strtoupper($s)) {
            $s = mb_convert_case(mb_strtolower($s), MB_CASE_TITLE);
            $s = preg_replace_callback('/\b(De|Del|La|Las|Los|Y|El)\b/u', fn ($m) => mb_strtolower($m[1]), $s);
            $s = mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
        }
        return $s;
    }

    /** "mexico", "cdmx", "df" → "Ciudad de México". */
    public static function ciudad(?string $c): ?string
    {
        $n = Str::lower(Str::ascii(trim((string) $c)));
        return in_array($n, ['mexico', 'cdmx', 'df', 'ciudad de mexico', 'mexico df', 'mexico city'], true) ? 'Ciudad de México' : self::bonito($c);
    }

    private static function datos(Property $p): array
    {
        $d = [];
        $n = fn ($v) => number_format((float) $v, 0);
        if ($p->construction_area > 0) $d[] = [$n($p->construction_area), 'm² construidos'];
        if ($p->lot_area > 0) $d[] = [$n($p->lot_area), 'm² de terreno'];
        if (! $p->construction_area && ! $p->lot_area && $p->area > 0) $d[] = [$n($p->area), 'm²'];
        if ($p->bedrooms > 0) $d[] = [$p->bedrooms, $p->bedrooms == 1 ? 'Recámara' : 'Recámaras'];
        if ($p->bathrooms > 0) $d[] = [$p->bathrooms + ($p->half_bathrooms ? 0.5 * $p->half_bathrooms : 0), 'Baños'];
        if ($p->parking > 0) $d[] = [$p->parking, $p->parking == 1 ? 'Estacionamiento' : 'Estacionamientos'];
        if ($p->year_built > 0) {
            $anios = now()->year - (int) $p->year_built;
            $d[] = $anios > 0 ? [$anios, $anios == 1 ? 'Año de antigüedad' : 'Años de antigüedad'] : ['Nuevo', 'Estreno'];
        }

        return array_slice($d, 0, 6);
    }

    private static function specs(Property $p, string $tipo): array
    {
        $n = fn ($v) => number_format((float) $v, 0);
        $s = ['Tipo de inmueble' => $tipo];
        if ($p->construction_area > 0) $s['Construcción'] = $n($p->construction_area) . ' m²';
        if ($p->lot_area > 0) $s['Terreno'] = $n($p->lot_area) . ' m²';
        if ($p->area > 0 && $p->area != $p->construction_area) $s['Superficie total'] = $n($p->area) . ' m²';
        if ($p->bedrooms > 0) $s['Recámaras'] = $p->bedrooms;
        if ($p->bathrooms > 0) $s['Baños completos'] = $p->bathrooms;
        if ($p->half_bathrooms > 0) $s['Medios baños'] = $p->half_bathrooms;
        if ($p->parking > 0) $s['Estacionamientos'] = $p->parking;
        if ($p->floors > 0) $s['Niveles'] = $p->floors;
        if ($p->year_built > 0) $s['Año de construcción'] = $p->year_built;
        if ((float) $p->maintenance_fee > 0) $s['Mantenimiento'] = '$' . $n($p->maintenance_fee) . ' al mes';
        $s['Amueblado'] = $p->furnished ? 'Sí' : 'No';

        return $s;
    }

    private static function descripcion(?string $html): ?string
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8')));
        return $t !== '' ? Str::limit($t, 650) : null;
    }

    /** Foto reducida a $ancho px en JPEG (el PDF pasaba de 4 MB con las originales). */
    public static function foto(?string $ruta, int $ancho): ?string
    {
        if (! $ruta) return null;
        $full = storage_path('app/public/' . ltrim($ruta, '/'));
        if (! is_file($full)) return null;
        $bytes = file_get_contents($full);
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return 'data:' . (mime_content_type($full) ?: 'image/jpeg') . ';base64,' . base64_encode($bytes);
        }
        if (imagesx($img) > $ancho) {
            $chica = imagescale($img, $ancho);
            imagedestroy($img);
            $img = $chica;
        }
        ob_start();
        imagejpeg($img, null, 78);
        imagedestroy($img);

        return 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());
    }

    /** Zona aproximada (círculo desplazado, nunca el punto exacto). Null si no hay coordenadas. */
    private static function mapa(Property $p): ?string
    {
        if (! $p->latitude || ! $p->longitude) return null;
        try {
            $png = app(\App\Services\ZonaMapaService::class)->png((float) $p->latitude, (float) $p->longitude, (int) $p->id);
        } catch (\Throwable) {
            return null;
        }
        return $png && is_file($png) ? 'data:image/png;base64,' . base64_encode(file_get_contents($png)) : null;
    }

    private static function qr(string $url): ?string
    {
        try {
            return 'data:image/png;base64,' . base64_encode((new PngWriter())->write(new QrCode(data: $url, size: 300, margin: 0))->getString());
        } catch (\Throwable) {
            return null;
        }
    }

    private static function asesor(Property $p, bool $conAsesor): array
    {
        $s = SiteSetting::current();
        $b = $conAsesor ? $p->broker : null;   // ?broker=0 → versión institucional
        $tel = $b?->phone ?: ($s?->whatsapp_number ?: $s?->contact_phone);
        $digitos = preg_replace('/\D/', '', (string) $tel);

        return [
            'nombre' => $b?->name ? self::bonito($b->name) : 'Home del Valle',
            'rol' => $b ? 'Asesor inmobiliario' : 'Bienes Raíces · Benito Juárez',
            'telefono' => $tel,
            'whatsapp' => $digitos ? 'wa.me/' . (strlen($digitos) === 10 ? '52' . $digitos : $digitos) : null,
            'correo' => $b?->email ?: ($s?->contact_email ?: 'contacto@homedelvalle.mx'),
            'foto' => $b?->photo ? self::foto($b->photo, 200) : null,
        ];
    }
}
