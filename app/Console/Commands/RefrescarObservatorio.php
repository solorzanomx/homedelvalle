<?php

namespace App\Console\Commands;

use App\Models\MarketUpdateRun;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\MercadoEstadistica;
use Illuminate\Console\Command;

/**
 * Observatorio v2 (2026-11-29): actualiza UNA zona+operación por corrida, de forma síncrona (sin depender de un
 * worker de colas, que en el servidor no existe: por eso las zonas quedaban con meses distintos).
 * Corre cada 10 minutos: primero lo que se pidió a mano (MarketUpdateRun "pending"); si no hay nada pedido,
 * la zona más atrasada que no tenga datos de este mes. Cuando todo está al día no hace nada (consulta barata).
 */
class RefrescarObservatorio extends Command
{
    protected $signature = 'market:refresh {--max=1 : Zonas a procesar en esta corrida} {--dry-run}';

    /** Si una zona se buscó sin juntar suficiente, se espera esto antes de volver a buscarla. */
    public const DIAS_ENTRE_BUSQUEDAS = 7;

    protected $description = 'Actualiza la zona más atrasada del Observatorio de precios (o la pedida a mano)';

    public function handle(MercadoEstadistica $mercado): int
    {
        $nuevos = $this->option('dry-run') ? 0 : $mercado->sincronizarCierresPropios();
        if ($nuevos) {
            $this->info("{$nuevos} ventas cerradas propias agregadas como comparables.");
        }
        $hechas = 0;
        while ($hechas < (int) $this->option('max')) {
            [$zone, $op, $run] = $this->siguiente();
            if (! $zone) {
                $this->info($hechas ? 'Listo.' : 'Todo al día.');
                break;
            }
            $this->line("→ {$zone->name} · " . ($op === 'rent' ? 'renta' : 'venta') . ($run ? ' (pedida a mano)' : ''));
            if ($this->option('dry-run')) {
                break;
            }
            try {
                $res = $mercado->actualizarZona($zone, $op, $run);
                foreach ($res as $tipo => $r) {
                    $this->line("   {$tipo}: {$r['nuevos']} anuncios nuevos · categorías " . json_encode($r['categorias']) . ' · ' . json_encode($r['detalle'] ?? []));
                }
            } catch (\Throwable $e) {
                $this->error('   Falló: ' . $e->getMessage());
            }
            $hechas++;
        }

        return self::SUCCESS;
    }

    /** @return array{0:?MarketZone,1:?string,2:?MarketUpdateRun} */
    private function siguiente(): array
    {
        // 1) Pedidas a mano (botones del Observatorio)
        $run = MarketUpdateRun::where('status', 'pending')->whereNotNull('market_zone_id')->orderBy('id')->first();
        if ($run && ($zone = MarketZone::find($run->market_zone_id))) {
            return [$zone, $run->operation_type === 'rent' ? 'rent' : 'sale', $run];
        }
        // 2) La más atrasada sin datos de este mes (ni intento fallido hoy, para no reintentar sin fin)
        $mes = now()->startOfMonth()->toDateString();
        foreach (['sale', 'rent'] as $op) {
            foreach (MarketZone::orderBy('sort_order')->get() as $zone) {
                $alDia = MarketZoneSnapshot::where('market_zone_id', $zone->id)->where('operation_type', $op)->where('period', $mes)->where('source', 'portales')->exists();
                $intentoHoy = MarketUpdateRun::where('market_zone_id', $zone->id)->where('operation_type', $op)
                    ->whereIn('status', ['done', 'failed', 'running'])->where('updated_at', '>=', now()->startOfDay())->exists();
                // Ya se buscó bien (done) en los últimos días y aun así no juntó lo suficiente: buscar de nuevo mañana
                // trae casi los mismos anuncios y solo gasta (nov-dic 2026: 16 búsquedas diarias sin datos nuevos).
                $buscadaReciente = MarketUpdateRun::where('market_zone_id', $zone->id)->where('operation_type', $op)
                    ->where('status', 'done')->where('updated_at', '>=', now()->subDays(self::DIAS_ENTRE_BUSQUEDAS))->exists();
                if (! $alDia && ! $intentoHoy && ! $buscadaReciente) {
                    return [$zone, $op, null];
                }
            }
        }

        return [null, null, null];
    }
}
