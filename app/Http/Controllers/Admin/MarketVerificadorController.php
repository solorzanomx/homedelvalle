<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Market\VerificadorExterno;
use Illuminate\Http\Request;

/**
 * Observatorio → Verificador externo (2026-12-03, docs/funcionalidades/observatorio-verificador-externo.md).
 * Lo usa el skill "revisar-precios-inmuebles24": lee aquí qué toca y pega el JSON de lo que leyó.
 */
class MarketVerificadorController extends Controller
{
    public function index(VerificadorExterno $v)
    {
        return view('admin.market.verificador', ['objetivos' => $v->objetivos(), 'resultados' => session('ver_resultados', [])]);
    }

    public function recibir(Request $request, VerificadorExterno $v)
    {
        $request->validate(['payload' => 'required|string|max:2000000']);
        $data = json_decode($request->input('payload'), true);
        if (! is_array($data)) {
            return back()->withErrors(['payload' => 'El JSON no es válido.'])->withInput();
        }
        $lotes = array_is_list($data) ? $data : [$data];
        $res = [];
        foreach ($lotes as $lote) {
            $res[] = is_array($lote) ? $v->recibir($lote) : ['texto' => 'Lote inválido', 'validos' => 0, 'descartados' => [], 'nuevos' => 0];
        }

        return redirect()->route('admin.market.verificador')->with('ver_resultados', $res)->with('success', count($res) . ' lote(s) recibidos.');
    }
}
