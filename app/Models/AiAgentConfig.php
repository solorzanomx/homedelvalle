<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AiAgentConfig extends Model
{
    protected $fillable = [
        'key', 'label', 'description',
        'provider', 'model', 'max_tokens', 'temperature', 'is_active',
        // Esfuerzo de razonamiento (Claude 5.x: low|medium|high|xhigh|max). null = default del modelo (high).
        'effort',
    ];

    public const EFFORTS = [
        'low' => 'Bajo — rápido y barato (redacción, clasificación)',
        'medium' => 'Medio — tareas con varios pasos',
        'high' => 'Alto — razonamiento profundo (más costo)',
        'xhigh' => 'Muy alto — lo más difícil (mucho más costo)',
    ];

    protected $casts = [
        'max_tokens'  => 'integer',
        'temperature' => 'float',
        'is_active'   => 'boolean',
    ];

    /** Available models per provider — used in admin UI dropdowns */
    public static array $providerModels = [
        'anthropic'  => [
            'claude-opus-5-5'           => 'Claude Opus 5.5 (el más nuevo y potente)',
            'claude-sonnet-5-5'         => 'Claude Sonnet 5.5 (nuevo, equilibrado)',
            'claude-haiku-5-5'          => 'Claude Haiku 5.5 (nuevo, económico)',
            'claude-opus-4-6'           => 'Claude Opus 4.6 (más potente)',
            'claude-sonnet-4-6'         => 'Claude Sonnet 4.6 (equilibrado)',
            'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (más económico)',
        ],
        'perplexity' => [
            'sonar'            => 'Sonar (rápido, económico)',
            'sonar-pro'        => 'Sonar Pro (más preciso)',
            'sonar-reasoning'  => 'Sonar Reasoning (razonamiento)',
        ],
        'openai' => [
            'gpt-4o'      => 'GPT-4o (potente)',
            'gpt-4o-mini' => 'GPT-4o Mini (económico)',
            'dall-e-3'    => 'DALL-E 3 — $0.04/img standard · $0.08 HD',
            'dall-e-2'    => 'DALL-E 2 — $0.02/img (menor calidad)',
        ],
    ];

    /** Return options array for a given agent key. Direct DB query — no serialization risk. */
    public static function optionsFor(string $key): array
    {
        $model = static::where('key', $key)->where('is_active', true)->first();

        if (!$model) {
            return [];
        }

        return [
            'provider'    => $model->provider,
            'model'       => $model->model,
            'max_tokens'  => $model->max_tokens,
            'temperature' => $model->temperature,
        ] + ($model->effort ? ['effort' => $model->effort] : []);
    }

    /** Flush legacy cache keys from previous versions */
    protected static function booted(): void
    {
        static::saved(function (self $config) {
            Cache::forget("ai_agent:{$config->key}");
        });
    }
}
