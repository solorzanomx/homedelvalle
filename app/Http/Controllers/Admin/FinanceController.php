<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Commission;
use App\Models\Deal;
use App\Models\Property;
use App\Models\Broker;
use App\Models\AiUsageLog;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function dashboard()
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $stats = [
            'income_month' => Transaction::where('type', 'income')->whereMonth('date', $currentMonth)->whereYear('date', $currentYear)->sum('amount'),
            'expense_month' => Transaction::where('type', 'expense')->whereMonth('date', $currentMonth)->whereYear('date', $currentYear)->sum('amount'),
            'pending_commissions' => Commission::where('status', 'pending')->sum('amount'),
            'total_commissions_paid' => Commission::where('status', 'paid')->sum('amount'),
            // 2026-12-15: lo de Home del Valle (broker_id null) aparte de lo compartido con otros brókers (RegistroComision)
            'por_cobrar' => Commission::whereNull('broker_id')->whereIn('status', ['pending', 'approved'])->sum('amount'),
            'cobradas_hdv' => Commission::whereNull('broker_id')->where('status', 'paid')->sum('amount'),
            'por_pagar' => Commission::whereNotNull('broker_id')->whereIn('status', ['pending', 'approved'])->sum('amount'),
            'compartidas' => Commission::whereNotNull('broker_id')->sum('amount'),
            'ingresos_anio' => Transaction::where('type', 'income')->whereYear('date', $currentYear)->sum('amount'),
        ];

        // Last 6 months income vs expense
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $m = $date->month;
            $y = $date->year;
            $monthlyData[] = [
                'label' => $date->format('M Y'),
                'income' => Transaction::where('type', 'income')->whereMonth('date', $m)->whereYear('date', $y)->sum('amount'),
                'expense' => Transaction::where('type', 'expense')->whereMonth('date', $m)->whereYear('date', $y)->sum('amount'),
            ];
        }

        $recentTransactions = Transaction::with(['deal', 'operation.property', 'property', 'broker'])->latest('date')->latest('id')->limit(40)->get();
        $pendingCommissions = Commission::with(['deal.property', 'operation.property', 'broker'])->where('status', 'pending')->latest()->limit(10)->get();

        // IA en pesos y por uso (2026-12-20: antes por servicio en centavos de dólar)
        $ia = \App\Support\GastoIA::delMes($currentYear, $currentMonth);
        // Gastos fijos y en qué se va el dinero este mes
        $fijos = \App\Support\GastosFijos::resumen();
        $proximos = \App\Support\GastosFijos::proximos(10);
        $porConfirmar = rescue(fn () => Transaction::where('por_confirmar', true)->count(), 0, false);
        $egresosCategoria = Transaction::where('type', 'expense')->whereMonth('date', $currentMonth)->whereYear('date', $currentYear)
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->pluck('total', 'category')->map(fn ($v) => (float) $v)->sortDesc();
        $stats['utilidad_month'] = $stats['income_month'] - $stats['expense_month'];
        $recentTransactions = $recentTransactions->reject(fn ($t) => $t->category === 'ai_tools')->take(8)->values();

        return view('admin.finance.dashboard', compact('stats', 'monthlyData', 'recentTransactions', 'pendingCommissions', 'ia', 'fijos', 'proximos', 'porConfirmar', 'egresosCategoria'));
    }

    public function transactions(Request $request)
    {
        $query = Transaction::with(['deal', 'property', 'broker', 'user'])->latest('date');

        if ($request->type) $query->where('type', $request->type);
        if ($request->category) $query->where('category', $request->category);
        if ($request->from) $query->whereDate('date', '>=', $request->from);
        if ($request->to) $query->whereDate('date', '<=', $request->to);
        if ($request->q_fijo) $query->where('gasto_recurrente_id', (int) $request->q_fijo);

        // Totales de lo filtrado, para la franja (2026-12-15) — incluyen la IA aunque se vea agrupada
        $totalesFiltro = ['ingresos' => (float) (clone $query)->reorder()->where('type', 'income')->sum('amount'),
            'egresos' => (float) (clone $query)->reorder()->where('type', 'expense')->sum('amount')];
        // IA: un renglón por mes; el detalle por día solo si se pide (?ia=detalle o filtrando la categoría). 2026-12-20
        $iaDetalle = $request->input('ia') === 'detalle' || $request->category === 'ai_tools';
        $iaMeses = $iaDetalle || $request->type === 'income' ? collect() : \App\Support\GastoIA::porMes($query);
        if (! $iaDetalle) {
            $query->where('category', '!=', 'ai_tools');
        }
        $transactions = $query->latest('id')->paginate(25)->appends($request->query());
        $categories = array_keys(Transaction::CATEGORIAS);
        $porConfirmar = rescue(fn () => Transaction::where('por_confirmar', true)->count(), 0, false);

        return view('admin.finance.transactions', compact('transactions', 'categories', 'totalesFiltro', 'iaMeses', 'iaDetalle', 'porConfirmar'));
    }

    public function createTransaction()
    {
        $deals = Deal::all();
        $properties = Property::all();
        $brokers = Broker::all();
        $categories = Transaction::CATEGORIAS;
        return view('admin.finance.transaction-form', compact('deals', 'properties', 'brokers', 'categories'));
    }

    public function storeTransaction(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|in:MXN,USD',
            'date' => 'required|date',
            'deal_id' => 'nullable|exists:deals,id',
            'property_id' => 'nullable|exists:properties,id',
            'broker_id' => 'nullable|exists:brokers,id',
            'payment_method' => 'required|in:cash,transfer,check,card,other',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);
        $validated['user_id'] = auth()->id();
        unset($validated['es_fijo']);

        $t = Transaction::create($validated);
        if ($request->boolean('es_fijo') && $t->type === 'expense') {
            return redirect()->route('admin.finance.fijos', ['desde_tx' => $t->id])->with('success', 'Gasto registrado. Revisa los datos para que se registre solo cada mes.');
        }

        return redirect()->route('admin.finance.transactions')->with('success', 'Transacción registrada');
    }

    public function editTransaction(string $id)
    {
        $transaction = Transaction::findOrFail($id);
        $deals = Deal::all();
        $properties = Property::all();
        $brokers = Broker::all();
        $categories = Transaction::CATEGORIAS;
        return view('admin.finance.transaction-form', compact('transaction', 'deals', 'properties', 'brokers', 'categories'));
    }

    public function updateTransaction(Request $request, string $id)
    {
        $transaction = Transaction::findOrFail($id);
        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|in:MXN,USD',
            'date' => 'required|date',
            'deal_id' => 'nullable|exists:deals,id',
            'property_id' => 'nullable|exists:properties,id',
            'broker_id' => 'nullable|exists:brokers,id',
            'payment_method' => 'required|in:cash,transfer,check,card,other',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $transaction->update($validated);
        return redirect()->route('admin.finance.transactions')->with('success', 'Transaccion actualizada');
    }

    public function destroyTransaction(string $id)
    {
        Transaction::findOrFail($id)->delete();
        return redirect()->route('admin.finance.transactions')->with('success', 'Transaccion eliminada');
    }

    /**
     * Comisiones rehecha (2026-12-15): totales, lo que falta capturar, filtro por qué/año y agrupada por año. Pocas filas
     * (una por venta/renta), así que se cargan todas y se agrupan en PHP.
     */
    public function commissions(Request $request)
    {
        $todas = Commission::with(['deal.property', 'operation.property', 'operation.client', 'rentalProcess.property', 'rentalProcess.tenantClient', 'broker', 'transaction'])->get();
        $fecha = fn (Commission $c) => \Carbon\Carbon::parse($c->paid_at ?? $c->transaction?->date ?? $c->operation?->completed_at
            ?? $c->rentalProcess?->lease_start_date ?? $c->created_at);
        $anioActual = now()->year;
        $hdv = $todas->whereNull('broker_id');
        $totales = [
            'cobrado_anio' => $hdv->where('status', 'paid')->filter(fn ($c) => $fecha($c)->year === $anioActual)->sum('amount'),
            'cobrado_total' => $hdv->where('status', 'paid')->sum('amount'),
            'por_cobrar' => $hdv->whereIn('status', ['pending', 'approved'])->sum('amount'),
            'n_por_cobrar' => $hdv->whereIn('status', ['pending', 'approved'])->count(),
            'compartido' => $todas->whereNotNull('broker_id')->sum('amount'),
            'por_pagar' => $todas->whereNotNull('broker_id')->whereIn('status', ['pending', 'approved'])->sum('amount'),
        ];
        $sinCapturar = [
            'ventas' => \App\Models\Operation::where('type', 'venta')->where('status', 'completed')->whereNull('commission_amount')->count(),
            'rentas' => \App\Models\RentalProcess::whereIn('stage', \App\Support\RegistroComision::RENTA_FIRMADA)
                ->where(fn ($q) => $q->whereNull('commission_amount')->orWhere('commission_amount', '<=', 0))->count(),
        ];

        $ver = in_array($request->input('ver'), ['por_cobrar', 'cobradas', 'compartidas'], true) ? $request->input('ver') : 'todas';
        $anio = ctype_digit((string) $request->input('anio')) ? (int) $request->input('anio') : null;
        $lista = $todas->filter(fn ($c) => match ($ver) {
            'por_cobrar' => ! $c->broker_id && $c->status !== 'paid',
            'cobradas' => ! $c->broker_id && $c->status === 'paid',
            'compartidas' => (bool) $c->broker_id,
            default => true,
        })->filter(fn ($c) => ! $anio || $fecha($c)->year === $anio);
        $grupos = $lista->sortByDesc(fn ($c) => $fecha($c)->timestamp)->groupBy(fn ($c) => $fecha($c)->year);
        $anios = $todas->map(fn ($c) => $fecha($c)->year)->unique()->sortDesc()->values();

        return view('admin.finance.commissions', compact('grupos', 'totales', 'sinCapturar', 'ver', 'anio', 'anios', 'anioActual'));
    }

    public function approveCommission(string $id)
    {
        $commission = Commission::findOrFail($id);
        $commission->update(['status' => 'approved']);
        return redirect()->back()->with('success', 'Comision aprobada');
    }

    /** Cobrar (Home del Valle) o pagar (compartida) con la fecha real; también corrige la fecha de una ya cobrada. */
    public function payCommission(Request $request, string $id)
    {
        $commission = Commission::findOrFail($id);
        $d = $request->validate(['fecha' => 'nullable|date|before_or_equal:today']);
        $yaEstaba = $commission->status === 'paid';
        $commission->update(['status' => 'paid', 'paid_at' => ! empty($d['fecha']) ? \Carbon\Carbon::parse($d['fecha']) : now()]);
        $que = $commission->broker_id ? 'pagada' : 'cobrada';

        return redirect()->back()->with('success', $yaEstaba ? 'Fecha corregida.' : "Comisión marcada como {$que}.");
    }
}
