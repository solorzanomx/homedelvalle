<?php

namespace App\Console\Commands;

use App\Models\MarketComparable;
use App\Models\MarketZone;
use App\Services\Market\MercadoEstadistica;
use App\Services\Market\ObservatorioV3;
use App\Services\Market\Portales\LectorPaginas;
use App\Services\Market\Portales\PropiedadesCom;
use Illuminate\Console\Command;

/**
 * Una vez (2026-12-03): en Propiedades.com "1 años" es el valor de relleno de "Edad del inmueble" — casas de los 60
 * y deptos viejos salían como "Nuevo (0–5)" y bajaban el precio de lo nuevo. Vuelve a abrir esas fichas, deja la
 * antigüedad solo si la descripción dice preventa/estrenar y recalcula las casillas del mes de las zonas tocadas.
 */
class RevisarAntiguedadObservatorio extends Command
{
    protected $signature = 'market:revisar-antiguedad {--dry-run : solo cuenta y estima el costo}';

    protected $description = 'Observatorio: corrige anuncios de Propiedades.com con "1 años" (relleno del portal) y recalcula el mes';

    public function handle(): int
    {
        $q = MarketComparable::where('portal', 'propiedades.com')->where('age_years', 1)->whereNotNull('source_url');
        $total = (clone $q)->count();
        $this->line("Anuncios con \"1 años\": {$total} · costo estimado ~$" . number_format($total * 0.0012, 2) . ' USD');
        if ($this->option('dry-run') || ! $total) {
            return self::SUCCESS;
        }

        $lector = new LectorPaginas();
        $portal = new PropiedadesCom();
        $tocadas = [];
        $cuenta = ['nuevo' => 0, 'sin_antiguedad' => 0, 'no_abrio' => 0];
        $q->chunkById(60, function ($lote) use ($lector, $portal, &$tocadas, &$cuenta) {
            $textos = $lector->leer($lote->pluck('source_url')->all());
            foreach ($lote as $c) {
                $t = $textos[$c->source_url] ?? '';
                // No abrió: tampoco se le cree el "1 años"
                $edad = $t === '' ? null : ($portal->leerFicha($t)['edad'] ?? null);
                $cuenta['no_abrio'] += $t === '' ? 1 : 0;
                $c->update(['age_years' => $edad, 'age_category' => MercadoEstadistica::categoriaEdad($edad, ''), 'ficha_at' => now()]);
                $cuenta[$edad === 0 ? 'nuevo' : 'sin_antiguedad']++;
                $tocadas[$c->market_zone_id . '|' . $c->operation_type . '|' . $c->property_type] = true;
            }
            $this->line('  ' . ($cuenta['nuevo'] + $cuenta['sin_antiguedad']) . ' revisados…');
        });
        $this->line("Confirmados como nuevos (preventa/estrenar): {$cuenta['nuevo']} · ahora sin antigüedad: {$cuenta['sin_antiguedad']} (no abrieron: {$cuenta['no_abrio']})");

        $obs = new ObservatorioV3();
        foreach (array_keys($tocadas) as $k) {
            [$zonaId, $op, $tipo] = explode('|', $k);
            if ($zone = MarketZone::find($zonaId)) {
                $obs->calcular($zone, $op, $tipo);
                $this->line("  Recalculado: {$zone->name} · {$op} · {$tipo}");
            }
        }
        $this->info(sprintf('Listo. Costo ~$%.2f USD. Revisa Observatorio → Cierre del mes antes de publicar.', $lector->costoUsd()));

        return self::SUCCESS;
    }
}
