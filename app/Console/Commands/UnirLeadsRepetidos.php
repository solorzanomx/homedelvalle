<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Support\LeadDuplicado;
use App\Support\LeadResumen;
use Illuminate\Console\Command;

/**
 * Une los leads repetidos que ya existen (2026-12-04, docs/funcionalidades/leads-repetidos.md): misma persona (teléfono
 * o correo), ambos abiertos y con menos de 90 días entre uno y otro. El más antiguo queda como principal. Con --dry-run
 * solo muestra la lista. Nunca borra nada.
 */
class UnirLeadsRepetidos extends Command
{
    protected $signature = 'leads:unir-repetidos {--dry-run : solo mostrar qué se uniría}';

    protected $description = 'Une los leads abiertos de la misma persona (teléfono o correo) en uno principal';

    public function handle(): int
    {
        $abiertos = FormSubmission::whereNull('duplicate_of_id')->whereNull('client_id')->whereNotIn('status', ['lost', 'won'])
            ->oldest()->get(['id', 'full_name', 'phone', 'email', 'form_type', 'source_page', 'utm_source', 'created_at', 'status', 'payload', 'lead_tag']);
        $ya = [];
        $n = 0;
        foreach ($abiertos as $principal) {
            if (isset($ya[$principal->id])) {
                continue;
            }
            $tel = LeadResumen::tel10($principal->phone);
            $correo = LeadResumen::correoReal($principal->email);
            if (! $tel && ! $correo) {
                continue;
            }
            $repetidos = $abiertos->filter(fn ($o) => $o->id !== $principal->id && ! isset($ya[$o->id])
                && $o->created_at >= $principal->created_at && $o->created_at->diffInDays($principal->created_at, true) <= LeadDuplicado::DIAS
                && (($tel && LeadResumen::tel10($o->phone) === $tel) || ($correo && mb_strtolower((string) LeadResumen::correoReal($o->email)) === mb_strtolower($correo))));
            if ($repetidos->isEmpty()) {
                continue;
            }
            $this->line("#{$principal->id} {$principal->full_name} (" . LeadDuplicado::canal($principal) . ', ' . $principal->created_at->format('d/m') . ')'
                . ' ← ' . $repetidos->map(fn ($r) => "#{$r->id} " . LeadDuplicado::canal($r) . ' ' . $r->created_at->format('d/m'))->implode(' · '));
            foreach ($repetidos as $r) {
                $ya[$r->id] = true;
                $n++;
                if (! $this->option('dry-run')) {
                    LeadDuplicado::unir(FormSubmission::find($r->id), FormSubmission::find($principal->id));
                }
            }
        }
        $this->info(($this->option('dry-run') ? 'Se unirían ' : 'Unidos: ') . "{$n} leads repetidos.");

        return self::SUCCESS;
    }
}
