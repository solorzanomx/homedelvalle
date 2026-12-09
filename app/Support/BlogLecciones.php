<?php

namespace App\Support;

use App\Models\Post;
use App\Services\AI\AIManager;
use Illuminate\Support\Facades\Log;

/**
 * Lecciones de las correcciones (2026-12-09, docs/funcionalidades/blog-aprendizaje.md).
 *
 * Cuando un borrador se marca «✓ revisado», se compara el texto que escribió la IA (posts.body_ia) con el que quedó
 * después de la revisión. Claude resume qué se corrigió en reglas GENERALES (que sirvan para otros artículos) y se
 * suman a las lecciones de la campaña, que ya entran al prompt de cada borrador y del mapa de temas.
 * Así cada corrección enseña. Lo corre `blog:lecciones` (cada 30 min), nunca un request web.
 */
class BlogLecciones
{
    /** Máximo de líneas de lecciones que se guardan (las más recientes): el prompt no debe crecer sin fin. */
    public const MAX_LINEAS = 60;

    public function __construct(private readonly AIManager $ai) {}

    /** Párrafos que cambiaron: [quitados o cambiados de la IA, agregados o cambiados en la revisión]. */
    public static function diferencias(string $antes, string $despues): array
    {
        $parrafos = function (string $html): array {
            preg_match_all('#<(p|li|h2|h3)[^>]*>(.*?)</\1>#is', $html, $m);

            return array_values(array_filter(array_map(fn ($t) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES))), $m[2])));
        };
        $a = $parrafos($antes);
        $b = $parrafos($despues);

        return [array_values(array_diff($a, $b)), array_values(array_diff($b, $a))];
    }

    /** @return list<string> lecciones nuevas que se agregaron */
    public function extraer(Post $post): array
    {
        $post->loadMissing('campaign', 'category');
        if (! $post->body_ia || ! $post->campaign) {
            $post->forceFill(['lecciones_at' => now()])->save();

            return [];
        }
        [$quitado, $agregado] = self::diferencias($post->body_ia, (string) $post->body);
        if (! $quitado && ! $agregado) {
            $post->forceFill(['lecciones_at' => now()])->save();

            return [];
        }

        $lista = fn (array $xs) => mb_substr(implode("\n", array_map(fn ($x) => '- ' . $x, $xs)), 0, 7000);
        $existentes = trim((string) $post->campaign->lecciones) ?: '(ninguna)';
        $prompt = <<<PROMPT
Eres el editor jefe del blog de Home del Valle (inmobiliaria en Benito Juárez, CDMX). Un editor humano corrigió un
borrador que escribió la IA. Abajo están los párrafos que la IA escribió y que el editor quitó o cambió, y los párrafos
como quedaron después de la corrección.

Tu tarea: deducir QUÉ REGLAS GENERALES siguió el editor, para que la IA no repita esos errores en los próximos artículos.

Reglas para tu respuesta:
- Máximo 3 lecciones. Cada una en una frase corta, imperativa, de máximo 200 caracteres, en español.
- Solo reglas que sirvan para OTROS artículos (nada específico de este tema, colonia o título).
- No repitas ni reformules lecciones que ya existen (abajo). Si no hay nada nuevo que aprender, devuelve una lista vacía.
- No inventes: la regla debe notarse claramente en las correcciones.

LECCIONES QUE YA EXISTEN:
{$existentes}

ARTÍCULO: «{$post->title}»

LO QUE ESCRIBIÓ LA IA (quitado o cambiado):
{$lista($quitado)}

CÓMO QUEDÓ DESPUÉS DE LA REVISIÓN (agregado o cambiado):
{$lista($agregado)}

Devuelve SOLO JSON: {"lecciones": ["...", "..."]}
PROMPT;

        try {
            $raw = $this->ai->agent('blog.lecciones', $prompt);
        } catch (\Throwable $e) {
            Log::warning('BlogLecciones: falló la IA', ['post_id' => $post->id, 'error' => $e->getMessage()]);

            return [];   // se reintenta en la siguiente corrida (lecciones_at sigue vacío)
        }

        $nuevas = self::parsear($raw);
        $actuales = mb_strtolower((string) $post->campaign->lecciones);
        $agregadas = [];
        foreach ($nuevas as $l) {
            if (mb_strlen($l) < 15 || str_contains($actuales, mb_strtolower(mb_substr($l, 0, 40)))) {
                continue;
            }
            $agregadas[] = $l;
        }
        if ($agregadas) {
            $lineas = array_values(array_filter(preg_split('/\R/', (string) $post->campaign->lecciones), fn ($x) => trim($x) !== ''));
            foreach ($agregadas as $l) {
                $lineas[] = '- ' . $l . ' (de «' . mb_substr($post->title, 0, 50) . '»)';
            }
            $post->campaign->update(['lecciones' => implode("\n", array_slice($lineas, -self::MAX_LINEAS))]);
        }
        $post->forceFill(['lecciones_at' => now()])->save();

        return $agregadas;
    }

    /** @return list<string> */
    public static function parsear(string $raw): array
    {
        if (preg_match('/\{.*\}/s', $raw, $m)) {
            $j = json_decode($m[0], true);
            if (is_array($j['lecciones'] ?? null)) {
                return array_values(array_filter(array_map(fn ($x) => trim((string) $x), $j['lecciones'])));
            }
        }

        return [];
    }
}
