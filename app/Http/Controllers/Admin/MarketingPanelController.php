<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\MarketingPanel;
use Illuminate\Http\Request;

/** Menú Marketing reorganizado (2026-12-15): panel «Cartera y nutrición» y la página de herramientas anteriores. */
class MarketingPanelController extends Controller
{
    public const PERIODOS = ['30' => 'Últimos 30 días', '90' => 'Últimos 3 meses', '365' => 'Último año'];

    public function cartera(Request $request)
    {
        $periodo = array_key_exists((string) $request->input('periodo'), self::PERIODOS) ? (string) $request->input('periodo') : '30';
        $desde = now()->subDays((int) $periodo)->startOfDay();

        return view('admin.marketing.cartera', [
            'periodo' => $periodo, 'periodos' => self::PERIODOS,
            'cartera' => MarketingPanel::cartera($desde),
            'nutricion' => MarketingPanel::nutricion($desde),
            'material' => MarketingPanel::material(),
            'interesados' => MarketingPanel::interesados($desde),
            'whatsapp' => MarketingPanel::whatsappSinRegistrar($desde),
            'modoPrueba' => \App\Support\ModoPrueba::activo(),
        ]);
    }

    public function anteriores()
    {
        return view('admin.marketing.anteriores');
    }
}
