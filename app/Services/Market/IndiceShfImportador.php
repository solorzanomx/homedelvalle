<?php

namespace App\Services\Market;

use App\Models\IndiceShf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Importa el archivo de datos abiertos del Índice SHF de Precios de la Vivienda (2026-12-30,
 * docs/funcionalidades/indice-shf.md). Fuente oficial y pública de gob.mx: se puede nombrar («fuente: SHF»), a
 * diferencia de los portales. Columnas: Consecutivo, Global, Estado, Municipio, Trimestre, Año, Índice.
 */
class IndiceShfImportador
{
    /** Página de documentos de la SHF donde cada trimestre cuelga el XLSX nuevo. */
    public const PAGINA = 'https://www.gob.mx/shf/documentos/90727';

    public const COLUMNAS = ['Consecutivo', 'Global', 'Estado', 'Municipio', 'Trimestre', 'Año', 'Indice'];

    /** La liga al XLSX más reciente que cuelga en la página de la SHF (o null). */
    public function urlUltimo(): ?string
    {
        $html = Http::timeout(30)->withHeaders(['User-Agent' => 'Mozilla/5.0 (HomeDelValle CRM)'])->get(self::PAGINA)->body();
        preg_match_all('#/cms/uploads/attachment/file/(\d+)/[^"\']+?\.xlsx#i', $html, $m, PREG_SET_ORDER);
        if (! $m) {
            return null;
        }
        usort($m, fn ($a, $b) => (int) $b[1] <=> (int) $a[1]);   // el número de archivo más alto = el más nuevo

        return 'https://www.gob.mx' . $m[0][0];
    }

    /** Descarga el XLSX a un archivo temporal. */
    public function descargar(string $url): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'shf') . '.xlsx';
        Http::timeout(120)->withHeaders(['User-Agent' => 'Mozilla/5.0 (HomeDelValle CRM)'])->sink($tmp)->get($url)->throw();

        return $tmp;
    }

    /**
     * Lee el XLSX y guarda (crea o actualiza) cada fila. La SHF revisa trimestres anteriores: por eso actualiza.
     *
     * @return array{filas: int, nuevos: int, ultimo: ?string}
     */
    public function importar(string $archivo): array
    {
        $r = IOFactory::createReader('Xlsx');
        $r->setReadDataOnly(true);
        $libro = $r->load($archivo);
        $filas = $libro->getActiveSheet()->toArray(null, false, false, false);
        $libro->disconnectWorksheets();
        unset($libro);
        $enc = array_map(fn ($x) => trim((string) $x), (array) array_shift($filas));
        $norm = fn ($x) => strtr(mb_strtolower($x), ['á' => 'a', 'í' => 'i', 'ñ' => 'n']);
        if (array_map($norm, array_slice($enc, 0, 7)) !== array_map($norm, self::COLUMNAS)) {
            throw new \RuntimeException('El archivo de la SHF cambió de formato: ' . implode(', ', $enc));
        }
        $antes = IndiceShf::count();
        $ahora = now()->toDateTimeString();
        $datos = [];
        foreach ($filas as $f) {
            [, $global, $estado, $municipio, $trim, $anio, $indice] = array_pad($f, 7, null);
            if (! is_numeric($indice) || ! is_numeric($anio) || ! in_array((int) $trim, [1, 2, 3, 4], true)) {
                continue;
            }
            $global = trim((string) $global) ?: null;
            $estado = trim((string) $estado) ?: null;
            $municipio = trim((string) $municipio) ?: null;
            $datos[] = ['clave' => self::clave($global, $estado, $municipio), 'global' => $global, 'estado' => $estado, 'municipio' => $municipio,
                'anio' => (int) $anio, 'trimestre' => (int) $trim, 'indice' => round((float) $indice, 2), 'created_at' => $ahora, 'updated_at' => $ahora];
        }
        DB::transaction(function () use ($datos) {
            foreach (array_chunk($datos, 500) as $lote) {
                IndiceShf::upsert($lote, ['clave', 'anio', 'trimestre'], ['indice', 'updated_at']);
            }
        });
        $u = IndiceShf::orderByDesc('anio')->orderByDesc('trimestre')->first();

        return ['filas' => count($datos), 'nuevos' => IndiceShf::count() - $antes, 'ultimo' => $u ? "{$u->anio} T{$u->trimestre}" : null];
    }

    public static function clave(?string $global, ?string $estado, ?string $municipio): string
    {
        return match (true) {
            (bool) $municipio => "m:{$estado}|{$municipio}",
            (bool) $estado => "e:{$estado}",
            default => 'g:' . ($global ?? 'Nacional'),
        };
    }
}
