@extends('layouts.app-sidebar')
@section('title', 'Comisiones')

{{-- Rehecha 2026-12-15 (docs/funcionalidades/finanzas-revision.md): totales arriba, aviso de lo que falta capturar,
     agrupada por año, venta/renta con su inmueble completo, cobrar con la fecha real. Sin <style> anidado: todo en línea. --}}
@section('content')
@php
    $money = fn ($v) => '$' . number_format((float) $v, 0);
    $pill = fn ($on) => 'padding:.4rem .85rem;border-radius:999px;font-size:.8rem;font-weight:600;text-decoration:none;white-space:nowrap;border:1px solid '
        . ($on ? 'var(--primary);background:var(--primary);color:#fff' : 'var(--border);background:var(--card);color:var(--text-muted)');
    $card = 'background:var(--card);border:1px solid var(--border);border-radius:12px;padding:.9rem 1.1rem';
@endphp

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">Comisiones</h1>
        <p style="color:var(--text-muted);font-size:.85rem;margin:.2rem 0 0">Lo que te toca de cada venta y renta, y lo que compartiste con otros brókers.</p>
    </div>
    <div style="display:flex;gap:.4rem;flex-wrap:wrap">
        <a href="{{ route('admin.finance.dashboard') }}" style="{{ $pill(false) }}">Resumen</a>
        <a href="{{ route('admin.finance.transactions') }}" style="{{ $pill(false) }}">Transacciones</a>
        <a href="{{ route('admin.finance.commissions') }}" style="{{ $pill(true) }}">Comisiones</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;margin-bottom:1rem">
    <div style="{{ $card }};border-left:4px solid #059669">
        <div style="font-size:.75rem;color:var(--text-muted)">Cobrado en {{ $anioActual }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:#047857">{{ $money($totales['cobrado_anio']) }}</div>
        <div style="font-size:.72rem;color:var(--text-muted)">{{ $money($totales['cobrado_total']) }} desde que hay registro</div>
    </div>
    <div style="{{ $card }};border-left:4px solid #f59e0b">
        <div style="font-size:.75rem;color:var(--text-muted)">Por cobrar</div>
        <div style="font-size:1.6rem;font-weight:800">{{ $money($totales['por_cobrar']) }}</div>
        <div style="font-size:.72rem;color:var(--text-muted)">{{ $totales['n_por_cobrar'] }} {{ $totales['n_por_cobrar'] === 1 ? 'comisión' : 'comisiones' }}</div>
    </div>
    <div style="{{ $card }}">
        <div style="font-size:.75rem;color:var(--text-muted)">Compartido con otros brókers</div>
        <div style="font-size:1.6rem;font-weight:800">{{ $money($totales['compartido']) }}</div>
        <div style="font-size:.72rem;color:var(--text-muted)">@if($totales['por_pagar'] > 0){{ $money($totales['por_pagar']) }} por pagar @else nada pendiente de pagar @endif</div>
    </div>
</div>

@if($sinCapturar['ventas'] || $sinCapturar['rentas'])
<div style="{{ $card }};border-left:4px solid #ef4444;margin-bottom:1rem;font-size:.85rem">
    <strong>Falta capturar:</strong>
    @if($sinCapturar['ventas'])<a href="{{ route('operations.index', ['type' => 'venta', 'estado' => 'cerradas']) }}" style="color:var(--primary);font-weight:600">{{ $sinCapturar['ventas'] }} {{ $sinCapturar['ventas'] === 1 ? 'venta cerrada' : 'ventas cerradas' }} sin comisión → Vendidas</a>@endif
    @if($sinCapturar['ventas'] && $sinCapturar['rentas']) · @endif
    @if($sinCapturar['rentas'])<span>{{ $sinCapturar['rentas'] }} {{ $sinCapturar['rentas'] === 1 ? 'renta firmada' : 'rentas firmadas' }} sin comisión (captúrala en el trato de renta)</span>@endif
    <div style="color:var(--text-muted);font-size:.78rem;margin-top:.2rem">Mientras no tengan monto, no cuentan en Finanzas ni en el Embudo.</div>
</div>
@endif

<div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;margin-bottom:.75rem">
    @foreach(['todas' => 'Todas', 'por_cobrar' => 'Por cobrar', 'cobradas' => 'Cobradas', 'compartidas' => 'Compartidas'] as $k => $lbl)
        <a href="{{ route('admin.finance.commissions', array_filter(['ver' => $k === 'todas' ? null : $k, 'anio' => $anio])) }}" style="{{ $pill($ver === $k) }}">{{ $lbl }}</a>
    @endforeach
    <form method="GET" style="margin-left:auto">
        @if($ver !== 'todas')<input type="hidden" name="ver" value="{{ $ver }}">@endif
        <select name="anio" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:8px;padding:.35rem .6rem;font-size:.82rem;background:var(--card)">
            <option value="">Todos los años</option>
            @foreach($anios as $a)<option value="{{ $a }}" @selected((string) $anio === (string) $a)>{{ $a }}</option>@endforeach
        </select>
    </form>
</div>

@forelse($grupos as $grupoAnio => $filas)
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin:1rem 0 .4rem">
        <div style="font-weight:700">{{ $grupoAnio }}</div>
        <div style="font-size:.8rem;color:var(--text-muted)">{{ $filas->count() }} · {{ $money($filas->whereNull('broker_id')->sum('amount')) }} de Home del Valle</div>
    </div>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden">
    @foreach($filas as $c)
        @php
            $esRenta = (bool) $c->rental_process_id;
            $prop = $esRenta ? $c->rentalProcess?->property : ($c->operation?->property ?? $c->deal?->property);
            $liga = $esRenta && $c->rentalProcess ? route('rentals.show', $c->rentalProcess) : ($c->operation ? route('operations.show', $c->operation) : null);
            $persona = $esRenta ? $c->rentalProcess?->tenantClient?->name : $c->operation?->client?->name;
            $compartida = (bool) $c->broker_id;
            $cobrada = $c->status === 'paid';
        @endphp
        <div style="display:flex;gap:.85rem;align-items:center;padding:.8rem 1.1rem;border-top:{{ $loop->first ? '0' : '1px solid var(--border)' }};flex-wrap:wrap">
            <div style="width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.05rem;flex-shrink:0;background:{{ $compartida ? '#fff7ed' : ($esRenta ? '#ecfeff' : '#eef2ff') }}" title="{{ $esRenta ? 'Renta' : 'Venta' }}">{{ $compartida ? '🤝' : ($esRenta ? '🔑' : '🏠') }}</div>
            <div style="flex:1;min-width:220px">
                <div style="font-weight:600;font-size:.9rem">
                    @if($liga)<a href="{{ $liga }}" style="color:var(--text);text-decoration:none">{{ \Illuminate\Support\Str::limit($prop?->title ?? ($esRenta ? 'Renta' : 'Venta'), 70) }}</a>@else{{ \Illuminate\Support\Str::limit($prop?->title ?? 'Comisión', 70) }}@endif
                </div>
                <div style="font-size:.76rem;color:var(--text-muted);margin-top:.1rem">
                    {{ $esRenta ? 'Renta' : 'Venta' }}@if($persona) · {{ $esRenta ? 'inquilino' : 'vendedor' }}: {{ $persona }}@endif
                    @if($compartida) · <span style="color:#c2410c;font-weight:600">compartida con {{ $c->broker?->name ?? 'otro bróker' }}</span>@endif
                    @if(! $esRenta && (float) $c->percentage > 0) · {{ rtrim(rtrim(number_format((float) $c->percentage, 2), '0'), '.') }} %@endif
                </div>
            </div>
            <div style="text-align:right;min-width:110px">
                <div style="font-weight:700;font-size:1rem;{{ $compartida ? 'color:var(--text-muted)' : '' }}">{{ $money($c->amount) }}</div>
                <div style="font-size:.72rem;color:{{ $cobrada ? '#047857' : '#b45309' }}">
                    @if($cobrada){{ $compartida ? 'Pagada' : 'Cobrada' }} {{ $c->paid_at ? \Carbon\Carbon::parse($c->paid_at)->locale('es')->isoFormat('D MMM YYYY') : '' }}@else{{ $compartida ? 'Por pagar' : 'Por cobrar' }}@endif
                </div>
            </div>
            @if($cobrada)
            <details style="font-size:.74rem;min-width:110px;text-align:right">
                <summary style="cursor:pointer;color:var(--text-muted);list-style:none">cambiar fecha</summary>
                <form method="POST" action="{{ route('admin.finance.commissions.pay', $c->id) }}" style="display:flex;gap:.3rem;margin-top:.3rem;justify-content:flex-end">
                    @csrf
                    <input type="date" name="fecha" max="{{ today()->toDateString() }}" value="{{ $c->paid_at ? \Carbon\Carbon::parse($c->paid_at)->toDateString() : today()->toDateString() }}" style="border:1px solid var(--border);border-radius:8px;padding:.25rem .35rem;font-size:.76rem">
                    <button type="submit" style="font-size:.74rem;padding:.3rem .55rem;border-radius:8px;border:1px solid var(--border);background:var(--card);cursor:pointer">Guardar</button>
                </form>
            </details>
            @else
            <form method="POST" action="{{ route('admin.finance.commissions.pay', $c->id) }}" style="display:flex;gap:.35rem;align-items:center;margin:0">
                @csrf
                <input type="date" name="fecha" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" title="Fecha en que se {{ $compartida ? 'pagó' : 'cobró' }}"
                       style="border:1px solid var(--border);border-radius:8px;padding:.3rem .4rem;font-size:.78rem">
                <button type="submit" style="font-size:.76rem;padding:.35rem .7rem;border-radius:8px;cursor:pointer;white-space:nowrap;background:#059669;border:1px solid #059669;color:#fff;font-weight:600">{{ $compartida ? 'Marcar pagada' : 'Marcar cobrada' }}</button>
            </form>
            @endif
        </div>
    @endforeach
    </div>
@empty
    <div style="{{ $card }};text-align:center;color:var(--text-muted);padding:2.5rem">No hay comisiones con ese filtro.</div>
@endforelse
@endsection
