<?php

namespace App\Console\Commands;

use App\Models\MarketZone;
use App\Services\AI\Providers\AnthropicProvider;
use App\Services\Market\MercadoEstadistica;
use App\Services\Market\PerplexityMarketService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Prueba lado a lado de fuentes del Observatorio (2026-12-02): la misma zona con Perplexity (lo de hoy) y con
 * Claude + búsqueda web limitada a portales. NO guarda nada: solo cuenta anuncios, descartes, liga verificada,
 * mediana y costo, para decidir con datos. docs/funcionalidades/observatorio-y-valuacion.md
 */
class CompararFuentesMercado extends Command
{
    protected $signature = 'market:comparar-fuentes {zona : id o parte del nombre de la zona} {--op=sale : sale|rent} {--tipo=apartment : apartment|house|office} {--solo= : perplexity|claude} {--sin-fetch : Claude solo busca, no abre páginas}';

    protected $description = 'Compara Perplexity vs Claude (búsqueda web en portales) para una zona, sin guardar nada';

    public const PORTALES = ['inmuebles24.com', 'lamudi.com.mx', 'propiedades.com', 'vivanuncios.com.mx', 'casasyterrenos.com', 'inmuebles.mercadolibre.com.mx'];

    public function handle(PerplexityMarketService $perplexity): int
    {
        $z = $this->argument('zona');
        $zone = MarketZone::with('colonias')->when(is_numeric($z), fn ($q) => $q->whereKey($z), fn ($q) => $q->where('name', 'like', "%{$z}%"))->first();
        if (! $zone) {
            $this->error('No encontré esa zona.');

            return self::FAILURE;
        }
        $op = $this->option('op') === 'rent' ? 'rent' : 'sale';
        $tipo = in_array($this->option('tipo'), ['apartment', 'house', 'office'], true) ? $this->option('tipo') : 'apartment';
        $this->info("Zona: {$zone->name} · " . ($op === 'rent' ? 'renta' : 'venta') . " · {$tipo}");

        $filas = [];
        if ($this->option('solo') !== 'claude') {
            $t = microtime(true);
            $raw = $perplexity->zoneListingsRaw($zone, $tipo, $op);
            file_put_contents(storage_path('logs/comparar-fuentes-perplexity.txt'), $raw);
            [$ok, $desc] = MercadoEstadistica::evaluar($zone, $op, $raw);
            $conLiga = count(array_filter($ok, fn ($a) => $a['url']));
            $filas[] = $this->fila('Perplexity', $ok, $desc, $conLiga . ' (sin verificar)', 1, null, microtime(true) - $t);
        }
        if ($this->option('solo') !== 'perplexity') {
            $t = microtime(true);
            $prov = new AnthropicProvider();
            $raw = $prov->complete($this->prompt($zone, $op, $tipo), null, [
                'model' => 'claude-sonnet-5-5', 'max_tokens' => 16000, 'effort' => 'medium', 'timeout' => 420,
                '_service' => 'market.fetch.claude_prueba',
                'web_search' => [
                    'max_uses' => 10, 'allowed_domains' => self::PORTALES,
                    'user_location' => ['type' => 'approximate', 'city' => 'Mexico City', 'country' => 'MX', 'timezone' => 'America/Mexico_City'],
                ],
                'web_fetch' => $this->option('sin-fetch') ? null : ['max_uses' => 15, 'allowed_domains' => self::PORTALES, 'max_content_tokens' => 12000],
            ]);
            file_put_contents(storage_path('logs/comparar-fuentes-claude.txt'), $raw);
            // Sin verificar liga primero (para ver cuántos trae) y luego exigiendo que la liga venga de la búsqueda
            [$okTodo, $descTodo] = MercadoEstadistica::evaluar($zone, $op, $raw);
            [$ok, $desc] = MercadoEstadistica::evaluar($zone, $op, $raw, $prov->ultimasUrls);
            [$in, $out] = $prov->ultimosTokens;
            // Sonnet 5.5: $2 / $10 por millón (entrada/salida) + $10 por 1,000 búsquedas (precios de docs, dic-2026)
            $costo = $in / 1e6 * 2 + $out / 1e6 * 10 + $prov->ultimasBusquedas * 0.01;
            $filas[] = $this->fila('Claude (sin verificar liga)', $okTodo, $descTodo, (string) count(array_filter($okTodo, fn ($a) => $a['url'])), $prov->ultimasBusquedas, null, 0);
            $filas[] = $this->fila('Claude (liga verificada)', $ok, $desc, count($ok) . ' de ' . count($prov->ultimasUrls) . ' ligas reales', $prov->ultimasBusquedas, $costo, microtime(true) - $t);
            $this->line('Dominios encontrados: ' . collect($prov->ultimasUrls)->map(fn ($u) => parse_url($u, PHP_URL_HOST))->countBy()->map(fn ($n, $h) => "{$h}={$n}")->implode(', '));
        }

        $this->table(['Fuente', 'Trajo', 'Válidos', 'Con liga', 'Sin m²/precio', 'Precio absurdo', 'Fuera de zona', 'Liga no real', 'Mediana $/m² (nuevo/semi/antiguo)', 'Búsquedas', 'Costo USD', 'Seg.'], $filas);

        return self::SUCCESS;
    }

    private function fila(string $fuente, array $ok, array $d, string $conLiga, int $busquedas, ?float $costo, float $seg): array
    {
        $med = collect(['new', 'mid', 'old'])->map(function ($c) use ($ok) {
            $v = collect($ok)->where('categoria', $c)->pluck('pm2');
            $st = MercadoEstadistica::estadisticas($v);

            return $st['n'] ? '$' . number_format($st['mediana']) . " (n={$st['n']})" : '—';
        })->implode(' / ');

        return [$fuente, $d['total'], count($ok), $conLiga, $d['sin_precio_o_m2'], $d['precio_absurdo'], $d['colonia_fuera_de_zona'], $d['liga_no_verificada'],
            $med, $busquedas, $costo === null ? '—' : '$' . number_format($costo, 3), $seg ? round($seg) : '—'];
    }

    private function prompt(MarketZone $zone, string $op, string $tipo): string
    {
        $tipoTxt = ['apartment' => 'departamentos', 'house' => 'casas', 'office' => 'locales comerciales y oficinas'][$tipo];
        $opTxt = $op === 'rent' ? 'en RENTA (precio mensual)' : 'en VENTA';
        $precio = $op === 'rent' ? '"precio_renta": renta mensual en MXN' : '"precio": precio de lista en MXN';
        $colonias = $zone->colonias->pluck('name')->implode(', ');

        return <<<TXT
Busca anuncios ACTUALES de {$tipoTxt} {$opTxt} en estas colonias de la alcaldía Benito Juárez, Ciudad de México: {$colonias}.
Busca en los portales inmobiliarios (Inmuebles24, Lamudi, Propiedades.com, Vivanuncios, Casas y Terrenos, Mercado Libre). Haz varias búsquedas (por colonia y por portal) para juntar la mayor cantidad de anuncios DISTINTOS, hasta 40.
Las páginas de RESULTADOS de un portal (listados por colonia) suelen traer muchos anuncios con precio y m² a la vez: ábrelas con web_fetch y extrae cada anuncio con su liga. Si un portal no se deja abrir, sigue con otro.

Reglas:
- Solo anuncios individuales que hayas visto en los resultados, con su liga directa. Nunca inventes ni completes datos: si un anuncio no muestra precio o m² de construcción, no lo incluyas.
- Moneda MXN (si está en dólares, omítelo). m² de CONSTRUCCIÓN, no de terreno.
- Solo de esas colonias; si el anuncio es de otra colonia, omítelo.

Responde SOLO con un arreglo JSON, sin texto antes ni después. Cada elemento:
- {$precio}
- "m2": metros cuadrados de construcción
- "antiguedad": años desde construcción o null
- "condicion": nuevo / seminuevo / usado / a remodelar
- "recamaras": número o null
- "colonia": colonia del anuncio
- "url": liga directa al anuncio
- "fuente": nombre del portal
TXT;
    }
}
