<?php

namespace App\Console\Commands;

use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\Portales\RecolectorPortales;
use Illuminate\Console\Command;

/**
 * Observatorio v3 — Paso 1 (2026-12-02): recolecta anuncios de varios portales para una zona y los compara con lo
 * que se publica hoy. NO guarda nada. docs/funcionalidades/observatorio-y-valuacion.md
 */
class RecolectarPortales extends Command
{
    protected $signature = 'market:recolectar {zona : id o parte del nombre} {--op=sale : sale|rent} {--tipo=apartment : apartment|house|office|land} {--paginas=2} {--fichas=999 : fichas máximas por colonia y portal}';

    protected $description = 'Observatorio v3: anuncios de Propiedades.com y Casas y Terrenos por colonia, con antigüedad y sin repetidos (sin guardar)';

    public function handle(): int
    {
        $z = $this->argument('zona');
        $zone = MarketZone::with('colonias')->when(is_numeric($z), fn ($q) => $q->whereKey($z), fn ($q) => $q->where('name', 'like', "%{$z}%"))->first();
        if (! $zone) {
            $this->error('No encontré esa zona.');

            return self::FAILURE;
        }
        $op = $this->option('op') === 'rent' ? 'rent' : 'sale';
        $tipo = $this->option('tipo');
        $t = microtime(true);
        $this->info("Zona: {$zone->name} · " . ($op === 'rent' ? 'renta' : 'venta') . " · {$tipo} · {$zone->colonias->count()} colonias");

        $r = new RecolectorPortales();
        $anuncios = $r->recolectar($zone, $op, $tipo, (int) $this->option('paginas'), (int) $this->option('fichas'), fn ($m) => $this->line("  {$m}"));

        $this->newLine();
        $this->line('<comment>Anuncios leídos por colonia</comment>');
        $this->table(['Colonia', 'Propiedades.com', 'Casas y Terrenos'], collect($r->paginasPorColonia)->map(fn ($p, $c) => [$c, $p['propiedades.com'] ?? 0, $p['casasyterrenos.com'] ?? 0])->values()->all());

        $conEdad = collect($anuncios)->whereNotNull('edad')->count();
        $retirados = collect($anuncios)->where('disponible', false)->count();
        $this->line('<comment>Limpieza</comment>  ' . collect($r->descartes)->map(fn ($n, $k) => "{$k}: {$n}")->implode(' · '));
        $this->line("Anuncios limpios: " . count($anuncios) . " · con antigüedad: {$conEdad} · ya no disponibles (probable venta): {$retirados}");

        $oficial = MarketZoneSnapshot::oficialesDeZona($zone->id)[$op][$tipo === 'land' ? 'land' : $tipo] ?? [];
        $fmt = fn ($v) => $v ? '$' . number_format($v) : '—';
        $this->newLine();
        $this->line('<comment>Resultado vs. lo publicado hoy ($/m²)</comment>');
        $this->table(['Antigüedad', 'Anuncios', 'Portales', 'Mediana', 'Mitad central (p25–p75)', 'Publicado hoy', 'Diferencia'],
            collect(RecolectorPortales::resumen($anuncios))->map(function ($x) use ($oficial, $fmt) {
                $hoy = $x['cat'] && $x['cat'] !== '*' ? ($oficial[$x['cat']] ?? null) : null;
                $dif = $hoy && $x['mediana'] ? round(($x['mediana'] / $hoy->price_m2_avg - 1) * 100) . '%' : '—';

                return [$x['categoria'], $x['n'], $x['fuentes'], $fmt($x['mediana']), $x['n'] ? $fmt($x['p25']) . ' – ' . $fmt($x['p75']) : '—',
                    $hoy ? $fmt($hoy->price_m2_avg) . ($hoy->es_anuncios_reales ? " (n={$hoy->sample_size})" : ' (estimado)') : '—', $dif];
            })->all());

        $l = $r->lector();
        $this->line(sprintf('Páginas abiertas: %d · no abrieron: %d · tokens %s · costo ~$%.3f USD · %d s',
            $l->paginas, $l->fallidas, number_format($l->tokensEntrada), $l->costoUsd(), microtime(true) - $t));
        file_put_contents(storage_path('logs/recolectar-' . \Illuminate\Support\Str::slug($zone->name) . "-{$op}-{$tipo}.json"), json_encode($anuncios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
