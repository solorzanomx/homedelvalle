<?php

namespace App\Support;

use App\Actions\Blog\GenerateBlogImagesAction;
use App\Models\FacebookPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Imagen de acuerdo al tema para los posts del plan sin foto propia, empezando por las fechas importantes
 * (2026-12-10, docs/funcionalidades/redes-plan-mensual.md). Alejandro: «que se pueda generar una imagen de acuerdo al
 * tema, por ejemplo las posadas».
 *
 * Claude escribe la escena (`prompt_imagen` en la lámina 0); aquí se genera en vertical 4:5 con el mismo modelo del
 * blog (OpenAI, GenerateBlogImagesAction::model) y, si falla (sin saldo = 429), con Gemini. Si los dos fallan, la
 * lámina sale tipográfica y en la pantalla de láminas quedan «Copiar prompt» / «Subir imagen» (como el blog).
 * Reglas de la escena: sin rostros, sin texto, Benito Juárez / CDMX, luz natural, estilo editorial.
 */
class RedesImagen
{
    private const PREFIJO = 'HARD CONSTRAINT — NO HUMAN FACES ANYWHERE: people only from behind, as silhouettes far away, or hands in close-up; prefer no people. Vertical 4:5 editorial photograph for a refined real estate magazine in Mexico City (Benito Juárez: Del Valle, Narvarte). Scene: ';

    private const SUFIJO = ' Photorealistic, natural light, soft warm tones, shallow depth of field, calm composition with empty space in the lower third for a headline. No text, no letters, no logos, no watermarks, no signage.';

    /** Genera la foto del tema y la deja en la lámina 0. @return string|null el motivo si no se pudo */
    public static function generar(FacebookPost $post, ?string $prompt = null, int $i = 0): ?string
    {
        $slides = (array) $post->slides;
        if (! isset($slides[$i])) {
            return 'No existe esa lámina.';
        }
        $prompt = trim((string) ($prompt ?? ($slides[$i]['prompt_imagen'] ?? '')));
        if ($prompt === '' && $i === 0 && $post->source_type === 'fecha' && $post->scheduled_at && ($f = FechasRedes::paraDia($post->scheduled_at))) {
            $prompt = $f['nombre'] . ' in Mexico City, at home or in the neighborhood: ' . $f['idea'];   // posts armados antes de esta función
        }
        if ($prompt === '' && $post->source_type === 'blog_post') {
            $prompt = 'A scene illustrating «' . ($slides[$i]['titulo'] ?? $post->title) . '» for homeowners in Benito Juárez, Mexico City';
        }
        if ($prompt === '') {
            return 'No hay descripción de la escena.';
        }
        $completo = self::PREFIJO . rtrim($prompt, '. ') . '.' . self::SUFIJO;
        $errores = [];
        foreach (['openai', 'gemini'] as $motor) {
            try {
                $bytes = $motor === 'openai' ? self::openai($completo) : self::gemini($completo);
                if ($bytes) {
                    $rel = RedesFotos::guardar($post, $bytes, 'tema-' . substr(md5($prompt . microtime()), 0, 6));
                    $slides[$i]['foto'] = $rel;
                    $slides[$i]['prompt_imagen'] = $prompt;
                    unset($slides[$i]['imagen_error']);
                    $post->update(['slides' => $slides]);

                    return null;
                }
            } catch (\Throwable $e) {
                $errores[] = $motor . ': ' . mb_substr($e->getMessage(), 0, 140);
            }
        }
        $motivo = implode(' · ', $errores) ?: 'El generador no devolvió imagen.';
        $slides[$i]['prompt_imagen'] = $prompt;
        $slides[$i]['imagen_error'] = $motivo;
        $post->update(['slides' => $slides]);
        Log::warning('RedesImagen: no se pudo generar', ['post_id' => $post->id, 'error' => $motivo]);

        return $motivo;
    }

    private static function openai(string $prompt): ?string
    {
        if (! ($key = config('services.openai.api_key'))) {
            throw new \RuntimeException('sin OPENAI_API_KEY');
        }
        $r = Http::withToken($key)->timeout(150)->post('https://api.openai.com/v1/images/generations', [
            'model' => GenerateBlogImagesAction::model(), 'prompt' => $prompt, 'size' => '1024x1536', 'quality' => 'medium',
        ]);
        if (! $r->successful()) {
            throw new \RuntimeException('(' . $r->status() . ') ' . ($r->json('error.message') ?? mb_substr($r->body(), 0, 200)));
        }

        return ($b = $r->json('data.0.b64_json')) ? base64_decode($b) : null;
    }

    private static function gemini(string $prompt): ?string
    {
        if (! ($key = config('services.google_ai.api_key'))) {
            throw new \RuntimeException('sin GOOGLE_AI_STUDIO_KEY');
        }
        $r = Http::withHeaders(['x-goog-api-key' => $key])->timeout(150)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-image-preview:generateContent', [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['image', 'text'], 'imageConfig' => ['aspectRatio' => '4:5']],
            ]);
        if (! $r->successful()) {
            throw new \RuntimeException('(' . $r->status() . ') ' . ($r->json('error.message') ?? mb_substr($r->body(), 0, 200)));
        }
        foreach ($r->json('candidates.0.content.parts', []) as $part) {
            if (! empty($part['inlineData']['data'])) {
                return base64_decode($part['inlineData']['data']);
            }
        }

        return null;
    }
}
