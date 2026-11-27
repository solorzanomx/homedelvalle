<?php

namespace App\Livewire\Concerns;

use App\Services\PredioLookupService;

/**
 * Bloque "Datos oficiales del predio" (SEDUVI + catastro) para las calculadoras de valuación
 * (Valor Rápido, Valuación Constructor). El componente implementa aplicarPredio() para llenar
 * sus propios campos. Ver docs/funcionalidades/consulta-predios-bj.md
 */
trait BuscaPredio
{
    public string $predioCalle = '';
    public string $predioNumero = '';
    public string $predioInterior = '';
    public ?array $predio = null;

    /** Llena sus campos con la ficha encontrada. */
    abstract protected function aplicarPredio(array $ficha, ?array $unidad): void;

    /** Lee ?dir_calle=&dir_numero=&dir_interior= (botones de Consulta de predios) y busca. */
    protected function predioDesdeQuery(): void
    {
        $req = request();
        if ($req->filled('dir_calle') && $req->filled('dir_numero')) {
            $this->predioCalle = (string) $req->query('dir_calle');
            $this->predioNumero = (string) $req->query('dir_numero');
            $this->predioInterior = (string) $req->query('dir_interior', '');
            $this->buscarPredio((string) $req->query('dir_colonia', '') ?: null);
        }
    }

    public function buscarPredio(?string $colonia = null): void
    {
        if (trim($this->predioCalle) === '' || trim($this->predioNumero) === '') {
            $this->predio = ['encontrado' => false, 'aviso' => 'Escribe la calle y el número.'];
            return;
        }

        $sd = app(PredioLookupService::class)->paraValuacion(
            $this->predioCalle, $this->predioNumero, $colonia, $this->predioInterior ?: null
        );

        if (!$sd || !$sd['encontrado']) {
            $this->predio = ['encontrado' => false, 'aviso' => 'No encontramos ' . $this->predioCalle . ' ' . $this->predioNumero . '. Prueba con menos palabras de la calle o revisa el número.'];
            return;
        }

        $this->predio = $sd;
        $this->aplicarPredio($sd['ficha'], $sd['unidad']);
    }

    public function limpiarPredio(): void
    {
        $this->predio = null;
    }
}
