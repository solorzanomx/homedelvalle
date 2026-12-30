<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Market\IndiceShfImportador;
use App\Support\IndiceShfDatos;

/** Observatorio → 📈 Índice SHF (2026-12-30, docs/funcionalidades/indice-shf.md). */
class MarketIndiceShfController extends Controller
{
    public function index()
    {
        $hay = IndiceShfDatos::hayDatos();

        return view('admin.market.indice-shf', [
            'hay' => $hay,
            'ultimo' => $hay ? IndiceShfDatos::ultimo() : null,
            'ambitos' => $hay ? IndiceShfDatos::tabla() : [],
            'tipos' => $hay ? IndiceShfDatos::tabla(IndiceShfDatos::TIPOS) : [],
            'serieBj' => $hay ? IndiceShfDatos::serie(IndiceShfDatos::BJ, 2015) : [],
            'serieCdmx' => $hay ? IndiceShfDatos::serie('e:Ciudad de México', 2015) : [],
            'serieNal' => $hay ? IndiceShfDatos::serie('g:Nacional', 2015) : [],
        ]);
    }

    public function actualizar(IndiceShfImportador $imp)
    {
        ini_set('memory_limit', '512M');
        try {
            $url = $imp->urlUltimo();
            if (! $url) {
                return back()->with('error', 'No encontré el archivo en la página de la SHF; inténtalo más tarde.');
            }
            $r = $imp->importar($imp->descargar($url));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo actualizar: ' . $e->getMessage());
        }

        return back()->with('success', "Índice SHF al día: último trimestre {$r['ultimo']} ({$r['nuevos']} datos nuevos).");
    }
}
