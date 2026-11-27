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

    public function __construct()
    {
        $this->apiKey      = config('services.anthropic.api_key') ?? '';
        $this->model       = config('ai.anthropic.model', 'claude-sonnet-4-6');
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

        $response = Http::withHeaders($headers)->timeout($options['timeout'] ?? 300)
            ->post('https://api.anthropic.com/v1/messages', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic API error: ' . $response->body());
        }
        if ($response->json('stop_reason') === 'refusal') {
            throw new RuntimeException('Claude declinó la solicitud (' . ($response->json('stop_details.category') ?? 'sin categoría') . ').');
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
            'model'      => $options['model']     ?? $this->model,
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
        }

        $response = Http::withHeaders([
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(120)->post('https://api.anthropic.com/v1/messages', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic API error: ' . $response->body());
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
