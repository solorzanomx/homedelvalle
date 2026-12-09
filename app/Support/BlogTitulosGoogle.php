<?php

namespace App\Support;

use App\Models\Post;
use App\Services\AI\AIManager;
use Illuminate\Support\Facades\DB;

/**
 * Títulos para Google (2026-12-09, docs/funcionalidades/blog-aprendizaje.md).
 * Para artículos que Google muestra mucho y reciben pocos clics (BlogDesempeno::paraMejorarTitulo), la IA lee las
 * búsquedas reales por las que aparece el artículo y propone 2 títulos + descripciones. Alejandro elige una con un clic.
 * Solo cambia meta_title / meta_description: NUNCA el slug ni el título del artículo (H1). Guarda lo anterior y el CTR
 * de antes, para medir si funcionó.
 */
class BlogTitulosGoogle
{
    public function __construct(private readonly AIManager $ai) {}

    /** @param array $fila una fila de BlogDesempeno::porPost() */
    public function proponer(array $fila): array
    {
        /** @var Post $post */
        $post = $fila['post'];
        $consultas = DB::table('blog_search_queries')->where('post_id', $post->id)->orderByDesc('impresiones')->limit(12)->get()
            ->map(fn ($q) => "- \"{$q->consulta}\" ({$q->impresiones} impresiones, {$q->clics} clics, posición " . round((float) $q->posicion, 1) . ')')
            ->implode("\n") ?: '(sin datos de búsquedas)';
        $tipo = BlogDesempeno::TIPOS[$fila['tipo']] ?? 'blog';
        $mt = $post->meta_title ?: $post->title;
        $md = $post->meta_description ?: $post->excerpt;
        $prompt = <<<PROMPT
Eres especialista en SEO de Home del Valle (inmobiliaria boutique en Benito Juárez, CDMX). Este artículo aparece mucho en
Google pero casi nadie le da clic. Tu trabajo: proponer un título y una descripción para Google que consigan más clics de
la gente correcta (dueños con un inmueble en Benito Juárez), sin prometer lo que el artículo no da.

ARTÍCULO: «{$post->title}» (tema: {$tipo})
Título actual en Google: «{$mt}»
Descripción actual: «{$md}»
Últimos 90 días: {$fila['impresiones']} impresiones, {$fila['clics']} clics (CTR {$fila['ctr']} %), posición media {$fila['posicion']}.

BÚSQUEDAS REALES POR LAS QUE APARECE (las palabras exactas de la gente):
{$consultas}

REGLAS:
- Título máx. 60 caracteres, SIN "| Home del Valle" (se agrega solo). Usa las palabras de la búsqueda con más impresiones
  casi literal, al inicio si se puede. Responde la pregunta o promete algo concreto (cuánto cuesta, qué hacer, pasos, opciones).
- Descripción de 120 a 155 caracteres, de "tú", con el beneficio concreto y una razón para entrar (si el artículo tiene
  calculadora o herramienta, menciónala; "opinión de valor gratuita" si aplica, nunca "valuación gratuita").
- Conserva el año que trae el título actual (no lo cambies ni lo agregues). Sin cifras, porcentajes ni montos inventados.
  Nada de clickbait ni MAYÚSCULAS. No nombres portales.
- Dos opciones con enfoques distintos (ej. una pregunta directa, otra con la promesa concreta).

Devuelve SOLO JSON: {"opciones": [{"meta_title": "...", "meta_description": "...", "por_que": "una frase"}]}
PROMPT;

        $raw = $this->ai->agent('blog.titulos', $prompt);
        $opciones = [];
        if (preg_match('/\{.*\}/s', $raw, $m) && is_array($j = json_decode($m[0], true))) {
            foreach ($j['opciones'] ?? [] as $o) {
                $t = trim(preg_replace('/\s*[|·]\s*Home del Valle.*$/iu', '', (string) ($o['meta_title'] ?? '')));
                $d = trim((string) ($o['meta_description'] ?? ''));
                if ($t !== '' && $d !== '') {
                    $opciones[] = ['meta_title' => mb_substr($t, 0, 70), 'meta_description' => mb_substr($d, 0, 170), 'por_que' => trim((string) ($o['por_que'] ?? ''))];
                }
            }
        }
        $post->forceFill(['propuesta_titulos' => [
            'opciones' => array_slice($opciones, 0, 2), 'at' => now()->toDateTimeString(),
            'ctr' => $fila['ctr'], 'impresiones' => $fila['impresiones'], 'posicion' => $fila['posicion'],
        ]])->save();

        return $opciones;
    }

    /** Usa la opción $i: guarda lo anterior (con su CTR) y cambia solo meta_title / meta_description. */
    public static function aplicar(Post $post, int $i): bool
    {
        $o = $post->propuesta_titulos['opciones'][$i] ?? null;
        if (! $o) {
            return false;
        }
        $post->forceFill([
            'titulo_anterior' => [
                'meta_title' => $post->meta_title, 'meta_description' => $post->meta_description,
                'ctr' => $post->propuesta_titulos['ctr'] ?? null, 'impresiones' => $post->propuesta_titulos['impresiones'] ?? null,
                'at' => now()->toDateTimeString(),
            ],
            'meta_title' => $o['meta_title'],
            'meta_description' => $o['meta_description'],
            'titulo_aplicado_at' => now(),
            'propuesta_titulos' => null,
        ])->save();

        return true;
    }
}
