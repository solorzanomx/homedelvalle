<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\EmbudoCanales;
use Illuminate\Http\Request;

/** Embudo por canal hasta la comisión (docs/funcionalidades/embudo-canales.md). Solo admins: muestra comisiones. */
class EmbudoController extends Controller
{
    public const PERIODOS = ['30' => 'Últimos 30 días', '90' => 'Últimos 3 meses', '180' => 'Últimos 6 meses', '365' => 'Último año', 'todo' => 'Desde el inicio'];

    public function index(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin'], true), 403);
        $periodo = array_key_exists((string) $request->input('periodo'), self::PERIODOS) ? (string) $request->input('periodo') : '365';
        $desde = $periodo === 'todo' ? now()->subYears(20) : now()->subDays((int) $periodo)->startOfDay();
        $hasta = null;
        // Rango libre (2026-12-23): «¿cómo nos fue los 15 días después del cambio?»
        $fecha = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? rescue(fn () => \Carbon\Carbon::parse($v), null, false) : null;
        $rango = (bool) ($d = $fecha($request->input('desde')));
        if ($rango) {
            $desde = $d->startOfDay();
            $hasta = ($fecha($request->input('hasta')) ?? now())->endOfDay();
            if ($hasta->lt($desde)) {
                [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
            }
        }

        // Tres embudos (2026-12-23): dueños, compradores e inquilinos, legal (+ sin tipo). Default: dueños.
        $segmento = array_key_exists((string) $request->input('segmento'), EmbudoCanales::SEGMENTOS) ? (string) $request->input('segmento') : 'duenos';
        $r = EmbudoCanales::calcular($desde, $hasta);
        $sg = $r['segmentos'][$segmento];

        // (las filas y el total del embudo elegido van PRIMERO: con «+» gana la izquierda y $r trae los de todo junto)
        return view('admin.embudo.index', ['segmento' => $segmento, 'sg' => $sg, 'filas' => $sg['filas'], 'total' => $sg['total']] + $r + [
            'periodo' => $periodo, 'periodos' => self::PERIODOS, 'rango' => $rango,
            'whatsapp' => \App\Support\MarketingPanel::whatsappSinRegistrar($desde)]);
    }
}
