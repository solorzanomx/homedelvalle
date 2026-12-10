<?php

namespace App\Actions\FacebookPost;

use App\Models\FacebookPost;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Publica un FacebookPost en la página de Facebook via Graph API v21.0.
 *
 * Flujo de dos pasos (requerido desde API v2.9+):
 *   1. POST /{page-id}/photos?published=false → sube la imagen, devuelve photo_id
 *   2. POST /{page-id}/feed con attached_media → crea el post con foto y caption
 *
 * Requiere en SiteSetting:
 *   fb_api_enabled       = true
 *   fb_page_id           = ID numérico de la página
 *   fb_page_access_token = Page Access Token con pages_manage_posts + pages_show_list
 */
class PublishToFacebookAction
{
    public function execute(FacebookPost $post): array
    {
        $settings = SiteSetting::first();

        if (! $settings || ! $settings->fb_api_enabled) {
            throw new \RuntimeException('La integración con Facebook no está habilitada. Configúrala en Configuración → Integraciones.');
        }

        $pageId = trim($settings->fb_page_id ?? '');
        $token  = trim($settings->fb_page_access_token ?? '');

        if (! $pageId || ! $token) {
            throw new \RuntimeException('Falta Page ID o Access Token. Completa la configuración en Integraciones → Facebook Publishing.');
        }

        if (! $post->rendered_image_path) {
            throw new \RuntimeException('Primero renderiza la imagen antes de publicar.');
        }

        $absolutePath = Storage::disk('public')->path($post->rendered_image_path);

        if (! file_exists($absolutePath)) {
            throw new \RuntimeException('No se encontró el archivo de imagen renderizada en storage.');
        }

        // Caption + liga al artículo con UTM + hashtags (2026-12-08: antes el post no llevaba liga)
        $caption = $post->captionPara('facebook');
        $graph = \App\Support\RedesPublicador::graph();

        // ── Paso 1: subir sin publicar la portada y, si es carrusel, las fotos extra (2026-12-08) ──
        $photoIds = [];
        foreach ($post->imagenes() as $n => $rel) {
            $abs = Storage::disk('public')->path($rel);
            if (! file_exists($abs)) {
                continue;
            }
            $uploadResponse = Http::timeout(60)
                ->attach('source', file_get_contents($abs), 'hdv-fb-' . $post->id . '-' . $n . '.' . pathinfo($abs, PATHINFO_EXTENSION))
                ->post("{$graph}/{$pageId}/photos", [
                    'published'    => 'false',
                    'access_token' => $token,
                ]);

            if (! $uploadResponse->successful()) {
                $err = $uploadResponse->json('error.message') ?? $uploadResponse->body();
                Log::error('PublishToFacebookAction: error subiendo foto', ['post_id' => $post->id, 'status' => $uploadResponse->status(), 'error' => $err]);
                throw new \RuntimeException("Error al subir imagen a Facebook: {$err}");
            }
            if (! $uploadResponse->json('id')) {
                throw new \RuntimeException('Facebook no devolvió el ID de la foto subida.');
            }
            $photoIds[] = $uploadResponse->json('id');
        }
        $photoId = $photoIds[0] ?? null;

        // ── Paso 2: crear el post en el feed con la foto adjunta ──────
        $feedResponse = Http::timeout(30)
            ->post("{$graph}/{$pageId}/feed", [
                'message'        => $caption,
                'attached_media' => json_encode(array_map(fn ($id) => ['media_fbid' => $id], $photoIds)),
                'access_token'   => $token,
            ]);

        if (! $feedResponse->successful()) {
            $err = $feedResponse->json('error.message') ?? $feedResponse->body();
            Log::error('PublishToFacebookAction: error publicando feed', [
                'post_id'  => $post->id,
                'photo_id' => $photoId,
                'status'   => $feedResponse->status(),
                'error'    => $err,
            ]);
            throw new \RuntimeException("Error al publicar en Facebook: {$err}");
        }

        // feed devuelve { "id": "PAGE_ID_LOCAL_POST_ID" }
        $fbPostId = $feedResponse->json('id');

        // ── Construir URL del post ────────────────────────────────────
        $fbPostUrl = null;
        if ($fbPostId) {
            $parts     = explode('_', $fbPostId, 2);
            $localId   = $parts[1] ?? $fbPostId;
            $fbPostUrl = "https://www.facebook.com/{$pageId}/posts/{$localId}";
        }

        // Plan editorial (2026-12-10): la liga va en el primer comentario, no en el texto (Facebook muestra menos los
        // posts con liga). Si el comentario falla, el post ya salió: solo se registra.
        if ($fbPostId && ($comentario = $post->comentarioFacebook())) {
            try {
                $c = Http::timeout(30)->post("{$graph}/{$fbPostId}/comments", ['message' => $comentario, 'access_token' => $token]);
                if ($c->successful() && $c->json('id')) {
                    $post->update(['fb_comment_id' => $c->json('id')]);
                } else {
                    Log::warning('PublishToFacebookAction: no se pudo poner la liga en el comentario', ['post_id' => $post->id, 'error' => $c->json('error.message') ?? $c->body()]);
                }
            } catch (\Throwable $e) {
                Log::warning('PublishToFacebookAction: comentario con la liga', ['post_id' => $post->id, 'error' => $e->getMessage()]);
            }
        }

        Log::info('PublishToFacebookAction: publicado correctamente', [
            'post_id'    => $post->id,
            'fb_post_id' => $fbPostId,
            'photo_id'   => $photoId,
            'fb_url'     => $fbPostUrl,
        ]);

        return [
            'fb_page_post_id' => $fbPostId,
            'fb_post_url'     => $fbPostUrl,
        ];
    }
}
