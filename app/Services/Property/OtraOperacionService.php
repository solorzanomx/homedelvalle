<?php

namespace App\Services\Property;

use App\Models\Property;
use App\Models\PropertyDevelopmentProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Publicar también en renta / en venta" (2026-11-27): duplica la propiedad en la otra operación y la
 * deja LIGADA (properties.linked_property_id, en ambos sentidos). Lo que suceda primero cierra la otra
 * (PropertyObserver::updated → cerrarHermana). Ver docs/funcionalidades/estrategia-anuncio.md.
 *
 * - Copia características, ubicación, dueño, fotos (archivos copiados: borrar una foto en una no rompe la
 *   otra) y el perfil técnico (SEDUVI). No copia integraciones (EasyBroker / Inmuebles24): cada anuncio
 *   se publica por separado.
 * - La copia nace "En captación" (no pública) para revisar texto y precio antes de publicarla.
 */
class OtraOperacionService
{
    public const SIN_COPIAR = [
        'id', 'easybroker_id', 'easybroker_status', 'easybroker_published_at', 'easybroker_public_url',
        'inmuebles24_ad_code', 'is_featured', 'linked_property_id', 'archived_reason', 'created_at', 'updated_at',
    ];

    public static function otraOperacion(Property $p): string
    {
        return in_array($p->operation_type, ['rental', 'temporary_rental'], true) ? 'sale' : 'rental';
    }

    public function duplicar(Property $p, float $precio): Property
    {
        if ($p->linked_property_id && $p->linkedProperty) {
            throw new \RuntimeException('Esta propiedad ya está publicada también en ' . $p->linkedProperty->operation_label . '.');
        }
        $op = self::otraOperacion($p);

        return DB::transaction(function () use ($p, $op, $precio) {
            $nueva = $p->replicate(self::SIN_COPIAR);
            $nueva->operation_type = $op;
            $nueva->price = $precio;
            $nueva->status = 'captacion';
            $nueva->linked_property_id = $p->id;
            $nueva->title = self::tituloOtraOperacion((string) $p->title, $op);
            $nueva->photo = $p->photo ? $this->copiarArchivo($p->photo, $p->id) : null;
            $nueva->save();

            foreach ($p->photos()->get() as $foto) {
                $copia = $foto->replicate(['id', 'property_id', 'created_at', 'updated_at']);
                $copia->property_id = $nueva->id;
                $copia->path = $this->copiarArchivo($foto->path, $p->id) ?? $foto->path;
                $copia->save();
                if ($p->photo === $foto->path) {
                    $nueva->photo = $copia->path;
                }
            }
            $nueva->saveQuietly();

            if ($pf = $p->developmentProfile) {
                $c = $pf->replicate(['id', 'property_id', 'seduvi_document_id', 'created_at', 'updated_at']);
                $c->property_id = $nueva->id;
                $c->save();
            }

            $p->forceFill(['linked_property_id' => $nueva->id])->saveQuietly();

            return $nueva;
        });
    }

    /** "Oficinas en venta en Del Valle" → "Oficinas en renta en Del Valle" (si no dice, agrega la operación). */
    public static function tituloOtraOperacion(string $titulo, string $op): string
    {
        $a = $op === 'sale' ? 'venta' : 'renta';
        $de = $op === 'sale' ? 'renta' : 'venta';
        $nuevo = preg_replace('/\b' . $de . '\b/iu', $a, $titulo, -1, $n);
        return $n ? $nuevo : trim($titulo) . ' (' . $a . ')';
    }

    private function copiarArchivo(?string $path, int $origenId): ?string
    {
        if (!$path) return null;
        try {
            $disk = Storage::disk('public');
            if (!$disk->exists($path)) return $path;
            $dest = dirname($path) . '/' . pathinfo($path, PATHINFO_FILENAME) . '-c' . Str::lower(Str::random(6)) . '.' . pathinfo($path, PATHINFO_EXTENSION);
            $disk->copy($path, $dest);
            return $dest;
        } catch (\Throwable $e) {
            Log::warning("OtraOperacion: no se copió la foto {$path} de #{$origenId}: " . $e->getMessage());
            return $path;
        }
    }

    /**
     * Lo que suceda primero: al venderse o rentarse una, la hermana se archiva (sale del sitio) y se intenta
     * despublicar de EasyBroker. Nunca toca una hermana ya vendida/rentada/archivada.
     */
    public static function cerrarHermana(Property $p): void
    {
        $h = $p->linked_property_id ? Property::find($p->linked_property_id) : null;
        if (!$h || in_array($h->status, ['sold', 'rented', 'archived'], true)) return;

        $motivo = 'Se ' . ($p->status === 'sold' ? 'vendió' : 'rentó') . ' la publicación en ' . $p->operation_label . ' (#' . $p->id . ') el ' . now()->format('d/m/Y') . '.';
        $h->forceFill(['status' => 'archived', 'archived_reason' => $motivo])->saveQuietly();

        if ($h->easybroker_id && $h->easybroker_status === 'published') {
            try {
                app(\App\Services\EasyBrokerService::class)->unpublish($h);
            } catch (\Throwable $e) {
                Log::warning("OtraOperacion: no se despublicó de EasyBroker #{$h->id}: " . $e->getMessage());
            }
        }
    }
}
