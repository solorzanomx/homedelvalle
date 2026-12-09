<?php

namespace App\Support;

use App\Models\FacebookPost;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Fotos para los posts de redes (2026-12-08, fases 3 y 4): portada y carrusel a partir de las fotos que YA existen
 * (las del artículo del blog o la galería de la propiedad), cortadas al formato del post.
 */
class RedesFotos
{
    /** Lee una imagen por su URL o ruta del disco público (sin pedirla por internet si está en este servidor). */
    public static function bytes(string $src): ?string
    {
        $rel = ltrim(preg_replace('#^.*?/storage/#', '', preg_replace('/\?.*$/', '', $src)), '/');
        $disk = Storage::disk('public');
        if ($rel !== '' && $disk->exists($rel)) {
            return $disk->get($rel);
        }
        if (! preg_match('#^https?://#', $src)) {
            return null;
        }
        try {
            $r = Http::timeout(30)->get($src);

            return $r->successful() ? $r->body() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Corta al formato del post y guarda en JPG. Devuelve la ruta en el disco público. */
    public static function guardar(FacebookPost $post, string $bytes, string $nombre, string $ext = 'jpg'): string
    {
        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        $img = $manager->read($bytes)->cover($post->dims()['w'], $post->dims()['h']);
        $path = "facebook/{$post->id}/{$nombre}.{$ext}";
        Storage::disk('public')->makeDirectory("facebook/{$post->id}");
        Storage::disk('public')->put($path, (string) ($ext === 'png' ? $img->toPng() : $img->toJpeg(88)));

        return $path;
    }

    /** Fotos candidatas para el carrusel: las del cuerpo del artículo o la galería de la propiedad (sin la portada). */
    public static function candidatas(FacebookPost $post): array
    {
        if ($post->source_type === 'blog_post' && ($blog = Post::find($post->source_id))) {
            preg_match_all('/<img[^>]+src="([^"]+)"/i', (string) $blog->body, $m);

            return array_values(array_unique($m[1] ?? []));
        }
        if ($p = $post->propiedad()) {
            return $p->photos()->get()->skip(1)->map(fn ($f) => $f->url())->values()->all();
        }

        return [];
    }

    /** Llena el carrusel con las candidatas (hasta completar 10 con la portada). @return int cuántas */
    public static function llenarCarrusel(FacebookPost $post): int
    {
        $extras = [];
        foreach (array_slice(self::candidatas($post), 0, FacebookPost::MAX_FOTOS - 1) as $i => $src) {
            if ($b = self::bytes($src)) {
                $extras[] = self::guardar($post, $b, 'extra-' . ($i + 1));
            }
        }
        $post->update(['extra_images' => $extras ?: null]);

        return count($extras);
    }

    /** Fondo del post = portada del artículo o primera foto de la galería. */
    public static function fondoDeOrigen(FacebookPost $post): bool
    {
        $src = match ($post->source_type) {
            'blog_post' => Post::whereKey($post->source_id)->value('featured_image'),
            'property' => $post->propiedad()?->photos()->first()?->url(),
            default => null,
        };
        $b = $src ? self::bytes($src) : null;
        if (! $b) {
            return false;
        }
        $post->update(['background_image_path' => self::guardar($post, $b, 'background', 'png'), 'render_status' => 'pending']);

        return true;
    }

    /** Lo que Claude lee de un artículo: título, resumen y hasta 7,000 caracteres del cuerpo. */
    public static function textoArticulo(Post $blog): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '</h2>', '</li>'], ["\n", "\n", "\n"], (string) $blog->body))));

        return "Título: {$blog->title}\nResumen: {$blog->excerpt}\n\nArtículo:\n" . mb_substr($texto, 0, 7000);
    }

    /** Datos del inmueble para el título de la imagen y para que Claude escriba el texto. */
    public static function textoPropiedad(Property $p): array
    {
        $tipo = Property::PROPERTY_TYPES[$p->property_type] ?? 'Inmueble';
        // Prueba social: un inmueble cerrado no dice "en venta" (el letrero de la imagen dice RESERVADO/VENDIDO/RENTADO)
        $cerrado = ['reserved' => 'reservado', 'sold' => 'vendido', 'rented' => 'rentado'][$p->status] ?? null;
        $op = $cerrado ?? ($p->operation_type === 'sale' ? 'en venta' : 'en renta');
        $partes = array_filter([
            $p->bedrooms ? $p->bedrooms . ' rec.' : null,
            ($m2 = $p->construction_area ?: $p->area) ? number_format((float) $m2) . ' m²' : null,
            $p->parking ? $p->parking . ' cajón' . ($p->parking > 1 ? 'es' : '') : null,
            $p->price && ! $cerrado ? '$' . number_format((float) $p->price) . ($p->operation_type === 'sale' ? '' : ' al mes') : null,
        ]);
        $estrategia = $p->listingStrategies()->whereNotNull('result')->first()?->result ?? [];

        return [
            'headline' => "{$tipo} {$op} en " . ($p->colony ?: 'Benito Juárez'),
            'subheadline' => implode(' · ', $partes),
            'contenido' => "Inmueble: {$p->title}\nTipo: {$tipo} {$op}\nColonia: {$p->colony}\nDatos: " . implode(', ', $partes)
                . "\nDescripción: " . mb_substr(strip_tags((string) $p->description), 0, 2500)
                . (! empty($estrategia['descripcion_corta']) ? "\nResumen de la estrategia: {$estrategia['descripcion_corta']}" : '')
                . (! empty($estrategia['puntos_clave']) ? "\nPuntos clave: " . implode('; ', (array) $estrategia['puntos_clave']) : '')
                . ($cerrado
                    ? "\nEstado: {$cerrado}. Es un post de PRUEBA SOCIAL: celebra el cierre sin presumir cifras y le habla al dueño que está pensando vender o rentar el suyo en la zona: invítalo a pedir su opinión de valor gratuita."
                    : "\nPúblico: quien busca comprar o rentar en Benito Juárez. El texto invita a ver fotos y detalles o a agendar visita."),
        ];
    }
}
