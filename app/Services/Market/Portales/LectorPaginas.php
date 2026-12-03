<?php

namespace App\Services\Market\Portales;

use App\Services\AI\AiUsageLogger;
use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Abre páginas de portales con la herramienta web_fetch de Claude (2026-12-02, Observatorio v3).
 * Los portales rechazan la descarga directa (403), pero el lector de Anthropic sí entra a Propiedades.com y
 * Casas y Terrenos. Claude SOLO abre la página ("responde OK"): el texto lo lee el CRM con reglas fijas
 * (Portal::leerListado/leerFicha), así no hay datos interpretados ni inventados por la IA.
 *
 * Varias páginas en paralelo (Http::pool), cada una en su propia llamada de Haiku 5.5 con 1 web_fetch.
 * Costo ~10–25 mil tokens por página ≈ $0.001–0.003 USD.
 */
class LectorPaginas
{
    public const MODELO = 'claude-haiku-5-5';
    public const PARALELO = 6;

    public int $tokensEntrada = 0;
    public int $tokensSalida = 0;
    public int $paginas = 0;
    public int $fallidas = 0;

    /**
     * @param  string[]  $urls
     * @return array<string, string>  url => texto ('' si no abrió)
     * @param  bool  $fresca  true = sin copia guardada del lector (precios del día; tarda un poco más). Las fichas
     *                        pueden venir de copia: la antigüedad no cambia.
     */
    public function leer(array $urls, int $maxTokensPagina = 40000, bool $fresca = false): array
    {
        // Algunas páginas fallan al azar (~1 de 5 en pruebas): un segundo intento a las que no abrieron
        $out = $this->leerUnaVez($urls, $maxTokensPagina, $fresca);
        $fallidas = array_keys(array_filter($out, fn ($t) => $t === ''));
        if ($fallidas) {
            $this->fallidas -= count($fallidas);
            $out = array_merge($out, $this->leerUnaVez($fallidas, $maxTokensPagina, $fresca));
        }

        return $out;
    }

    private function leerUnaVez(array $urls, int $maxTokensPagina, bool $fresca): array
    {
        $key = (string) config('services.anthropic.api_key');
        $out = [];
        foreach (array_chunk(array_values(array_unique($urls)), self::PARALELO) as $lote) {
            $respuestas = Http::pool(fn (Pool $pool) => array_map(fn ($url) => $pool->as($url)
                ->withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json'])
                ->timeout(180)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => self::MODELO,
                    'max_tokens' => 1500,
                    'output_config' => ['effort' => 'low'],
                    'messages' => [['role' => 'user', 'content' => "Abre esta página con web_fetch y responde solo OK: {$url}"]],
                    'tools' => [array_merge([
                        'type' => 'web_fetch_20260309', 'name' => 'web_fetch', 'max_uses' => 1,
                        'max_content_tokens' => $maxTokensPagina, 'allowed_callers' => ['direct'],
                        'allowed_domains' => [parse_url($url, PHP_URL_HOST)],
                    ], $fresca ? ['use_cache' => false] : [])],
                ]), $lote));

            foreach ($lote as $url) {
                $r = $respuestas[$url] ?? null;
                if (! $r instanceof \Illuminate\Http\Client\Response || $r->failed()) {
                    $this->fallidas++;
                    $out[$url] = '';
                    Log::info('LectorPaginas: no abrió', ['url' => $url, 'error' => $r instanceof \Illuminate\Http\Client\Response ? mb_substr($r->body(), 0, 200) : (is_object($r) ? get_class($r) : 'sin respuesta')]);

                    continue;
                }
                $in = (int) $r->json('usage.input_tokens', 0);
                $outTok = (int) $r->json('usage.output_tokens', 0);
                $this->tokensEntrada += $in;
                $this->tokensSalida += $outTok;
                AiUsageLogger::record('market.portales.lector', 'anthropic', self::MODELO, $in, $outTok);
                $textos = AnthropicProvider::textosFetchDe($r->json('content') ?? []);
                $texto = implode("\n", $textos);
                $out[$url] = $texto;
                $texto === '' ? $this->fallidas++ : $this->paginas++;
            }
        }

        return $out;
    }

    /** Haiku 5.5: $0.10 / $0.50 por millón (prompts < 100 mil tokens) — docs, dic-2026. */
    public function costoUsd(): float
    {
        return $this->tokensEntrada / 1e6 * 0.10 + $this->tokensSalida / 1e6 * 0.50;
    }
}
