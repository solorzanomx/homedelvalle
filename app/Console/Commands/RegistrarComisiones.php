<?php

namespace App\Console\Commands;

use App\Models\Commission;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Support\RegistroComision;
use Illuminate\Console\Command;

/**
 * Finanzas (2026-12-15): registra hacia atrás las comisiones de rentas ya firmadas y lista las ventas cerradas sin
 * comisión capturada (esas se capturan en Vendidas con el monto real). Primero con --dry-run.
 */
class RegistrarComisiones extends Command
{
    protected $signature = 'finanzas:registrar-comisiones {--dry-run}';

    protected $description = 'Lleva a Finanzas las comisiones de rentas firmadas y avisa de ventas sin comisión';

    public function handle(): int
    {
        $seco = (bool) $this->option('dry-run');
        $this->info('Rentas firmadas:');
        foreach (RentalProcess::with('property')->whereIn('stage', RegistroComision::RENTA_FIRMADA)->get() as $r) {
            $nombre = $r->property?->title ?? "trato #{$r->id}";
            if ((float) $r->commission_amount <= 0) {
                $this->line("  ⚠ {$nombre}: sin comisión capturada (captúrala en el trato de renta)");
                continue;
            }
            $ya = Commission::where('rental_process_id', $r->id)->exists();
            $this->line(sprintf('  %s %s: $%s%s', $ya ? '✓' : '+', $nombre, number_format((float) $r->commission_amount), $ya ? ' (ya estaba)' : ''));
            if (! $seco) {
                RegistroComision::renta($r);
            }
        }
        $this->info('Ventas cerradas sin comisión capturada (captúralas en Vendidas → Capturar comisión):');
        foreach (Operation::with('property')->where('type', 'venta')->where('status', 'completed')->whereNull('commission_amount')->get() as $op) {
            $this->line('  ⚠ ' . ($op->property?->title ?? "operación #{$op->id}") . ' — $' . number_format((float) $op->amount));
        }
        $this->info($seco ? 'Simulación: no se cambió nada.' : 'Listo.');

        return self::SUCCESS;
    }
}
