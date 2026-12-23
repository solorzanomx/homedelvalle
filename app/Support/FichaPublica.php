<?php

namespace App\Support;

use App\Models\Property;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;

/**
 * Ficha pública de un inmueble (2026-12-23, docs/funcionalidades/contacto-desde-ficha-inmueble.md).
 * Alejandro: «el número debe ser el del broker a cargo» y «en similares debería haber un filtro: las de la zona con
 * características similares» (antes salían una villa en Acapulco y una renta en Lomas de Tarango junto a un depa en
 * venta en Letrán Valle).
 */
class FichaPublica
{
    /** Tipos que compiten entre sí para un comprador. */
    private const FAMILIAS = [
        'House' => 'casa', 'CondoHouse' => 'casa',
        'Apartment' => 'depa',
        'Land' => 'terreno',
        'Office' => 'oficina', 'Commercial' => 'local', 'Warehouse' => 'bodega', 'Building' => 'edificio',
    ];

    /**
     * Quién atiende el inmueble y con qué número: el responsable (assigned_user_id) si está activo y tiene
     * «mostrar mi teléfono en las propiedades»; si no, el número general del sitio.
     *
     * @return array{nombre: ?string, puesto: ?string, wa: ?string, tel: ?string}
     */
    public static function contacto(Property $p): array
    {
        $u = $p->assignedUser;
        $s = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
        $general = ['wa' => $s?->wa, 'tel' => SiteSetting::waDigitos($s?->contact_phone ?: $s?->whatsapp_number)];
        if (! $u || ! $u->is_active) {
            return ['nombre' => null, 'puesto' => null] + $general;
        }
        $nombre = trim($u->name . ' ' . ($u->last_name ?? ''));
        $propio = ($u->show_phone_on_properties ?? true)
            ? ['wa' => SiteSetting::waDigitos($u->whatsapp ?: $u->phone), 'tel' => SiteSetting::waDigitos($u->phone ?: $u->whatsapp)]
            : ['wa' => null, 'tel' => null];

        return ['nombre' => $nombre ?: null, 'puesto' => $u->title ?: null,
            'wa' => $propio['wa'] ?: $general['wa'], 'tel' => $propio['tel'] ?: $general['tel']];
    }

    /** Hasta $n inmuebles disponibles parecidos: misma operación, mismo tipo, misma zona; ordenados por cercanía. */
    public static function similares(Property $p, int $n = 3): Collection
    {
        $familia = self::FAMILIAS[$p->property_type] ?? null;
        $tipos = $familia ? array_keys(array_filter(self::FAMILIAS, fn ($f) => $f === $familia)) : [$p->property_type];
        $candidatos = Property::with('photos', 'marketColonia')->available()
            ->where('id', '!=', $p->id)
            ->where('operation_type', $p->operation_type)
            ->whereIn('property_type', $tipos)
            ->latest()->take(200)->get();

        return self::ordenar($p, $candidatos)->take($n)->values();
    }

    /**
     * Filtra y ordena (sin base de datos, para probarlo): misma zona (Benito Juárez con Benito Juárez; fuera, solo la
     * misma colonia o ciudad), precio entre 60 % y 160 % del inmueble; primero la misma colonia, luego la más cercana
     * y la de precio más parecido.
     */
    public static function ordenar(Property $p, Collection $candidatos): Collection
    {
        $enBj = $p->enBenitoJuarez();
        $norm = fn ($t) => mb_strtolower(trim((string) $t));
        $precio = (float) $p->price;

        return $candidatos
            ->filter(function (Property $c) use ($p, $enBj, $norm) {
                if ($enBj) {
                    return $c->enBenitoJuarez();
                }

                return ($norm($c->colony) !== '' && $norm($c->colony) === $norm($p->colony))
                    || ($norm($c->city) !== '' && $norm($c->city) === $norm($p->city));
            })
            ->filter(fn (Property $c) => $precio <= 0 || (float) $c->price <= 0
                || ((float) $c->price >= $precio * 0.6 && (float) $c->price <= $precio * 1.6))
            ->sortBy(function (Property $c) use ($p, $norm, $precio) {
                $mismaColonia = $norm($c->colony) !== '' && $norm($c->colony) === $norm($p->colony) ? 0 : 1;
                $km = ($p->latitude && $p->longitude && $c->latitude && $c->longitude)
                    ? self::km((float) $p->latitude, (float) $p->longitude, (float) $c->latitude, (float) $c->longitude) : 50;
                $dif = $precio > 0 && (float) $c->price > 0 ? abs((float) $c->price - $precio) / $precio : 1;

                return sprintf('%d-%08.3f-%06.3f', $mismaColonia, $km, $dif);
            })
            ->values();
    }

    private static function km(float $la1, float $lo1, float $la2, float $lo2): float
    {
        $r = 6371;
        $dLa = deg2rad($la2 - $la1);
        $dLo = deg2rad($lo2 - $lo1);
        $a = sin($dLa / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin($dLo / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
