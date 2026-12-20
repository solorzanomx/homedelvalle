<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Operation;
use App\Support\DocumentoOrigen;
use Illuminate\Console\Command;

/**
 * Documentos subidos desde un trato de venta/renta ANTES de 2026-12-20 que son personales (INE, CURP, constancia fiscal…)
 * o del inmueble (escritura, predial…): pasan a la ficha de la persona o al inmueble, sin trato, para que se vean en
 * cualquier trato (el actual los sigue mostrando como «De su ficha» / «Del inmueble»). Nunca borra nada.
 * docs/funcionalidades/documentos-por-inmueble.md
 */
class DocumentosPasarAFichaCommand extends Command
{
    protected $signature = 'documentos:pasar-a-ficha {--dry-run : Solo lista lo que movería} {--operation= : Solo de este trato}';

    protected $description = 'Mueve los documentos personales y del inmueble subidos en un trato a la ficha de la persona o al inmueble';

    public function handle(): int
    {
        $base = Document::query()->whereNotNull('operation_id')->whereNull('rental_process_id')->whereNull('captacion_id')
            ->when($this->option('operation'), fn ($q, $id) => $q->where('operation_id', $id));
        $personales = (clone $base)->whereNotNull('client_id')->whereIn('category', DocumentoOrigen::PERSONALES_COMPARTIDOS)->get();
        $inmueble = (clone $base)->whereNull('client_id')->whereIn('category', DocumentoOrigen::DEL_INMUEBLE)->get()
            ->filter(fn ($d) => Operation::whereKey($d->operation_id)->value('property_id'));

        foreach ($personales as $d) {
            $this->line("Ficha  · doc #{$d->id} {$d->category} · cliente #{$d->client_id} · trato #{$d->operation_id}");
        }
        foreach ($inmueble as $d) {
            $this->line("Inmueble · doc #{$d->id} {$d->category} · trato #{$d->operation_id}");
        }
        if (! $this->option('dry-run')) {
            foreach ($personales as $d) {
                $d->forceFill(['operation_id' => null])->save();
            }
            foreach ($inmueble as $d) {
                $d->forceFill(['property_id' => Operation::whereKey($d->operation_id)->value('property_id'), 'operation_id' => null])->save();
            }
        }
        $this->info(($this->option('dry-run') ? '[dry-run] ' : '') . $personales->count() . ' a la ficha de su persona y ' . $inmueble->count() . ' al inmueble.');

        return self::SUCCESS;
    }
}
