<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GastoRecurrente;
use App\Models\Transaction;
use App\Support\GastosFijos;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Finanzas → 🔁 Gastos fijos (docs/funcionalidades/finanzas-gastos-fijos.md). */
class GastosFijosController extends Controller
{
    public function index(Request $request)
    {
        $gastos = GastoRecurrente::withCount('transacciones')->orderByDesc('activo')->orderBy('nombre')->get();
        $prellenado = null;
        if ($request->filled('desde_tx') && ($t = Transaction::find($request->integer('desde_tx'))) && $t->type === 'expense') {
            $prellenado = GastosFijos::desdeTransaccion($t);
        }

        return view('admin.finance.gastos-fijos', [
            'gastos' => $gastos, 'resumen' => GastosFijos::resumen(), 'proximos' => GastosFijos::proximos(30),
            'porConfirmar' => Transaction::where('por_confirmar', true)->with('gastoRecurrente')->orderBy('date')->get(),
            'prellenado' => $prellenado, 'editar' => $request->filled('editar') ? GastoRecurrente::find($request->integer('editar')) : null,
        ]);
    }

    private function reglas(): array
    {
        return [
            'nombre' => 'required|string|max:120',
            'categoria' => 'required|in:' . implode(',', array_keys(Transaction::CATEGORIAS)),
            'monto' => 'required|numeric|min:0.01',
            'moneda' => 'required|in:MXN,USD',
            'dia' => 'required|integer|min:1|max:31',
            'frecuencia' => 'required|in:' . implode(',', array_keys(GastosFijos::FRECUENCIAS)),
            'desde' => 'required|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'metodo' => 'required|in:' . implode(',', array_keys(Transaction::METODOS)),
            'variable' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
            'transaction_id' => 'nullable|integer',
        ];
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->reglas(), ['hasta.after_or_equal' => 'La fecha final no puede ser antes del primer cobro.']);
        $g = GastoRecurrente::create(collect($d)->except('transaction_id')->all() + ['variable' => $request->boolean('variable'), 'activo' => true, 'user_id' => auth()->id()]);
        // «Hacer fijo» desde un gasto capturado: ese gasto ES el cargo de su fecha (no se duplica)
        if (! empty($d['transaction_id']) && ($t = Transaction::where('type', 'expense')->find($d['transaction_id']))) {
            GastosFijos::vincular($t, $g);
        }
        $n = GastosFijos::registrar($g);   // si el primer cobro ya pasó, lo registra de una vez
        $prox = GastosFijos::proximoCobro($g);

        return redirect()->route('admin.finance.fijos')->with('success', '«' . $g->nombre . '» quedó como gasto fijo.'
            . ($n ? " Registré {$n} " . ($n === 1 ? 'cargo que ya tocaba' : 'cargos que ya tocaban') . '.' : '')
            . ($prox ? ' Próximo cobro: ' . $prox->locale('es')->isoFormat('D [de] MMMM') . '.' : ''));
    }

    public function update(Request $request, GastoRecurrente $gasto)
    {
        $d = $request->validate($this->reglas());
        $gasto->update(collect($d)->except('transaction_id')->all() + ['variable' => $request->boolean('variable')]);

        return redirect()->route('admin.finance.fijos')->with('success', '«' . $gasto->nombre . '» actualizado. Los cargos ya registrados no cambian.');
    }

    public function pausar(GastoRecurrente $gasto)
    {
        $gasto->update(['activo' => ! $gasto->activo, 'ultimo_registro' => $gasto->activo ? $gasto->ultimo_registro : today()->subDay()->toDateString()]);

        return back()->with('success', $gasto->activo ? '«' . $gasto->nombre . '» reactivado: se registra desde hoy.' : '«' . $gasto->nombre . '» en pausa: ya no se registra (lo anterior se queda).');
    }

    public function destroy(GastoRecurrente $gasto)
    {
        $nombre = $gasto->nombre;
        $gasto->delete();   // sus cargos ya registrados se quedan en Transacciones (FK nullOnDelete)

        return redirect()->route('admin.finance.fijos')->with('success', '«' . $nombre . '» ya no es gasto fijo. Sus cargos anteriores se quedan en Transacciones.');
    }

    /** Monto real de un cargo variable (el teléfono). */
    public function confirmar(Request $request, Transaction $transaction)
    {
        $d = $request->validate(['amount' => 'required|numeric|min:0.01']);
        $transaction->update(['amount' => $d['amount'], 'por_confirmar' => false]);
        if ($transaction->gastoRecurrente?->variable) {
            $transaction->gastoRecurrente->update(['monto' => $d['amount']]);   // el siguiente toma el último real como referencia
        }

        return back()->with('success', 'Monto confirmado: $' . number_format((float) $d['amount'], 2) . '.');
    }
}
