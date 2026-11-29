<?php

namespace App\Jobs;

use App\Models\MarketUpdateRun;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Services\Market\PerplexityMarketService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UpdateZonePricesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 180;

    /**
     * @param string[] $propertyTypes  e.g. ['apartment','house'] or ['apartment','house','office']
     * @param string   $operationType  'sale' | 'rent'
     * @param int|null $runId          ID de MarketUpdateRun para tracking
     */
    public function __construct(
        public readonly MarketZone $zone,
        public readonly array      $propertyTypes  = ['apartment', 'house'],
        public readonly string     $operationType  = 'sale',
        public readonly ?int       $runId          = null,
    ) {}

    /** Observatorio v2: misma ruta que market:refresh (guardar anuncios + estadística en PHP). */
    public function handle(\App\Services\Market\MercadoEstadistica $mercado): void
    {
        $run = $this->runId ? MarketUpdateRun::find($this->runId) : null;
        $mercado->actualizarZona($this->zone, $this->operationType, $run);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('UpdateZonePricesJob: falló', [
            'zona'  => $this->zone->name,
            'error' => $e->getMessage(),
        ]);

        if ($this->runId) {
            MarketUpdateRun::where('id', $this->runId)->update([
                'status'       => 'failed',
                'error_msg'    => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }
}
