<?php

namespace App\Actions\FacebookPost;

use App\Models\FacebookPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenerateFacebookPostAction
{
    /** @param string $ejemplos textos de los posts que mejor han funcionado (piloto: aprende el estilo, 2026-12-08) */
    public function execute(FacebookPost $post, string $rawContent, string $ejemplos = ''): ?string
    {
        $apiKey = config('services.anthropic.api_key');

        if (!$apiKey) {
            throw new \RuntimeException('ANTHROPIC_API_KEY no configurada en .env');
        }

        $permitidos = implode(', ', FacebookPost::HASHTAGS);

        // Post de un inmueble (desde su ficha): le habla a quien busca, con los datos reales del inmueble (2026-12-08)
        $cerrado = in_array($post->propiedad()?->status, ['reserved', 'sold', 'rented'], true);
        $publico = $post->source_type === 'property' && $cerrado
            ? 'Este post es PRUEBA SOCIAL de un inmueble que ya se reservó, vendió o rentó: le hablas al DUEÑO de la zona que piensa vender o rentar. Usa solo los datos que te doy, sin precio ni dirección.'
            : ($post->source_type === 'property'
            ? 'Este post presenta un INMUEBLE REAL: le hablas a quien busca comprar o rentar en Benito Juárez. Usa solo los datos que te doy (el precio tal cual, sin inventar nada más) y nunca pongas la dirección exacta.'
            : 'Le hablas al DUEÑO de un inmueble (casa, departamento o predio) o a quien heredó uno.');

        $systemPrompt = <<<SYSTEM
Escribes las publicaciones de Facebook e Instagram de Home del Valle, inmobiliaria boutique en Benito Juárez, CDMX
(Del Valle, Narvarte, Nápoles, Portales, Xoco…). {$publico}
Reglas de la marca (obligatorias):
- Siempre de "tú". Tono seguro y cercano, nada de exageraciones ni "¡increíble oportunidad!".
- Se dice "opinión de valor" (gratuita); nunca "valuación gratuita" ni "avalúo gratis".
- Cero cifras, porcentajes, plusvalías o precios inventados. Si el artículo trae un dato, puedes citarlo tal cual; si no, no pongas números.
- Nunca menciones portales inmobiliarios por nombre.
- Si hablas de comisión, es 5%. Tiempo de venta: 45 a 60 días.
- Impuestos (ISR, ISAI) sin montos: "lo calcula tu notario".
Responde EXCLUSIVAMENTE con un objeto JSON válido. Sin markdown, sin bloques de código, sin texto adicional.
SYSTEM;

        $aprendido = $ejemplos !== ''
            ? "\n\nTEXTOS QUE MEJOR HAN FUNCIONADO EN NUESTRAS REDES (más leads y clics). Imita su estilo y su manera de enganchar, sin copiarlos:\n{$ejemplos}\n"
            : '';

        $userPrompt = <<<USER
Con este contenido, escribe una publicación para redes:{$aprendido}

---
{$rawContent}
---

Devuelve este JSON:
{
  "headline": "Título para la IMAGEN: máximo 8 palabras, una pregunta o promesa concreta del lector",
  "subheadline": "Complemento para la imagen, máximo 12 palabras",
  "body_text": "1 oración de apoyo para la imagen, máximo 22 palabras",
  "caption": "Texto del post: 2 a 4 líneas cortas. La primera engancha con la situación del lector en tú; luego una idea útil del contenido; termina invitando a leer el artículo completo o a pedir su opinión de valor. Máximo 300 caracteres. SIN liga (se agrega sola) y SIN hashtags.",
  "hashtags": ["de 4 a 6, elegidos SOLO de esta lista: {$permitidos}"],
  "bg_prompt": "Escena en inglés para una foto de fondo fotorrealista en CDMX relacionada al tema, sin texto, sin rostros, luz natural"
}
USER;

        // Antes: llamada directa a claude-opus-4-6 ($5/$25) leyendo content.0.text — con un modelo que
        // piensa primero eso devolvía vacío. Ahora pasa por el conector: Sonnet 5.5, razonamiento bajo
        // ($2/$10), lectura por tipo de bloque (2026-11-29, docs/funcionalidades/agentes-ia-sonnet-5-5.md).
        try {
            $text = (new \App\Services\AI\Providers\AnthropicProvider())->complete($userPrompt, $systemPrompt, [
                'model' => 'claude-sonnet-5-5', 'max_tokens' => 3000, 'effort' => 'low', '_service' => 'facebook.post',
            ]);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException('Claude API error: ' . $e->getMessage());
        }
        $text = preg_replace('/^```(?:json)?\s*/i', '', trim($text));
        $text = preg_replace('/\s*```$/', '', $text);

        $data = json_decode(trim($text), true);

        if (!is_array($data)) {
            Log::error('GenerateFacebookPostAction: invalid JSON from Claude', ['raw' => substr($text, 0, 500)]);
            throw new \RuntimeException('Claude no devolvió JSON válido.');
        }

        $post->update([
            'headline'    => $data['headline'] ?? null,
            'subheadline' => $data['subheadline'] ?? null,
            'body_text'   => $data['body_text'] ?? null,
            'caption'     => $data['caption'] ?? null,
            // Solo de la lista permitida (antes salían "InmueblesDF", "BieneRaices"…)
            'hashtags'    => array_values(array_slice(array_intersect(
                array_map(fn ($h) => ltrim(trim((string) $h), '#'), (array) ($data['hashtags'] ?? [])),
                FacebookPost::HASHTAGS
            ), 0, 6)) ?: ['HomeDelValle', 'BenitoJuarez', 'BienesRaicesCDMX'],
        ]);

        Log::info('GenerateFacebookPostAction: generated', ['post_id' => $post->id]);

        return $data['bg_prompt'] ?? null;
    }
}
