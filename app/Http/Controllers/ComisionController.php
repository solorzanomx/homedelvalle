<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Support\RegistroComision;
use Illuminate\Http\Request;

/** Capturar la comisión real de una venta cerrada (Vendidas → «Capturar comisión»). docs/funcionalidades/finanzas-revision.md */
class ComisionController extends Controller
{
    public function venta(Request $request, Operation $operation)
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin'], true), 403);
        abort_unless($operation->type === 'venta' && $operation->status === 'completed', 422, 'Solo ventas cerradas.');
        $limpio = fn ($v) => $v === null ? null : (float) str_replace([',', '$', ' '], '', (string) $v);
        $request->merge(['total' => $limpio($request->input('total')), 'compartida' => $limpio($request->input('compartida'))]);
        $d = $request->validate([
            'total' => 'required|numeric|min:1',
            'broker_id' => 'nullable|exists:brokers,id',
            'compartida' => 'nullable|numeric|min:0',
            'cobrada_el' => 'nullable|date|before_or_equal:today',
        ]);
        if (! empty($d['broker_id']) && (float) ($d['compartida'] ?? 0) >= (float) $d['total']) {
            return back()->withErrors(['compartida' => 'La parte del otro bróker debe ser menor que la comisión total.']);
        }
        RegistroComision::venta($operation, (float) $d['total'], $d['broker_id'] ?? null, (float) ($d['compartida'] ?? 0),
            ! empty($d['cobrada_el']) ? \Carbon\Carbon::parse($d['cobrada_el']) : null);

        return back()->with('success', 'Comisión registrada: ya aparece en Finanzas.');
    }
}
