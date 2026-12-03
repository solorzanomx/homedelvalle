<?php

namespace App\Console\Commands;

use App\Models\MarketComparable;
use App\Models\MarketZone;
use App\Services\Market\MercadoEstadistica;
use App\Services\Market\ObservatorioV3;
use App\Services\Market\Portales\CasasYTerrenos;
use App\Services\Market\Portales\LectorPaginas;
use App\Services\Market\Portales\PropiedadesCom;
use App\Services\Market\Subtipo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Una vez (2026-12-03): clasifica las casas y oficinas ya guardadas en su subtipo (casa sola / en condominio / con
 * uso comercial; oficina / local) leyendo de nuevo su ficha, y recalcula las casillas del mes (casas = casas solas).
 * De paso corrige el "1 años" de relleno de Propiedades.com en las fichas que abre (ver market:revisar-antiguedad).
 */
class ClasificarSubtiposObservatorio extends Command
{
    protected $signature = 'market:clasificar-subtipos {--dry-run : solo cuenta y estima el costo}';

    protected $description = 'Observatorio: clasifica casas/oficinas guardadas en su subtipo (condominio, uso comercial, local) y recalcula el mes';

    public function handle(): int
    {
        $q = MarketComparable::whereIn('property_type', ['house', 'office'])->whereNotNull('portal')->whereNull('subtipo');
        $conLiga = (clone $q)->whereNotNull('source_url')->count();
        $this->line('Por clasificar: ' . (clone $q)->count() . " ({$conLiga} con ficha por abrir) · costo estimado ~$" . number_format($conLiga * 0.0012, 2) . ' USD');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $lector = new LectorPaginas();
        $portales = ['propiedades.com' => new PropiedadesCom(), 'casasyterrenos.com' => new CasasYTerrenos()];
        $cuenta = array_fill_keys(array_keys(Subtipo::NOMBRES), 0);
        $tocadas = [];
        $q->chunkById(60, function ($lote) use ($lector, $portales, &$cuenta, &$tocadas) {
            $urls = $lote->pluck('source_url')->filter()->all();
            $textos = $urls ? $lector->leer($urls, 20000) : [];
            foreach ($lote as $c) {
                $t = $c->source_url ? ($textos[$c->source_url] ?? '') : '';
                $f = $t !== '' && isset($portales[$c->portal]) ? $portales[$c->portal]->leerFicha($t) : [];
                $sub = Subtipo::detectar($c->property_type, $c->titulo, $f['descripcion'] ?? null);
                $cambios = ['subtipo' => $sub];
                if ($c->portal === 'propiedades.com' && (int) $c->age_years === 1 && $t !== '') {
                    $edad = $f['edad'] ?? null;
                    $cambios += ['age_years' => $edad, 'age_category' => MercadoEstadistica::categoriaEdad($edad, '')];
                }
                $c->update($cambios);
                $cuenta[$sub]++;
                $tocadas[$c->market_zone_id . '|' . $c->operation_type . '|' . $c->property_type] = true;
            }
            $this->line('  ' . array_sum($cuenta) . ' clasificados…');
        });
        $this->table(['Subtipo', 'Anuncios'], collect($cuenta)->map(fn ($n, $k) => [Subtipo::NOMBRES[$k], $n])->values()->all());

        $obs = new ObservatorioV3();
        foreach (array_keys($tocadas) as $k) {
            [$zonaId, $op, $tipo] = explode('|', $k);
            if ($zone = MarketZone::find($zonaId)) {
                $obs->calcular($zone, $op, $tipo);
                $this->line("  Recalculado: {$zone->name} · {$op} · {$tipo}");
                Cache::forget("precio_mercado.calibracion.{$zone->id}.{$tipo}");
            }
        }
        Cache::forget('precio_mercado.factor_condominio');
        $f = \App\Services\Market\PrecioMercado::factorCondominio();
        $this->line($f ? "Factor de condominio medido: ×{$f['factor']} ({$f['n']} casas en condominio)" : 'Factor de condominio: todavía sin datos suficientes');
        $this->info(sprintf('Listo. Costo ~$%.2f USD. Revisa Observatorio → Cierre del mes antes de publicar.', $lector->costoUsd()));

        return self::SUCCESS;
    }
}
