<?php

namespace App\Services\AI\Providers;

use App\Contracts\AIProviderContract;
use App\Services\AI\AiUsageLogger;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnthropicProvider implements AIProviderContract
{
    private string $apiKey;
    private string $model;
    private int    $maxTokens;
    private float  $temperature;

    /** Fuentes web citadas en la última llamada con búsqueda web: [['url'=>…, 'title'=>…], …]. */
    public array $ultimasFuentes = [];
    /** Búsquedas web hechas en la última llamada ($10 USD por 1,000, aparte de los tokens). */
    public int $ultimasBusquedas = 0;

    /** Todas las ligas que devolvió la búsqueda web (citadas o no): para verificar que un dato venga de una página real. */
    public array $ultimasUrls = [];

    /** Texto de las páginas que se abrieron con web_fetch [url => texto]: para comprobar que un dato esté en la página. */
    public array $ultimosTextos = [];

    /** Tokens de la última llamada [entrada, salida] (para medir costo en pruebas). */
    public array $ultimosTokens = [0, 0];

    public function __construct()
    {
        $this->apiKey      = config('services.anthropic.api_key') ?? '';
        $this->model       = config('ai.anthropic.model', 'claude-sonnet-5-5');
        $this->maxTokens   = config('ai.anthropic.max_tokens', 4096);
        $this->temperature = config('ai.anthropic.temperature', 0.7);
    }

    public function complete(string $prompt, ?string $system = null, array $options = []): string
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('ANTHROPIC_API_KEY no configurada.');
        }

        $payload = [
            'model'      => $options['model']       ?? $this->model,
            'max_tokens' => $options['max_tokens']   ?? $this->maxTokens,
            'messages'   => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        if ($system) {
            $payload['system'] = $system;
        }

        // Modelos 5.x (Opus 5.5, Sonnet 5.5…) rechazan temperature/top_p con 400: solo se manda a los 4.x/3.x.
        if (self::aceptaTemperatura($payload['model'])) {
            $payload['temperature'] = $options['temperature'] ?? $this->temperature;
        }

        // output_config: esfuerzo de razonamiento y/o salida JSON con esquema (structured outputs)
        $outputConfig = [];
        if (!empty($options['effort'])) {
            $outputConfig['effort'] = $options['effort'];
        } elseif (preg_match('/^claude-(sonnet|haiku)-5/', $payload['model'])) {
            // Sonnet/Haiku 5.x piensan por default (effort high) y eso cuenta en max_tokens: sin effort
            // explícito se usa "low" (redacción/extracción), como recomienda la guía de migración.
            $outputConfig['effort'] = 'low';
        }
        if (!empty($options['json_schema'])) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $options['json_schema']];
        }
        if ($outputConfig) {
            $payload['output_config'] = $outputConfig;
        }

        $headers = [
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ];
        // Respaldo del servidor si el modelo declina por sus filtros de seguridad (Opus/Sonnet 5.5)
        if (preg_match('/^claude-(opus|sonnet)-5-5/', $payload['model'])) {
            $headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
            $payload['fallbacks'] = 'default';
        }

        // Búsqueda web del lado del servidor (investigación de mercado). Con dynamic filtering (20260209)
        // Claude filtra los resultados con código antes de leerlos.
        if (!empty($options['web_search'])) {
            $payload['tools'] = [array_merge(['type' => 'web_search_20260209', 'name' => 'web_search'], (array) $options['web_search'])];
        }
        // Leer páginas encontradas por la búsqueda (sin costo extra, solo tokens; respeta robots.txt, sin JavaScript)
        if (!empty($options['web_fetch'])) {
            $payload['tools'][] = array_merge(['type' => 'web_fetch_20260209', 'name' => 'web_fetch'], (array) $options['web_fetch']);
        }

        $this->ultimasFuentes = [];
        $this->ultimasBusquedas = 0;
        $contenido = [];
        $inTok = $outTok = 0;

        // pause_turn: el servidor pausó un turno largo de búsquedas → se reenvía lo recibido sin cambios
        // (sin agregar un mensaje "continúa") y el servidor sigue donde iba. Máx. 4 reanudaciones.
        for ($i = 0; $i < 5; $i++) {
            $response = Http::withHeaders($headers)->timeout($options['timeout'] ?? 300)
                ->post('https://api.anthropic.com/v1/messages', $payload);

            if ($response->failed()) {
                throw new RuntimeException('Anthropic API error: ' . $response->body());
            }
            if ($response->json('stop_reason') === 'refusal') {
                throw new RuntimeException('Claude declinó la solicitud (' . ($response->json('stop_details.category') ?? 'sin categoría') . ').');
            }
            // Con razonamiento, un max_tokens chico puede acabarse antes de escribir la respuesta:
            // mejor un error claro que devolver texto vacío o cortado sin aviso.
            if ($response->json('stop_reason') === 'max_tokens' && self::textoDe($response->json('content') ?? []) === '') {
                throw new RuntimeException('La respuesta de Claude se cortó: sube "Máx. tokens" del agente o baja su "Razonamiento" (' . ($options['_service'] ?? $payload['model']) . ').');
            }

            $inTok  += (int) $response->json('usage.input_tokens', 0);
            $outTok += (int) $response->json('usage.output_tokens', 0);
            $this->ultimasBusquedas += (int) $response->json('usage.server_tool_use.web_search_requests', 0);
            $bloques = $response->json('content') ?? [];
            $contenido = array_merge($contenido, $bloques);

            if ($response->json('stop_reason') !== 'pause_turn') {
                break;
            }
            $payload['messages'] = [$payload['messages'][0], ['role' => 'assistant', 'content' => $bloques]];
        }

        AiUsageLogger::record($options['_service'] ?? 'unknown', 'anthropic', $payload['model'], $inTok, $outTok);

        $this->ultimasFuentes = self::fuentesDe($contenido);
        $this->ultimasUrls = self::urlsDe($contenido);
        $this->ultimosTextos = self::textosFetchDe($contenido);
        $this->ultimosTokens = [$inTok, $outTok];

        // Tras una pausa, el texto final llega en la última respuesta; el de antes es narración intermedia.
        return self::textoDe(!empty($bloques) && $i > 0 ? $bloques : $contenido);
    }

    /**
     * Fuentes web: primero las citadas en el texto; si no hay citas (con dynamic filtering los
     * resultados llegan anidados en bloques de código), las páginas que devolvió la búsqueda.
     * Recorre toda la respuesta; solo http(s).
     */
    public static function fuentesDe(array $content): array
    {
        $citadas = $resultados = [];
        $recorrer = function ($nodo) use (&$recorrer, &$citadas, &$resultados) {
            if (!is_array($nodo)) return;
            foreach ((array) ($nodo['citations'] ?? []) as $c) {
                if (is_array($c) && !empty($c['url'])) $citadas[$c['url']] ??= $c['title'] ?? $c['url'];
            }
            if (($nodo['type'] ?? null) === 'web_search_result' && !empty($nodo['url'])) {
                $resultados[$nodo['url']] ??= $nodo['title'] ?? $nodo['url'];
            }
            foreach ($nodo as $k => $v) {
                if ($k !== 'citations' && is_array($v)) $recorrer($v);
            }
        };
        $recorrer($content);
        $f = [];
        foreach (($citadas ?: $resultados) as $url => $title) {
            if (preg_match('#^https?://#i', $url)) $f[] = ['url' => $url, 'title' => $title];
        }
        return $f;
    }

    /** Texto de cada página abierta con web_fetch, en cualquier nivel de la respuesta. */
    public static function textosFetchDe(array $content): array
    {
        $out = [];
        $recorrer = function ($nodo) use (&$recorrer, &$out) {
            if (! is_array($nodo)) {
                return;
            }
            if (($nodo['type'] ?? null) === 'web_fetch_result' && ! empty($nodo['url']) && is_string($nodo['content']['source']['data'] ?? null)
                && ($nodo['content']['source']['type'] ?? null) === 'text') {
                $out[$nodo['url']] = ($out[$nodo['url']] ?? '') . $nodo['content']['source']['data'];
            }
            foreach ($nodo as $v) {
                if (is_array($v)) {
                    $recorrer($v);
                }
            }
        };
        $recorrer($content);

        return $out;
    }

    /** Todas las URL http(s) de resultados de búsqueda y citas, en cualquier nivel de la respuesta. */
    public static function urlsDe(array $content): array
    {
        $urls = [];
        $recorrer = function ($nodo) use (&$recorrer, &$urls) {
            if (! is_array($nodo)) {
                return;
            }
            if (in_array($nodo['type'] ?? null, ['web_search_result', 'web_search_result_location', 'web_fetch_result'], true) && ! empty($nodo['url'])) {
                $urls[$nodo['url']] = true;
            }
            foreach ($nodo as $v) {
                if (is_array($v)) {
                    $recorrer($v);
                }
            }
        };
        $recorrer($content);

        return array_values(array_filter(array_keys($urls), fn ($u) => preg_match('#^https?://#i', $u)));
    }

    /** temperature solo en modelos anteriores a la generación 5 (la 5.x lo rechaza). */
    public static function aceptaTemperatura(string $model): bool
    {
        return (bool) preg_match('/^claude-(3|(opus|sonnet|haiku)-4)/', $model);
    }

    /**
     * Une los bloques de texto de la respuesta. Con razonamiento activo (siempre en Opus 5.5) el primer
     * bloque puede ser "thinking": leer content[0].text devolvía vacío.
     */
    public static function textoDe(array $content): string
    {
        return implode('', array_map(fn ($b) => $b['text'] ?? '', array_filter($content, fn ($b) => ($b['type'] ?? null) === 'text')));
    }

    /**
     * Completion con una imagen adjunta (lectura de identificaciones, etc.)
     * No es parte de AIProviderContract — es específico de Anthropic, los
     * llamadores que la necesiten deben pedir este provider directamente.
     */
    public function completeVision(string $imageBase64, string $mediaType, string $prompt, ?string $system = null, array $options = []): string
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('ANTHROPIC_API_KEY no configurada.');
        }

        $payload = [
            // Leer documentos va por defecto en el modelo de visión barato (Haiku 5.5), no en el general
            'model'      => $options['model']     ?? config('ai.anthropic.vision_model', 'claude-haiku-5-5'),
            'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
            'messages'   => [[
                'role'    => 'user',
                'content' => [
                    // PDF va como bloque 'document'; imágenes como 'image'.
                    ['type' => $mediaType === 'application/pdf' ? 'document' : 'image', 'source' => ['type' => 'base64', 'media_type' => $mediaType, 'data' => $imageBase64]],
                    ['type' => 'text', 'text' => $prompt],
                ],
            ]],
        ];

        if ($system) {
            $payload['system'] = $system;
        }
        if (self::aceptaTemperatura($payload['model'])) {
            $payload['temperature'] = $options['temperature'] ?? 0; // determinístico para extracción de datos
        } elseif (preg_match('/^claude-(sonnet|haiku|opus)-5/', $payload['model'])) {
            // 5.x: sin temperature; extraer datos no necesita pensar mucho → effort bajo (lo más barato)
            $payload['output_config'] = ['effort' => $options['effort'] ?? 'low'];
        }

        $response = Http::withHeaders([
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(120)->post('https://api.anthropic.com/v1/messages', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic API error: ' . $response->body());
        }
        if ($response->json('stop_reason') === 'refusal') {
            throw new RuntimeException('Claude declinó leer el documento (' . ($response->json('stop_details.category') ?? 'sin categoría') . ').');
        }
        if ($response->json('stop_reason') === 'max_tokens' && self::textoDe($response->json('content') ?? []) === '') {
            throw new RuntimeException('La lectura del documento se cortó (' . ($options['_service'] ?? $payload['model']) . ').');
        }

        AiUsageLogger::record(
            $options['_service'] ?? 'unknown',
            'anthropic',
            $payload['model'],
            (int) $response->json('usage.input_tokens', 0),
            (int) $response->json('usage.output_tokens', 0),
        );

        return self::textoDe($response->json('content') ?? []);
    }

    public function supportsWebSearch(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'anthropic';
    }
}
