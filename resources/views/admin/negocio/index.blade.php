@extends('layouts.app-sidebar')
@section('title', 'Negocio')

{{-- Tablero del negocio, Fase 1 (2026-12-15, docs/funcionalidades/tablero-negocio.md). Estilos en línea: sin <style> anidado. --}}
@section('content')
@php
    $m = fn ($v) => '$' . number_format((float) $v, 0);
    $card = 'background:var(--card);border:1px solid var(--border);border-radius:14px;padding:1rem 1.15rem';
    $lbl = 'font-size:.75rem;color:var(--text-muted)';
    $big = 'font-size:1.65rem;font-weight:800;line-height:1.15';
    $sub = 'font-size:.74rem;color:var(--text-muted);margin-top:.15rem';
    $sum = 'cursor:pointer;font-size:.76rem;color:var(--primary);font-weight:600;margin-top:.45rem;list-style:none';
    $li = 'display:flex;justify-content:space-between;gap:.75rem;padding:.35rem 0;border-top:1px solid var(--border);font-size:.8rem';
    $h2 = 'font-size:1rem;font-weight:700;margin:1.4rem 0 .6rem;display:flex;align-items:baseline;gap:.5rem';
@endphp

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
    <div>
        <h1 style="font-size:1.45rem;font-weight:800;margin:0">Negocio</h1>
        <p style="color:var(--text-muted);font-size:.85rem;margin:.2rem 0 0">Cómo va Home del Valle y dónde mover. Toca cualquier número para ver de qué está hecho.</p>
    </div>
    <div style="font-size:.78rem;color:var(--text-muted)">{{ now()->locale('es')->isoFormat('dddd D [de] MMMM, YYYY') }}</div>
</div>

{{-- ── Meta del año ── --}}
<div style="{{ $card }};margin-bottom:1rem">
    @if($dinero['meta'])
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:1rem;flex-wrap:wrap">
            <div style="font-weight:700">Meta {{ $dinero['anio'] }}: {{ $m($dinero['meta']) }} en comisiones</div>
            <div style="font-size:.85rem;font-weight:700;color:{{ $dinero['ritmo'] >= 0 ? '#047857' : '#b91c1c' }}">
                {{ $dinero['ritmo'] >= 0 ? 'Vas adelante del ritmo por ' : 'Vas atrás del ritmo por ' }}{{ $m(abs($dinero['ritmo'])) }}
            </div>
        </div>
        <div style="height:12px;border-radius:99px;background:#eef2f7;margin:.6rem 0 .35rem;overflow:hidden;position:relative">
            <div style="height:100%;width:{{ $dinero['avance'] }}%;background:linear-gradient(90deg,#10b981,#059669);border-radius:99px"></div>
            <div title="Dónde deberías ir hoy" style="position:absolute;top:0;bottom:0;left:{{ min(100, round(now()->dayOfYear / (now()->isLeapYear() ? 366 : 365) * 100)) }}%;width:2px;background:#0f172a;opacity:.45"></div>
        </div>
        <div style="{{ $sub }}">{{ $dinero['avance'] }} % cobrado · te faltan {{ $m($dinero['falta']) }} · la raya marca dónde deberías ir hoy.
            @if($dinero['camino_total'] > 0) Con lo que viene en camino (ponderado) llegarías a {{ min(999, round(($dinero['cobrado'] + $dinero['camino_total']) / $dinero['meta'] * 100)) }} %.@endif
        </div>
    @endif
    <details style="margin-top:{{ $dinero['meta'] ? '.4rem' : '0' }}" @if(! $dinero['meta']) open @endif>
        <summary style="{{ $sum }}">{{ $dinero['meta'] ? 'Cambiar meta' : '🎯 Fija tu meta del año: el tablero te dirá si vas adelante o atrás' }}</summary>
        <form method="POST" action="{{ route('admin.negocio.meta') }}" style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem;flex-wrap:wrap">
            @csrf
            <input name="meta" inputmode="decimal" value="{{ $dinero['meta'] ? number_format($dinero['meta'], 0, '.', ',') : '' }}" placeholder="Ej. 1,800,000" style="border:1px solid var(--border);border-radius:8px;padding:.4rem .6rem;width:170px">
            <button class="btn btn-primary btn-sm" type="submit">Guardar meta</button>
            <span style="{{ $sub }}">Comisión de Home del Valle (sin lo compartido) que quieres cobrar en {{ $dinero['anio'] }}.</span>
        </form>
    </details>
</div>

{{-- ── 1. Dinero ── --}}
<div style="{{ $h2 }}">💰 Dinero <span style="font-weight:400;font-size:.8rem;color:var(--text-muted)">¿cuánto gano y cuánto viene?</span></div>
@if($dinero['ventas_sin_comision'])
<div style="{{ $card }};border-left:4px solid #ef4444;margin-bottom:.75rem;font-size:.84rem">
    ⚠ {{ $dinero['ventas_sin_comision'] }} {{ $dinero['ventas_sin_comision'] === 1 ? 'venta cerrada no tiene' : 'ventas cerradas no tienen' }} comisión capturada: no cuentan aquí.
    <a href="{{ route('operations.index', ['type' => 'venta', 'estado' => 'cerradas']) }}" style="color:var(--primary);font-weight:600">Capturar en Vendidas →</a>
</div>
@endif
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem">
    <div style="{{ $card }};border-left:4px solid #059669">
        <div style="{{ $lbl }}">Cobrado en {{ $dinero['anio'] }}</div>
        <div style="{{ $big }};color:#047857">{{ $m($dinero['cobrado']) }}</div>
        <div style="{{ $sub }}">{{ $dinero['cobradas']->count() }} {{ $dinero['cobradas']->count() === 1 ? 'comisión' : 'comisiones' }} de Home del Valle</div>
        @if($dinero['cobradas']->isNotEmpty())
        <details><summary style="{{ $sum }}">Ver cuáles</summary>
            @foreach($dinero['cobradas'] as $c)<div style="{{ $li }}"><span>{{ $c['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($c['nombre'], 38) }}</span><span style="white-space:nowrap">{{ $m($c['monto']) }}</span></div>@endforeach
        </details>
        @endif
    </div>
    <div style="{{ $card }};border-left:4px solid #f59e0b">
        <div style="{{ $lbl }}">Por cobrar</div>
        <div style="{{ $big }}">{{ $m($dinero['por_cobrar']) }}</div>
        <div style="{{ $sub }}">ganado, todavía no pagado · {{ $dinero['n_por_cobrar'] }}</div>
        <a href="{{ route('admin.finance.commissions', ['ver' => 'por_cobrar']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ver y marcar cobradas →</a>
    </div>
    <div style="{{ $card }};border-left:4px solid #6366f1">
        <div style="{{ $lbl }}">En camino (ponderado por etapa)</div>
        <div style="{{ $big }}">{{ $m($dinero['camino_total']) }}</div>
        <div style="{{ $sub }}">{{ $dinero['camino']->count() }} tratos abiertos · {{ $m($dinero['camino_bruto']) }} si todos cierran</div>
        @if($dinero['camino']->isNotEmpty())
        <details><summary style="{{ $sum }}">Ver tratos</summary>
            @foreach($dinero['camino'] as $t)<div style="{{ $li }}"><a href="{{ $t['url'] }}" style="color:inherit;text-decoration:none">{{ $t['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($t['nombre'], 30) }} <span style="color:var(--text-muted)">· {{ $t['etapa'] }} ({{ round($t['prob'] * 100) }} %)</span></a><span style="white-space:nowrap">{{ $m($t['ponderada']) }}</span></div>@endforeach
        </details>
        @endif
    </div>
    <div style="{{ $card }}">
        <div style="{{ $lbl }}">Gastos de {{ now()->locale('es')->isoFormat('MMMM') }}</div>
        <div style="{{ $big }}">{{ $m($dinero['gastos_mes']) }}</div>
        <div style="{{ $sub }}">hoy solo se registran los de IA; los fijos llegan con Finanzas paso 2</div>
        <a href="{{ route('admin.finance.transactions', ['type' => 'expense']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ver gastos →</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:1rem">
{{-- ── 2. Predios → constructoras ── --}}
<div>
    <div style="{{ $h2 }}">🏗 Predios → constructoras <span style="font-weight:400;font-size:.8rem;color:var(--text-muted)">tu ingreso #1</span></div>
    <div style="{{ $card }}">
        @if($predios)
            @php
                $pasos = [['Con carta', $predios['con_carta']], ['Respondieron', $predios['respondieron']], ['Interesados', $predios['interesados']], ['Visita de diagnóstico', $predios['visita']], ['Captados', $predios['captados']]];
                $tope = max(1, $predios['con_carta']);
            @endphp
            @foreach($pasos as [$nombre, $n])
                <div style="display:flex;align-items:center;gap:.6rem;margin:.3rem 0">
                    <div style="width:140px;font-size:.8rem">{{ $nombre }}</div>
                    <div style="flex:1;height:18px;background:#f1f5f9;border-radius:6px;overflow:hidden"><div style="height:100%;width:{{ max(2, round($n / $tope * 100)) }}%;background:#0e7490;border-radius:6px"></div></div>
                    <div style="width:44px;text-align:right;font-weight:700;font-size:.85rem">{{ number_format($n) }}</div>
                </div>
            @endforeach
            <div style="{{ $sub }};margin-top:.5rem">{{ number_format($predios['cartas']) }} cartas enviadas en total.
                @if($predios['con_carta']) Respuesta: {{ round($predios['respondieron'] / $predios['con_carta'] * 100, 1) }} % de los predios con carta.@endif</div>
            @if($predios['ultimos']->isNotEmpty())
            <details><summary style="{{ $sum }}">Últimos que respondieron</summary>
                @foreach($predios['ultimos'] as $pp)<div style="{{ $li }}"><span>{{ \Illuminate\Support\Str::limit(trim(($pp->calle ?? '') . ' ' . ($pp->numero ?? '') . ($pp->colonia ? ', ' . $pp->colonia : '')) ?: 'Predio #' . $pp->id, 40) }}</span><span style="color:var(--text-muted)">{{ \App\Models\PredioProspecto::ESTADOS[$pp->estado] ?? $pp->estado }}</span></div>@endforeach
            </details>
            @endif
            <a href="{{ route('prospeccion-predios.index') }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ir a Prospección →</a>
        @else
            <div style="{{ $sub }}">Sin datos de prospección todavía.</div>
        @endif
    </div>
</div>

{{-- ── 3. Inventario ── --}}
<div>
    <div style="{{ $h2 }}">🏠 Inventario <span style="font-weight:400;font-size:.8rem;color:var(--text-muted)">¿lo que tengo se vende?</span></div>
    <div style="{{ $card }}">
        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-bottom:.4rem">
            <div><div style="{{ $lbl }}">Disponibles</div><div style="{{ $big }}">{{ $inventario['total'] }}</div><div style="{{ $sub }}">{{ $inventario['venta'] }} venta · {{ $inventario['renta'] }} renta</div></div>
            <div><div style="{{ $lbl }}">Nuevas este mes</div><div style="{{ $big }}">{{ $inventario['exclusivas_mes'] }}</div><div style="{{ $sub }}">{{ $inventario['captaciones_mes'] }} captaciones iniciadas</div></div>
        </div>
        @foreach([
            ['viejas', '⏳ Más de 60 días publicadas', 'Tu promesa es 45–60 días: revisa precio o estrategia.', '#b45309'],
            ['caras', '🔺 Arriba del mercado', 'Más de 10 % arriba de su colonia en el Observatorio.', '#b91c1c'],
            ['sin_visitas', '👀 Sin visitas en 14 días', 'Nadie ha ido a verlas en dos semanas.', '#475569'],
        ] as [$k, $titulo, $porque, $color])
            <details style="border-top:1px solid var(--border);padding-top:.45rem;margin-top:.45rem">
                <summary style="cursor:pointer;list-style:none;display:flex;justify-content:space-between;font-size:.84rem">
                    <span>{{ $titulo }}</span><strong style="color:{{ $inventario[$k]->count() ? $color : 'var(--text-muted)' }}">{{ $inventario[$k]->count() }}</strong>
                </summary>
                <div style="{{ $sub }}">{{ $porque }}</div>
                @forelse($inventario[$k]->take(12) as $f)
                    <div style="{{ $li }}"><a href="{{ route('properties.show', $f['p']) }}" style="color:inherit;text-decoration:none">{{ \Illuminate\Support\Str::limit($f['p']->title, 40) }}</a>
                        <span style="white-space:nowrap;color:var(--text-muted)">@if($f['dias'] !== null){{ $f['dias'] }} días @endif @if($k === 'caras' && $f['mercado']) · {{ $f['mercado']['rango'] }}@endif</span></div>
                @empty
                    <div style="{{ $sub }}">Ninguna. 👌</div>
                @endforelse
            </details>
        @endforeach
    </div>
</div>
</div>

{{-- ── 4. Demanda ── --}}
<div style="{{ $h2 }}">📈 Demanda <span style="font-weight:400;font-size:.8rem;color:var(--text-muted)">¿de dónde vienen y dónde se pierden?</span></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem">
    <div style="{{ $card }}"><div style="{{ $lbl }}">Leads últimos 30 días</div><div style="{{ $big }}">{{ number_format($demanda['leads_30']) }}</div>
        <div style="{{ $sub }}">sin contar repetidos</div></div>
    <div style="{{ $card }};border-left:4px solid {{ ($demanda['contactados_pct'] ?? 0) >= 60 ? '#059669' : '#ef4444' }}"><div style="{{ $lbl }}">Contactados</div>
        <div style="{{ $big }}">{{ $demanda['contactados_pct'] !== null ? $demanda['contactados_pct'] . ' %' : '—' }}</div><div style="{{ $sub }}">de los leads de 30 días</div></div>
    <div style="{{ $card }};border-left:4px solid {{ $demanda['mediana_horas'] !== null && $demanda['mediana_horas'] <= 2 ? '#059669' : '#f59e0b' }}"><div style="{{ $lbl }}">Primera respuesta (mediana)</div>
        <div style="{{ $big }}">@if($demanda['mediana_horas'] === null)—@elseif($demanda['mediana_horas'] < 1){{ round($demanda['mediana_horas'] * 60) }} min @elseif($demanda['mediana_horas'] < 48){{ round($demanda['mediana_horas'], 1) }} h @else{{ round($demanda['mediana_horas'] / 24, 1) }} días @endif</div>
        <div style="{{ $sub }}">quien responde en la primera hora gana el lead</div></div>
    <div style="{{ $card }};border-left:4px solid {{ $demanda['por_contactar'] ? '#ef4444' : '#059669' }}"><div style="{{ $lbl }}">Por contactar hoy</div>
        <div style="{{ $big }}">{{ $demanda['por_contactar'] ?? '—' }}</div>
        <a href="{{ route('admin.form-submissions.index', ['bandeja' => 'por_contactar']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Abrir la bandeja →</a></div>
</div>
@if($demanda['embudo'])
<div style="{{ $card }};margin-top:.75rem">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:.5rem;align-items:baseline">
        <div style="font-weight:700;font-size:.9rem">Embudo de los últimos 90 días</div>
        <a href="{{ route('admin.embudo', ['periodo' => '90']) }}" style="font-size:.78rem;color:var(--primary);font-weight:600;text-decoration:none">Ver por canal →</a>
    </div>
    @php $e = $demanda['embudo']; $topeE = max(1, $e['leads']); @endphp
    <div style="display:flex;gap:.4rem;align-items:flex-end;margin-top:.7rem;flex-wrap:wrap">
        @foreach(['leads' => 'Leads', 'contesto' => 'Contestaron', 'visita' => 'Visita u opinión', 'trato' => 'Trato', 'cierre' => 'Cerrados'] as $k => $n)
            @php $v = (int) ($e[$k] ?? 0); $prev = $loop->first ? null : (int) ($e[array_keys(\App\Support\EmbudoCanales::ETAPAS)[$loop->index - 1]] ?? 0); @endphp
            <div style="flex:1;min-width:90px;text-align:center">
                <div style="height:{{ max(6, round($v / $topeE * 90)) }}px;background:{{ $loop->first ? '#c7d2fe' : '#6366f1' }};border-radius:6px 6px 0 0;opacity:{{ 1 - $loop->index * 0.12 }}"></div>
                <div style="font-weight:800;margin-top:.3rem">{{ number_format($v) }}</div>
                <div style="font-size:.72rem;color:var(--text-muted)">{{ $n }}</div>
                @if($prev)<div style="font-size:.7rem;color:{{ $prev && $v / $prev < .25 ? '#b91c1c' : 'var(--text-muted)' }}">{{ round($v / $prev * 100) }} % del paso anterior</div>@endif
            </div>
        @endforeach
    </div>
    @php $peor = collect(['contesto' => 'Contestar', 'visita' => 'Llevar a visita', 'trato' => 'Convertir en trato', 'cierre' => 'Cerrar'])->map(function ($n, $k) use ($e) { $orden = array_keys(\App\Support\EmbudoCanales::ETAPAS); $prev = (int) ($e[$orden[array_search($k, $orden) - 1]] ?? 0); return $prev ? ['n' => $n, 'tasa' => ($e[$k] ?? 0) / $prev] : null; })->filter()->sortBy('tasa')->first(); @endphp
    @if($peor)<div style="{{ $sub }};margin-top:.6rem">🔎 Donde más se pierde: <strong>{{ $peor['n'] }}</strong> (solo {{ round($peor['tasa'] * 100) }} % pasa).</div>@endif
</div>
@endif

<p style="{{ $sub }};margin-top:1.5rem">Próximamente: comparación contra el mes anterior, pronóstico del trimestre, rentas y renovaciones, equipo y «3 cosas que mover esta semana».</p>
@endsection
