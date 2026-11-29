<?php

namespace App\Console\Commands;

use App\Services\CarteraService;
use Illuminate\Console\Command;

/**
 * Invitación automática a la cartera con permiso (docs/funcionalidades/cartera-con-permiso.md): leads de
 * compra/renta ya contactados hace 1+ día (y de los últimos 60), con correo real, sin invitación previa ni baja.
 * Pasa por EmailService: con el modo prueba activo, se detiene.
 */
class InvitarCartera extends Command
{
    protected $signature = 'cartera:invitar {--max=30} {--dry-run}';

    protected $description = 'Manda "¿Te aviso de opciones parecidas?" a leads de compra/renta ya contactados';

    public function handle(CarteraService $svc): int
    {
        $leads = $svc->pendientesAutomaticos((int) $this->option('max'));
        foreach ($leads as $l) {
            if ($this->option('dry-run')) {
                $this->line("[dry-run] lead #{$l->id}");
                continue;
            }
            $inv = $svc->invitar($l, null, 'email');
            $this->line("lead #{$l->id}: {$inv->email_status}");
        }
        $this->info(($this->option('dry-run') ? 'Se invitarían ' : 'Invitados ') . $leads->count() . ' lead(s).');

        return self::SUCCESS;
    }
}
