<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Operation;
use App\Services\LeadConversionService;
use Illuminate\Console\Command;

/**
 * Vender Fase 2 (docs/funcionalidades/vender-fase2.md): los compradores convertidos ANTES de que naciera su
 * búsqueda automática no aparecen en Vender → 3. Compradores. Crea la búsqueda (Operation comprador, etapa
 * contacto) a quien tiene un lead de compra de los últimos 18 meses y no tiene una activa. Correr con
 * --dry-run primero.
 */
class CrearBusquedasCompradores extends Command
{
    protected $signature = 'compradores:crear-busquedas {--dry-run : Solo lista, no crea nada}';

    protected $description = 'Crea la búsqueda de compra (Vender → Compradores) a clientes compradores que no la tienen';

    public function handle(LeadConversionService $svc): int
    {
        $leads = FormSubmission::whereNotNull('client_id')
            ->where('created_at', '>=', now()->subMonths(18))
            ->orderByDesc('id')->get()->unique('client_id');

        $n = 0;
        foreach ($leads as $lead) {
            $client = Client::find($lead->client_id);
            if (! $client || $client->esTercero()) {
                continue;
            }
            if (Operation::where('client_id', $client->id)->where('type', 'comprador')->exists()) {
                continue;   // ya tiene (activa o cerrada): no se revive
            }
            $esComprador = $lead->form_type === 'comprador' || in_array('compra', $lead->interest_types ?? [], true)
                || in_array($lead->client_type, ['buyer', 'investor'], true);
            if (! $esComprador) {
                continue;
            }
            $n++;
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '') . "Cliente #{$client->id} (lead #{$lead->id})");
            if (! $this->option('dry-run')) {
                $svc->asegurarBusquedaComprador($lead, $client);
            }
        }

        $this->info(($this->option('dry-run') ? 'Se crearían ' : 'Creadas ') . "{$n} búsqueda(s) de compra.");

        return self::SUCCESS;
    }
}
