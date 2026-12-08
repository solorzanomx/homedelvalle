<?php

namespace App\Actions\Blog;

use App\Models\Post;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class GenerateBlogImagesAction
{
    // Historial: gemini-3.1-flash-image → gpt-image-1-mini (2026-07-18) →
    // gpt-image-2.6-flare (2026-12-07: OpenAI apagó gpt-image-1-mini el
    // 1-dic-2026 y respondía 400 "model does not exist"). Se puede cambiar
    // sin tocar código con OPENAI_IMAGE_MODEL en el .env (ver model()).
    private const IMAGE_MODEL   = 'gpt-image-2.6-flare';
    private const IMAGE_QUALITY = 'medium'; // low ~$0.005/img · medium ~$0.011/img · high ~$0.036/img
    private const OUTPUT_WIDTH  = 720;
    private const OUTPUT_HEIGHT = 405; // 720 * 9/16 — 16:9 exacto, incluye la destacada
    private const PROMPT_SUFFIX = 'Ultra photorealistic, shot on full-frame DSLR, natural lighting, sharp focus, high detail, 4K resolution, aspect ratio 16:9, no text, no logos, no watermarks, no overlays, no UI elements, no borders, no artificial filters — if any signage, street signs, real estate signs or commercial text appears in the scene, render it exclusively in Spanish, Mexico City context.';

    /**
     * Va AL INICIO del prompt (ahí pesa más): los rostros generados salen
     * difuminados o falsos y dan desconfianza — se compone sin caras.
     */
    private const PROMPT_PREFIX = 'HARD CONSTRAINT — NO HUMAN FACES ANYWHERE IN THE IMAGE: every person, if any, must be photographed strictly from behind or as hands/arms only in close-up; no profiles, no partial faces, no reflections of faces. Prefer composing the scene entirely without people. Scene: ';

    public const KEYS = ['featured', 'interior_1', 'interior_2', 'interior_3'];

    public const LABELS = [
        'featured'   => 'Imagen destacada',
        'interior_1' => 'Interior 1',
        'interior_2' => 'Interior 2',
        'interior_3' => 'Interior 3',
    ];

    // ──────────────────────────────────────────────────────────────────
    // Public API
    // ──────────────────────────────────────────────────────────────────

    /**
     * Full pipeline: generateAll + injectIntoBody.
     * Used by the async job to do everything in one shot.
     */
    public function execute(Post $post): array
    {
        $errores = $this->generateAll($post);
        // Si alguna falló, su {{IMGn}} se queda en el borrador: al reintentar ("Generar todas" → Continuar) entra
        // en su lugar. Antes se borraban y la imagen ya no tenía dónde ir (2026-12-06: sin saldo en la API).
        $this->injectIntoBody($post->fresh(), conservarFaltantes: $errores !== []);

        return $errores;
    }

    /**
     * Generate all 4 images, store paths in image_prompts, set featured_image.
     * Does NOT modify body — call injectIntoBody() separately when ready.
     *
     * @return array<string,string> imágenes que fallaron: clave => mensaje de la API
     */
    public function generateAll(Post $post): array
    {
        $errores = [];
        $this->ensureApiKey();

        $prompts = $post->image_prompts ?? [];
        $dir     = "blog/{$post->id}";
        Storage::disk('public')->makeDirectory($dir);

        foreach (self::KEYS as $key) {
            if (empty($prompts[$key])) {
                continue;
            }

            try {
                $path = $this->callImageApi($post->id, $prompts[$key], $this->newPath($post->id, $key));
                $this->storePath($post, $key, $path);

                if ($key === 'featured') {
                    $post->update(['featured_image' => $path]);
                }

                Log::info("GenerateBlogImagesAction: {$key} stored", ['path' => $path]);
            } catch (\Throwable $e) {
                Log::error("GenerateBlogImagesAction: {$key} failed", [
                    'post_id' => $post->id,
                    'error'   => $e->getMessage(),
                ]);
                $errores[$key] = $e->getMessage();
            }
        }

        return $errores;
    }

    /**
     * Re/generate a single image slot. Returns the public URL.
     */
    public function generateSingle(Post $post, string $key): string
    {
        if (!in_array($key, self::KEYS, true)) {
            throw new \InvalidArgumentException("Invalid image key: {$key}");
        }

        $this->ensureApiKey();

        $prompts = $post->image_prompts ?? [];

        if (empty($prompts[$key])) {
            throw new \RuntimeException("No hay prompt para la imagen: {$key}");
        }

        $dir  = "blog/{$post->id}";
        Storage::disk('public')->makeDirectory($dir);

        $path = $this->callImageApi($post->id, $prompts[$key], $this->newPath($post->id, $key));
        $this->storePath($post, $key, $path);

        if ($key === 'featured') {
            $post->update(['featured_image' => $path]);
        }

        Log::info("GenerateBlogImagesAction: single {$key} stored", ['path' => $path]);

        return Storage::disk('public')->url($path) . '?t=' . time();
    }

    /**
     * Imagen subida a mano (2026-12-07): recorte 16:9 a 1440x810 en JPG (nítida en pantallas retina, ~150–300 KB), se
     * guarda en el lugar `$key` y entra al texto (o como portada). Devuelve la URL pública.
     */
    public function subir(Post $post, string $key, string $archivo, ?string $alt = null): string
    {
        if (! in_array($key, self::KEYS, true)) {
            throw new \InvalidArgumentException("Lugar de imagen inválido: {$key}");
        }

        $jpg  = (new ImageManager(new Driver()))->read($archivo)->cover(1440, 810)->toJpeg(82);
        $path = "blog/{$post->id}/{$key}-" . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) . '.jpg';
        Storage::disk('public')->put($path, (string) $jpg);

        if ($alt !== null && trim($alt) !== '') {
            $post->refresh();
            $prompts = $post->image_prompts ?? [];
            $prompts["alt_{$key}"] = trim($alt);
            $post->update(['image_prompts' => $prompts]);
        }

        $this->storePath($post, $key, $path);
        if ($key === 'featured') {
            $post->update(['featured_image' => $path]);
        } else {
            $this->injectIntoBody($post->fresh(), conservarFaltantes: true);
        }

        return Storage::disk('public')->url($path) . '?t=' . time();
    }

    /**
     * Replace {{IMG1}} {{IMG2}} {{IMG3}} in post body with actual <figure><img> tags.
     * Safe to call multiple times — only replaces if placeholder is still present.
     *
     * Con $conservarFaltantes, el marcador de una imagen que no se generó se queda (para reintentar). Si una imagen
     * interior existe pero su marcador ya no está y no aparece en el texto (borradores de antes del arreglo), se
     * inserta antes del 2.º / 4.º / 6.º subtítulo.
     */
    public function injectIntoBody(Post $post, bool $conservarFaltantes = false): void
    {
        $prompts = $post->image_prompts ?? [];
        $body    = (string) $post->body;

        foreach ([1 => 'interior_1', 2 => 'interior_2', 3 => 'interior_3'] as $num => $key) {
            $placeholder = "{{IMG{$num}}}";
            $storedPath  = $prompts["path_{$key}"] ?? null;
            $imgHtml     = $storedPath ? self::figura(Storage::disk('public')->url($storedPath), (string) ($prompts["alt_{$key}"] ?? $post->title)) : null;

            if (str_contains($body, $placeholder)) {
                if ($imgHtml) {
                    $body = str_replace($placeholder, $imgHtml, $body);
                } elseif (! $conservarFaltantes) {
                    $body = str_replace($placeholder, '', $body);
                }
                continue;
            }

            // Sin marcador: si la imagen existe y no está en el texto, va antes del subtítulo que le toca.
            if ($imgHtml && ! str_contains($body, basename($storedPath))) {
                $body = self::insertarAntesDeSubtitulo($body, $imgHtml, $num * 2);
            }
        }

        if (! $conservarFaltantes) {
            $body = preg_replace('/\{\{IMG\d+\}\}/', '', $body);
        }

        $post->update(['body' => $body]);
    }

    private static function figura(string $url, string $alt = ''): string
    {
        $alt = e($alt);

        return "<figure class=\"blog-img\"><img src=\"{$url}\" alt=\"{$alt}\" width=\"720\" height=\"405\" loading=\"lazy\" style=\"width:720px;max-width:100%;height:auto;\"></figure>";
    }

    /** Antes del n-ésimo <h2> (o del último si hay menos); sin subtítulos, al final. */
    private static function insertarAntesDeSubtitulo(string $body, string $html, int $n): string
    {
        preg_match_all('/<h2\b/i', $body, $m, PREG_OFFSET_CAPTURE);
        $h2 = $m[0];
        if ($h2 === []) {
            return $body . $html;
        }
        $pos = $h2[min($n, count($h2)) - 1][1];

        return substr($body, 0, $pos) . $html . substr($body, $pos);
    }

    // ──────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────

    private function ensureApiKey(): void
    {
        if (!config('services.openai.api_key')) {
            throw new \RuntimeException('OPENAI_API_KEY no configurada en .env');
        }
    }

    public static function model(): string
    {
        return config('services.openai.image_model') ?: self::IMAGE_MODEL;
    }

    private function callImageApi(int $postId, string $prompt, string $storagePath): string
    {
        $prompt = self::PROMPT_PREFIX . rtrim($prompt, '. ') . '. ' . self::PROMPT_SUFFIX;

        Log::info('GenerateBlogImagesAction: calling ' . self::model(), [
            'post_id' => $postId,
            'path'    => $storagePath,
            'prompt'  => substr($prompt, 0, 150),
        ]);

        $apiKey = config('services.openai.api_key');

        $response = Http::withToken($apiKey)
            ->timeout(120)
            ->post('https://api.openai.com/v1/images/generations', [
                'model'   => self::model(),
                'prompt'  => $prompt,
                // Pedimos el landscape estándar (válido en todos los GPT Image)
                // y recortamos exacto a 16:9 abajo con cover().
                'size'    => '1536x1024',
                'quality' => self::IMAGE_QUALITY,
                // Sin costo extra; "low" = más rápido. Default del modelo = high.
                'complexity' => 'low',
            ]);

        if (!$response->successful()) {
            $error = $response->json('error.message') ?? $response->body();
            throw new \RuntimeException(self::model() . " error ({$response->status()}): {$error}");
        }

        $b64 = $response->json('data.0.b64_json');

        if (!$b64) {
            throw new \RuntimeException(self::model() . ' did not return image data. Body: ' . substr($response->body(), 0, 400));
        }

        \App\Services\AI\AiUsageLogger::record(
            'blog.images',
            'openai',
            self::model(),
            (int) $response->json('usage.input_tokens', 0),
            (int) $response->json('usage.output_tokens', 0),
        );

        $imageData = base64_decode($b64);

        $manager = new ImageManager(new Driver());
        $resized  = $manager->read($imageData)
            ->cover(self::OUTPUT_WIDTH, self::OUTPUT_HEIGHT)
            ->toPng();

        Storage::disk('public')->put($storagePath, (string) $resized);

        return $storagePath;
    }

    /**
     * Nombre versionado por generación: reutilizar el mismo nombre dejaba la
     * imagen vieja cacheada en navegador/Cloudflare y "no se veía" el cambio.
     */
    private function newPath(int $postId, string $key): string
    {
        return "blog/{$postId}/{$key}-" . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) . '.png';
    }

    private function storePath(Post $post, string $key, string $path): void
    {
        $post->refresh();
        $prompts = $post->image_prompts ?? [];
        $old     = $prompts["path_{$key}"] ?? null;

        $prompts["path_{$key}"] = $path;
        $post->update(['image_prompts' => $prompts]);

        if ($old && $old !== $path) {
            // Si la imagen vieja ya estaba insertada en el body, apuntar a la nueva
            $oldUrl = Storage::disk('public')->url($old);
            $newUrl = Storage::disk('public')->url($path);
            if (str_contains($post->body ?? '', $oldUrl)) {
                $post->update(['body' => str_replace($oldUrl, $newUrl, $post->body)]);
            }

            Storage::disk('public')->delete($old);
        }
    }
}
