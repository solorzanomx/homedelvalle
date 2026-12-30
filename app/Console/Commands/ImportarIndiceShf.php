<?php

namespace App\Console\Commands;

use App\Services\Market\IndiceShfImportador;
use Illuminate\Console\Command;

/** Trae el Índice SHF de Precios de la Vivienda (datos abiertos de gob.mx). docs/funcionalidades/indice-shf.md */
class ImportarIndiceShf extends Command
{
    protected $signature = 'market:indice-shf {--archivo= : XLSX ya descargado (si no, baja el más reciente de gob.mx)}';

    protected $description = 'Importa el Índice SHF de Precios de la Vivienda (trimestral, oficial)';

    public function handle(IndiceShfImportador $imp): int
    {
        ini_set('memory_limit', '512M');   // ~10 mil filas en PhpSpreadsheet
        $archivo = $this->option('archivo');
        if (! $archivo) {
            $url = $imp->urlUltimo();
            if (! $url) {
                $this->error('No encontré el XLSX en ' . IndiceShfImportador::PAGINA);

                return self::FAILURE;
            }
            $this->line("Bajando {$url}");
            $archivo = $imp->descargar($url);
        }
        $r = $imp->importar($archivo);
        $this->info("Listo: {$r['filas']} filas ({$r['nuevos']} nuevas), último trimestre {$r['ultimo']}.");

        return self::SUCCESS;
    }
}
