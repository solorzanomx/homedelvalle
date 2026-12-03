<?php

namespace App\Console\Commands;

use App\Models\MarketZone;
use App\Services\Market\MercadoEstadistica;
use App\Services\Market\ObservatorioV3;
use Illuminate\Console\Command;

/**
 * Observatorio v3 (2026-12-02): cada corrida hace UN trabajo pendiente del mes (zona × operación × tipo):
 * recolecta en Propiedades.com y Casas y Terrenos, guarda cada anuncio y calcula el mes (publica o retiene para
 * revisión en /admin/market/cierre). Cuando todo el mes está hecho no hace nada. Reemplaza a market:refresh
 * (Perplexity traía ~0 anuncios). docs/funcionalidades/observatorio-y-valuacion.md
 */
class ObservatorioMensual extends Command
{
    protected $signature = 'market:observatorio {--zona= : forzar una zona (id o nombre)} {--op=} {--tipo=} {--dry-run : solo dice qué toca}';

    protected $description = 'Observatorio v3: el siguiente trabajo del mes (anuncios reales de varios portales)';

    public function handle(MercadoEstadistica $mercado): int
    {
        if ($z = $this->option('zona')) {
            $zone = MarketZone::when(is_numeric($z), fn ($q) => $q->whereKey($z), fn ($q) => $q->where('name', 'like', "%{$z}%"))->first();
            $trabajo = $zone ? [$zone, $this->option('op') ?: 'sale', $this->option('tipo') ?: 'apartment'] : null;
        } else {
            $trabajo = ObservatorioV3::siguiente();
        }
        if (! $trabajo) {
            $this->info('Todo el mes está al día.');
            if (! $this->option('zona') && ! $this->option('dry-run') && ($n = \App\Support\AvisoCierreObservatorio::avisar())) {
                $this->line("   Aviso al equipo: {$n} casilla(s) esperan revisión.");
            }

            return self::SUCCESS;
        }
        [$zone, $op, $tipo] = $trabajo;
        $this->line("→ {$zone->name} · " . ($op === 'rent' ? 'renta' : 'venta') . " · {$tipo}");
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        $mercado->sincronizarCierresPropios();
        $res = (new ObservatorioV3())->correr($zone, $op, $tipo, fn ($m) => $this->line("   {$m}"));
        $this->line("   {$res['anuncios']} anuncios ({$res['nuevos']} nuevos, {$res['bajaron_precio']} bajaron de precio) · ~\${$res['costo']} USD");
        foreach ($res['casillas'] as $cat => [$n, $estado]) {
            $this->line("   {$cat}: n={$n} · {$estado}");
        }

        return self::SUCCESS;
    }
}
