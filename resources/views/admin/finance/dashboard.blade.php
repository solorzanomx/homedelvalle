@extends('layouts.app-sidebar')
@section('title', 'Finanzas')

@section('styles')
/* Nav pills */
.fin-pills { display: flex; gap: 0.4rem; margin-bottom: 1.25rem; overflow-x: auto; padding-bottom: 2px; }
.fin-pill {
    padding: 0.45rem 0.9rem; border-radius: 20px; font-size: 0.78rem; font-weight: 500;
    border: 1px solid var(--border); background: var(--card); color: var(--text-muted);
    text-decoration: none; white-space: nowrap; transition: all 0.15s;
}
.fin-pill:hover { border-color: var(--primary); color: var(--text); }
.fin-pill.active { background: var(--primary); color: #fff; border-color: var(--primary); }

/* Chart */
.chart-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; margin-bottom: 1.25rem; }
.chart-card-header { padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 0.85rem; }
.chart-card-body { padding: 1.25rem; }
.chart-bar-row { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem; }
.chart-bar-row:last-child { margin-bottom: 0; }
.chart-label { width: 65px; font-size: 0.75rem; color: var(--text-muted); text-align: right; flex-shrink: 0; }
.chart-bars { flex: 1; display: flex; flex-direction: column; gap: 3px; }
.chart-bar {
    height: 20px; border-radius: 4px; min-width: 3px; display: flex; align-items: center;
    padding-left: 8px; font-size: 0.7rem; color: #fff; font-weight: 500; transition: width 0.4s ease;
}
.chart-bar.income { background: linear-gradient(90deg, #10b981, #34d399); }
.chart-bar.expense { background: linear-gradient(90deg, #ef4444, #f87171); }
.chart-legend { display: flex; gap: 1.5rem; margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border); }
.chart-legend-item { display: flex; align-items: center; gap: 0.4rem; font-size: 0.78rem; color: var(--text-muted); }
.chart-legend-dot { width: 10px; height: 10px; border-radius: 3px; }

/* Two columns */
.fin-columns { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
.fin-card { overflow: hidden; }
.fin-card-header {
    padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border);
    display: flex; justify-content: space-between; align-items: center;
    font-weight: 600; font-size: 0.85rem;
}

/* Transaction item */
.tx-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 1.25rem; border-bottom: 1px solid var(--border); }
.tx-item:last-child { border-bottom: none; }
.tx-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0; }
.tx-icon.income { background: #dcfce7; color: #166534; }
.tx-icon.expense { background: #fef2f2; color: #991b1b; }
.tx-info { flex: 1; min-width: 0; }
.tx-desc { font-size: 0.85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tx-date { font-size: 0.72rem; color: var(--text-muted); }
.tx-amount { font-weight: 600; font-size: 0.88rem; flex-shrink: 0; }
.tx-amount.income-amt { color: #065f46; }
.tx-amount.expense-amt { color: #991b1b; }

/* Commission item */
.comm-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 1.25rem; border-bottom: 1px solid var(--border); }
.comm-item:last-child { border-bottom: none; }
.comm-avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--ui-indigo-suave, #dbeafe); color: var(--ui-indigo-fuerte, #1d4ed8) !important; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; flex-shrink: 0; }
.comm-info { flex: 1; min-width: 0; }
.comm-broker { font-size: 0.85rem; font-weight: 500; }
.comm-deal { font-size: 0.72rem; color: var(--text-muted); }
.comm-right { display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0; }
.comm-amount { font-weight: 600; font-size: 0.88rem; }

/* Empty */
.fin-empty { text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.85rem; }

@media (max-width: 1024px) { .fin-columns { grid-template-columns: 1fr; } }
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="Finanzas" sub="¿Cuánto entró, cuánto salió y qué falta cobrar?">
    <x-slot:derecha>
        <a href="{{ route('admin.finance.transactions.create') }}" class="ui-pildora" style="background:var(--ui-acento);color:#fff;text-decoration:none;padding:.4rem .9rem;font-size:.8rem">+ Nueva transacción</a>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.6rem">
        <a href="{{ route('admin.finance.transactions', ['type' => 'income']) }}" class="ui-franja-cifra"><div class="ui-lbl">Ingresos del mes</div><div class="ui-num sm" style="color:#6ee7b7">${{ number_format($stats['income_month'], 0) }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">${{ number_format($stats['ingresos_anio'], 0) }} en {{ now()->year }}</div></a>
        <a href="{{ route('admin.finance.transactions', ['type' => 'expense']) }}" class="ui-franja-cifra"><div class="ui-lbl">Egresos del mes</div><div class="ui-num sm" style="color:{{ $stats['expense_month'] ? '#fca5a5' : '#fff' }}">${{ number_format($stats['expense_month'], 0) }}</div></a>
        <a href="{{ route('admin.finance.commissions', ['ver' => 'por_cobrar']) }}" class="ui-franja-cifra"><div class="ui-lbl">Comisiones por cobrar</div><div class="ui-num sm" style="color:{{ $stats['por_cobrar'] ? '#fcd34d' : '#fff' }}">${{ number_format($stats['por_cobrar'], 0) }}</div>@if($stats['por_pagar'] > 0)<div class="ui-sub" style="color:rgba(255,255,255,.6)">${{ number_format($stats['por_pagar'], 0) }} por pagar a otros brókers</div>@endif</a>
        <a href="{{ route('admin.finance.commissions') }}" class="ui-franja-cifra"><div class="ui-lbl">Cobradas por HDV</div><div class="ui-num sm">${{ number_format($stats['cobradas_hdv'], 0) }}</div>@if($stats['compartidas'] > 0)<div class="ui-sub" style="color:rgba(255,255,255,.6)">+ ${{ number_format($stats['compartidas'], 0) }} compartidas</div>@endif</a>
    </div>
</x-ui.franja>

@include('admin.finance._nav', ['activo' => 'resumen'])

{{-- Gráfica de 6 meses (Chart.js del sistema de diseño) --}}
<div class="ui-tarjeta" style="margin-bottom:1.25rem">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:.6rem">
        <div class="ui-lbl">Ingresos y egresos · últimos 6 meses</div>
        <div style="font-size:.76rem;color:var(--ui-tenue-2)">
            <span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:#10b981;margin-right:4px"></span>Ingresos
            <span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:#f87171;margin:0 4px 0 12px"></span>Egresos
        </div>
    </div>
    <x-ui.grafica id="finSeisMeses" :alto="210" />
</div>
@push('ui-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var datos = @json($monthlyData);
    new Chart(document.getElementById('finSeisMeses'), {
        type: 'bar',
        data: { labels: datos.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Ingresos', data: datos.map(function (m) { return m.income; }), backgroundColor: '#10b981', borderRadius: 6, maxBarThickness: 28 },
                { label: 'Egresos', data: datos.map(function (m) { return m.expense; }), backgroundColor: '#f87171', borderRadius: 6, maxBarThickness: 28 }
            ] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': $' + Math.round(c.raw).toLocaleString('es-MX'); } } } },
            scales: { x: { grid: { display: false } },
                y: { grid: { color: '#f1f5f9' }, ticks: { callback: function (v) { return '$' + (v >= 1000 ? Math.round(v / 1000) + 'k' : v); } } } } }
    });
});
</script>
@endpush

{{-- AI usage --}}
<div class="fin-card ui-tarjeta" style="margin-bottom:1.25rem;padding:0">
    <div class="fin-card-header">
        <span>Gasto de IA (mes)</span>
        <span style="font-weight:600;font-size:0.85rem;">${{ number_format($aiUsageTotalMxn, 2) }} MXN <span style="color:var(--text-muted);font-weight:400;">(${{ number_format($aiUsageTotalUsd, 2) }} USD)</span></span>
    </div>
    @forelse($aiUsageBreakdown as $service => $usd)
        @php $pct = $aiUsageTotalUsd > 0 ? ($usd / $aiUsageTotalUsd) * 100 : 0; @endphp
        <div class="tx-item">
            <div class="tx-info">
                <div class="tx-desc">{{ $service }}</div>
                <div style="background:var(--border);border-radius:4px;height:5px;margin-top:4px;overflow:hidden;">
                    <div style="background:var(--primary);height:100%;width:{{ $pct }}%;"></div>
                </div>
            </div>
            <div class="tx-amount">${{ number_format($usd, 3) }}</div>
        </div>
    @empty
        <div class="fin-empty">Sin uso de IA registrado este mes</div>
    @endforelse
</div>

{{-- Two columns --}}
<div class="fin-columns">
    {{-- Recent Transactions --}}
    <div class="fin-card ui-tarjeta" style="padding:0">
        <div class="fin-card-header">
            <span>Transacciones Recientes</span>
            <a href="{{ route('admin.finance.transactions') }}" class="btn btn-sm btn-outline">Ver todas</a>
        </div>
        @forelse($recentTransactions as $tx)
            <div class="tx-item">
                <div class="tx-icon {{ $tx->type }}">{!! $tx->type === 'income' ? '&#9650;' : '&#9660;' !!}</div>
                <div class="tx-info">
                    <div class="tx-desc">{{ Str::limit($tx->description, 30) }}</div>
                    <div class="tx-date">{{ \Carbon\Carbon::parse($tx->date)->format('d/m/Y') }}</div>
                </div>
                <div class="tx-amount {{ $tx->type === 'income' ? 'income-amt' : 'expense-amt' }}">
                    {{ $tx->type === 'income' ? '+' : '-' }}${{ number_format($tx->amount, 0) }}
                </div>
            </div>
        @empty
            <div class="fin-empty">No hay transacciones registradas</div>
        @endforelse
    </div>

    {{-- Pending Commissions --}}
    <div class="fin-card ui-tarjeta" style="padding:0">
        <div class="fin-card-header">
            <span>Comisiones Pendientes</span>
            <a href="{{ route('admin.finance.commissions') }}" class="btn btn-sm btn-outline">Ver todas</a>
        </div>
        @forelse($pendingCommissions as $comm)
            <div class="comm-item">
                <div class="comm-avatar">{{ strtoupper(substr($comm->broker->name ?? 'H', 0, 1)) }}</div>
                <div class="comm-info">
                    <div class="comm-broker">{{ $comm->broker->name ?? 'Home del Valle' }}</div>
                    <div class="comm-deal">{{ $comm->operation?->property->title ?? $comm->deal?->property->title ?? ($comm->operation_id ? 'Operacion #' . $comm->operation_id : 'Deal #' . $comm->deal_id) }}</div>
                </div>
                <div class="comm-right">
                    <div class="comm-amount">${{ number_format($comm->amount, 0) }}</div>
                    <form action="{{ route('admin.finance.commissions.approve', $comm->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">Aprobar</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="fin-empty">No hay comisiones pendientes</div>
        @endforelse
    </div>
</div>
@endsection
