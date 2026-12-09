<?php

namespace App\Actions\FacebookPost;

use App\Models\FacebookPost;
use App\Models\SiteSetting;
use App\Support\RedesPublicador;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Publica la imagen del post en la cuenta de Instagram ligada a la página (2026-12-08).
 *
 * Instagram Graph API, dos pasos: POST /{ig-user}/media (image_url pública en JPG + caption) → contenedor;
 * POST /{ig-user}/media_publish → publicación. Usa el MISMO token de la página; la app de Meta necesita el permiso
 * instagram_content_publish. En Instagram la liga del texto no se puede tocar: el caption invita al perfil.
 */
class PublishToInstagramAction
{
    public function execute(FacebookPost $post): array
    {
        $s = SiteSetting::first();
        $token = trim((string) $s?->fb_page_access_token);
        $ig = RedesPublicador::cuentaInstagram($s);
        if (! $token || ! $ig) {
            throw new \RuntimeException('No encontramos la cuenta de Instagram ligada a la página.');
        }

        $graph = RedesPublicador::graph();
        $caption = mb_substr($post->captionPara('instagram'), 0, 2200);
        $imagenes = $post->imagenes();

        if (count($imagenes) > 1) {
            // Carrusel (2026-12-08): un contenedor por foto (is_carousel_item) y luego el contenedor CAROUSEL
            $hijos = [];
            foreach ($imagenes as $rel) {
                $h = Http::timeout(60)->asForm()->post("{$graph}/{$ig['id']}/media", [
                    'image_url' => $this->jpgPublico($rel, $post), 'is_carousel_item' => 'true', 'access_token' => $token,
                ]);
                if (! $h->successful() || ! $h->json('id')) {
                    throw new \RuntimeException('Instagram no aceptó una foto del carrusel: ' . ($h->json('error.message') ?? $h->body()));
                }
                $hijos[] = $h->json('id');
            }
            $c = Http::timeout(60)->asForm()->post("{$graph}/{$ig['id']}/media", [
                'media_type' => 'CAROUSEL', 'children' => implode(',', $hijos), 'caption' => $caption, 'access_token' => $token,
            ]);
        } else {
            $c = Http::timeout(60)->asForm()->post("{$graph}/{$ig['id']}/media", [
                'image_url' => $this->jpgPublico($post->rendered_image_path, $post),
                'caption' => $caption,
                'access_token' => $token,
            ]);
        }
        if (! $c->successful() || ! $c->json('id')) {
            throw new \RuntimeException('Instagram no aceptó la imagen: ' . ($c->json('error.message') ?? $c->body()));
        }
        $creationId = $c->json('id');

        // El contenedor puede tardar unos segundos en estar listo (error 9007)
        $mediaId = null;
        $ultimo = '';
        for ($i = 0; $i < 6 && ! $mediaId; $i++) {
            if ($i > 0) {
                sleep(3);
            }
            $p = Http::timeout(30)->asForm()->post("{$graph}/{$ig['id']}/media_publish", [
                'creation_id' => $creationId,
                'access_token' => $token,
            ]);
            $mediaId = $p->successful() ? $p->json('id') : null;
            $ultimo = $p->json('error.message') ?? $p->body();
        }
        if (! $mediaId) {
            throw new \RuntimeException('Instagram no publicó: ' . $ultimo);
        }

        $permalink = Http::timeout(15)->get("{$graph}/{$mediaId}", ['fields' => 'permalink', 'access_token' => $token])->json('permalink');

        return ['ig_media_id' => $mediaId, 'ig_permalink' => $permalink];
    }

    /** Instagram pide JPG en una URL pública: si la imagen no es JPG, la copia como .jpg junto a la original. */
    private function jpgPublico(?string $rel, FacebookPost $post): string
    {
        $disk = Storage::disk('public');
        if (! $rel || ! $disk->exists($rel)) {
            throw new \RuntimeException('Falta generar la imagen.');
        }
        if (! preg_match('/\.jpe?g$/i', $rel)) {
            $jpg = preg_replace('/\.\w+$/', '.jpg', $rel);
            $src = @imagecreatefromstring($disk->get($rel));
            if (! $src) {
                throw new \RuntimeException('No se pudo preparar la imagen para Instagram.');
            }
            $lienzo = imagecreatetruecolor(imagesx($src), imagesy($src));
            imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
            imagecopy($lienzo, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
            ob_start();
            imagejpeg($lienzo, null, 90);
            $disk->put($jpg, ob_get_clean());
            $rel = $jpg;
        }

        return $disk->url($rel) . '?v=' . $post->updated_at?->timestamp;
    }
}
