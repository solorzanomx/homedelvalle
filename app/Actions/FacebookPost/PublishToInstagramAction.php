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

        $imageUrl = $this->jpgPublico($post);
        $graph = RedesPublicador::graph();

        $c = Http::timeout(60)->asForm()->post("{$graph}/{$ig['id']}/media", [
            'image_url' => $imageUrl,
            'caption' => mb_substr($post->captionPara('instagram'), 0, 2200),
            'access_token' => $token,
        ]);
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

    /** Instagram pide JPG en una URL pública: copia la imagen generada a image.jpg. */
    private function jpgPublico(FacebookPost $post): string
    {
        $disk = Storage::disk('public');
        if (! $post->rendered_image_path || ! $disk->exists($post->rendered_image_path)) {
            throw new \RuntimeException('Falta generar la imagen.');
        }
        $jpg = preg_replace('/\.\w+$/', '.jpg', $post->rendered_image_path);
        $src = @imagecreatefromstring($disk->get($post->rendered_image_path));
        if (! $src) {
            throw new \RuntimeException('No se pudo preparar la imagen para Instagram.');
        }
        $lienzo = imagecreatetruecolor(imagesx($src), imagesy($src));
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopy($lienzo, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
        ob_start();
        imagejpeg($lienzo, null, 90);
        $disk->put($jpg, ob_get_clean());

        return $disk->url($jpg) . '?v=' . $post->updated_at?->timestamp;
    }
}
