<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\TableroNegocio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tablero del negocio (2026-12-15, docs/funcionalidades/tablero-negocio.md). Solo admins: muestra dinero. */
class TableroNegocioController extends Controller
{
    private function soloAdmin(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin'], true), 403);
    }

    public function index(Request $request)
    {
        $this->soloAdmin($request);

        $demanda = TableroNegocio::demanda();

        return view('admin.negocio.index', [
            'quincena' => TableroNegocio::quincena(),
            'dinero' => TableroNegocio::dinero(),
            'predios' => TableroNegocio::predios($demanda['segmentos']['duenos'] ?? null),
            'inventario' => TableroNegocio::inventario(),
            'demanda' => $demanda,
        ]);
    }

    public function meta(Request $request)
    {
        $this->soloAdmin($request);
        $request->merge(['meta' => str_replace([',', '$', ' '], '', (string) $request->input('meta'))]);
        $d = $request->validate(['meta' => 'nullable|numeric|min:0|max:999999999']);
        DB::table('site_settings')->update(['meta_comision_anual' => $d['meta'] ?: null]);

        return back()->with('success', 'Meta guardada.');
    }
}
