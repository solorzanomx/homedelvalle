@extends('layouts.app-sidebar')
@section('title', 'Negocio')

{{-- Tablero del negocio (docs/funcionalidades/tablero-negocio.md). Diseño 2026-12-15: franja héroe con anillo y curva del año,
     embudos que se angostan, mapa de calor del inventario, medidor de respuesta, números que cuentan.
     Colores con significado fijo: verde = entró, ámbar = pendiente, índigo = en camino, rojo = alerta.
     Estilos en línea (sin <style> anidado); Chart.js por CDN como en analytics. --}}
@section('content')
@php
    $VERDE = '#059669'; $AMBAR = '#f59e0b'; $INDIGO = '#6366f1'; $ROJO = '#dc2626'; $NAVY = '#0E304B';
    $m = fn ($v) => '$' . number_format((float) $v, 0);
    $num = fn ($v, $prefijo = '') => '<span data-count="' . (float) $v . '" data-prefijo="' . $prefijo . '">' . $prefijo . number_format((float) $v, 0) . '</span>';
    $card = 'background:var(--card);border:1px solid #eef1f5;border-radius:18px;padding:1.1rem 1.2rem;box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 24px -12px rgba(15,23,42,.08)';
    $lbl = 'font-size:.72rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#8a94a6';
    $big = 'font-size:1.75rem;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums;letter-spacing:-.02em';
    $sub = 'font-size:.75rem;color:#8a94a6;margin-top:.2rem';
    $sum = 'cursor:pointer;font-size:.76rem;color:' . $INDIGO . ';font-weight:600;margin-top:.55rem;list-style:none';
    $li = 'display:flex;justify-content:space-between;gap:.75rem;padding:.4rem 0;border-top:1px solid #f1f4f8;font-size:.8rem';
    $h2 = 'font-size:1.02rem;font-weight:800;margin:1.6rem 0 .7rem;display:flex;align-items:baseline;gap:.5rem;letter-spacing:-.01em;flex-wrap:wrap';
    $hint = 'font-weight:500;font-size:.8rem;color:#8a94a6';
    $pctAnio = round(now()->dayOfYear / (now()->isLeapYear() ? 366 : 365) * 100);
    $avance = $dinero['avance'] ?? 0;
    $circ = 2 * M_PI * 52;
@endphp

{{-- ══ Franja héroe ══ --}}
<div style="background:linear-gradient(135deg,{{ $NAVY }} 0%,#163f63 60%,#1d4f7a 100%);border-radius:22px;padding:1.4rem 1.5rem;color:#fff;margin-bottom:1.2rem;box-shadow:0 20px 40px -24px rgba(14,48,75,.6)">
    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:baseline;margin-bottom:1rem">
        <div>
            <div style="font-size:1.5rem;font-weight:800;letter-spacing:-.02em">Negocio</div>
            <div style="font-size:.85rem;opacity:.75">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM, YYYY')) }} · toca cualquier número para ver de qué está hecho</div>
        </div>
        @if($dinero['meta'])
            <div style="font-size:.82rem;font-weight:700;padding:.35rem .8rem;border-radius:99px;background:{{ $dinero['ritmo'] >= 0 ? 'rgba(16,185,129,.18)' : 'rgba(248,113,113,.18)' }};color:{{ $dinero['ritmo'] >= 0 ? '#6ee7b7' : '#fca5a5' }}">
                {{ $dinero['ritmo'] >= 0 ? '▲ Adelante del ritmo por ' : '▼ Atrás del ritmo por ' }}{{ $m(abs($dinero['ritmo'])) }}
            </div>
        @endif
    </div>

    <div style="display:flex;gap:1.4rem;align-items:center;flex-wrap:wrap">
        {{-- Anillo de la meta --}}
        <div style="text-align:center;flex:0 0 220px;margin:0 auto">
            <div style="position:relative;width:170px;height:170px;margin:0 auto">
                <svg viewBox="0 0 120 120" width="170" height="170" style="transform:rotate(-90deg)">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="11"/>
                    @if($dinero['meta'])
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#34d399" stroke-width="11" stroke-linecap="round"
                            stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $circ * (1 - $avance / 100) }}"/>
                    {{-- marca de dónde deberías ir hoy --}}
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#fff" stroke-width="13" stroke-dasharray="1.6 {{ $circ }}" stroke-dashoffset="{{ -$circ * $pctAnio / 100 }}" opacity=".9"/>
                    @endif
                </svg>
                <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center">
                    @if($dinero['meta'])
                        <div style="font-size:2.1rem;font-weight:800;line-height:1;font-variant-numeric:tabular-nums">{!! $num($avance) !!}%</div>
                        <div style="font-size:.7rem;opacity:.75;margin-top:.25rem">de la meta {{ $dinero['anio'] }}</div>
                    @else
                        <div style="font-size:.8rem;opacity:.85;padding:0 1rem">Fija tu meta para ver tu avance</div>
                    @endif
                </div>
            </div>
            <div style="font-size:.78rem;opacity:.85;margin-top:.4rem">{{ $m($dinero['cobrado']) }} @if($dinero['meta']) de {{ $m($dinero['meta']) }} @endif</div>
            @if($dinero['meta'])<div style="font-size:.68rem;opacity:.6">la marca blanca = dónde deberías ir hoy</div>@endif
            <details style="margin-top:.3rem" @if(! $dinero['meta']) open @endif>
                <summary style="cursor:pointer;font-size:.74rem;color:#a5b4fc;list-style:none">{{ $dinero['meta'] ? 'Cambiar meta' : '🎯 Fijar meta del año' }}</summary>
                <form method="POST" action="{{ route('admin.negocio.meta') }}" style="display:flex;gap:.35rem;justify-content:center;margin-top:.4rem">
                    @csrf
                    <input name="meta" inputmode="decimal" value="{{ $dinero['meta'] ? number_format($dinero['meta'], 0, '.', ',') : '' }}" placeholder="1,800,000" style="border:0;border-radius:8px;padding:.35rem .5rem;width:120px;color:#0f172a">
                    <button type="submit" style="border:0;border-radius:8px;padding:.35rem .6rem;background:#34d399;color:#064e3b;font-weight:700;cursor:pointer">OK</button>
                </form>
            </details>
        </div>

        {{-- Curva del año: ritmo ideal, cobrado acumulado y pronóstico --}}
        <div style="flex:1 1 380px;min-width:0">
            <div style="position:relative;height:190px"><canvas id="curvaAnio"></canvas></div>
            <div style="display:flex;gap:1.2rem;flex-wrap:wrap;margin-top:.6rem;font-size:.78rem;align-items:baseline">
                <div><span style="opacity:.7">Por cobrar</span> <strong style="font-size:1rem;color:#fcd34d">{!! $num($dinero['por_cobrar'], '$') !!}</strong></div>
                <div><span style="opacity:.7">En camino</span> <strong style="font-size:1rem;color:#c7d2fe">{!! $num($dinero['camino_total'], '$') !!}</strong></div>
                @if($dinero['meta'])<div><span style="opacity:.7">Te faltan</span> <strong style="font-size:1rem">{!! $num($dinero['falta'], '$') !!}</strong></div>@endif
                <div style="margin-left:auto;opacity:.65;display:flex;gap:.8rem;flex-wrap:wrap">
                    <span><span style="display:inline-block;width:14px;height:3px;background:#34d399;vertical-align:middle"></span> cobrado</span>
                    <span><span style="display:inline-block;width:14px;border-top:2px dashed rgba(255,255,255,.6);vertical-align:middle"></span> ritmo de la meta</span>
                    <span><span style="display:inline-block;width:14px;height:8px;background:rgba(165,180,252,.35);vertical-align:middle"></span> con lo que viene</span>
                </div>
            </div>
        </div>
    </div>
</div>

@if($dinero['ventas_sin_comision'])
<div style="{{ $card }};border-left:4px solid {{ $ROJO }};margin-bottom:1rem;font-size:.84rem;padding:.75rem 1rem">
    ⚠ {{ $dinero['ventas_sin_comision'] }} {{ $dinero['ventas_sin_comision'] === 1 ? 'venta cerrada no tiene' : 'ventas cerradas no tienen' }} comisión capturada: no cuentan aquí.
    <a href="{{ route('operations.index', ['type' => 'venta', 'estado' => 'cerradas']) }}" style="color:{{ $INDIGO }};font-weight:700">Capturar en Vendidas →</a>
</div>
@endif

{{-- ══ Dinero ══ --}}
<div style="{{ $h2 }}">💰 Dinero <span style="{{ $hint }}">¿cuánto gano y cuánto viene?</span></div>
@php
    $etapas = $dinero['camino']->groupBy('etapa')->map(fn ($g) => $g->sum('ponderada'))->sortDesc();
    $paleta = ['#312e81', '#4338ca', '#6366f1', '#818cf8', '#a5b4fc', '#c7d2fe', '#e0e7ff'];
    $totalCamino = max(1, $dinero['camino_total']);
    $mesActual = now()->month;
    $maxMes = max(1, max($dinero['por_mes']));
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:.9rem">
    <div style="{{ $card }}">
        <div style="{{ $lbl }}">Cobrado en {{ $dinero['anio'] }}</div>
        <div style="{{ $big }};color:{{ $VERDE }}">{!! $num($dinero['cobrado'], '$') !!}</div>
        <div style="display:flex;align-items:flex-end;gap:3px;height:34px;margin-top:.55rem">
            @foreach($dinero['por_mes'] as $i => $v)
                <div title="{{ ucfirst(\Carbon\Carbon::create(null, $i + 1, 1)->locale('es')->isoFormat('MMMM')) }}: {{ $m($v) }}" style="flex:1;height:{{ max(3, round($v / $maxMes * 34)) }}px;border-radius:3px;background:{{ $i + 1 === $mesActual ? $VERDE : ($i + 1 > $mesActual ? '#eef1f5' : '#a7f3d0') }}"></div>
            @endforeach
        </div>
        <div style="{{ $sub }}">{{ $dinero['cobradas']->count() }} {{ $dinero['cobradas']->count() === 1 ? 'comisión' : 'comisiones' }} de Home del Valle · por mes</div>
        @if($dinero['cobradas']->isNotEmpty())
        <details><summary style="{{ $sum }}">Ver cuáles</summary>
            @foreach($dinero['cobradas'] as $c)<div style="{{ $li }}"><span>{{ $c['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($c['nombre'], 34) }}</span><span style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $m($c['monto']) }}</span></div>@endforeach
        </details>
        @endif
    </div>
    <div style="{{ $card }}">
        <div style="{{ $lbl }}">Por cobrar</div>
        <div style="{{ $big }};color:#b45309">{!! $num($dinero['por_cobrar'], '$') !!}</div>
        <div style="{{ $sub }}">ganado, todavía no pagado · {{ $dinero['n_por_cobrar'] }}</div>
        <a href="{{ route('admin.finance.commissions', ['ver' => 'por_cobrar']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ver y marcar cobradas →</a>
    </div>
    <div style="{{ $card }}">
        <div style="{{ $lbl }}">En camino · ponderado</div>
        <div style="{{ $big }};color:{{ $INDIGO }}">{!! $num($dinero['camino_total'], '$') !!}</div>
        @if($etapas->isNotEmpty())
        <div style="display:flex;height:10px;border-radius:99px;overflow:hidden;margin-top:.6rem;background:#eef1f5">
            @foreach($etapas as $etapa => $v)<div title="{{ $etapa }}: {{ $m($v) }}" style="width:{{ $v / $totalCamino * 100 }}%;background:{{ $paleta[$loop->index % count($paleta)] }}"></div>@endforeach
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.25rem .7rem;margin-top:.4rem">
            @foreach($etapas->take(4) as $etapa => $v)<span style="font-size:.7rem;color:#64748b"><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:{{ $paleta[$loop->index % count($paleta)] }}"></span> {{ $etapa }}</span>@endforeach
        </div>
        @endif
        <div style="{{ $sub }}">{{ $dinero['camino']->count() }} tratos · {{ $m($dinero['camino_bruto']) }} si todos cierran</div>
        @if($dinero['camino']->isNotEmpty())
        <details><summary style="{{ $sum }}">Ver tratos</summary>
            @foreach($dinero['camino'] as $t)<div style="{{ $li }}"><a href="{{ $t['url'] }}" style="color:inherit;text-decoration:none">{{ $t['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($t['nombre'], 26) }} <span style="color:#8a94a6">· {{ $t['etapa'] }} {{ round($t['prob'] * 100) }} %</span></a><span style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $m($t['ponderada']) }}</span></div>@endforeach
        </details>
        @endif
    </div>
    <div style="{{ $card }}">
        <div style="{{ $lbl }}">Gastos de {{ now()->locale('es')->isoFormat('MMMM') }}</div>
        <div style="{{ $big }}">{!! $num($dinero['gastos_mes'], '$') !!}</div>
        <div style="{{ $sub }}">hoy solo se registran los de IA; los fijos llegan con Finanzas paso 2</div>
        <a href="{{ route('admin.finance.transactions', ['type' => 'expense']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ver gastos →</a>
    </div>
</div>

{{-- ══ Predios y Demanda: embudos que se angostan ══ --}}
@php
    $tasasDe = function (array $pasos) {
        $tasas = [];
        foreach ($pasos as $i => [$n, $v]) { if ($i > 0) { $tasas[$i] = $pasos[$i - 1][1] ? $v / $pasos[$i - 1][1] : null; } }
        $peor = collect($tasas)->filter(fn ($t) => $t !== null)->sort()->keys()->first();
        return [max(1, $pasos[0][1]), $tasas, $peor];
    };
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:1rem">
<div>
    <div style="{{ $h2 }}">🏗 Predios → constructoras <span style="{{ $hint }}">tu ingreso #1</span></div>
    <div style="{{ $card }}">
        @if($predios)
            @php
                $pasos = [['Con carta', $predios['con_carta']], ['Respondieron', $predios['respondieron']], ['Interesados', $predios['interesados']], ['Visita', $predios['visita']], ['Captados', $predios['captados']]];
                [$tope, $tasas, $peor] = $tasasDe($pasos);
            @endphp
            @foreach($pasos as $i => [$nombre, $n])
                @if($i > 0)
                    <div style="text-align:center;margin:.12rem 0"><span style="font-size:.68rem;font-weight:700;padding:.1rem .5rem;border-radius:99px;background:{{ $i === $peor ? '#fee2e2' : '#f1f5f9' }};color:{{ $i === $peor ? $ROJO : '#64748b' }}">{{ $tasas[$i] !== null ? round($tasas[$i] * 100) . ' % pasa' : '—' }}@if($i === $peor) · aquí se pierde más @endif</span></div>
                @endif
                <div style="margin:0 auto;width:{{ max(26, round($n / $tope * 100)) }}%;background:linear-gradient(90deg,#0e7490,#0891b2);color:#fff;border-radius:10px;padding:.45rem .7rem;display:flex;justify-content:space-between;font-size:.8rem">
                    <span>{{ $nombre }}</span><strong style="font-variant-numeric:tabular-nums">{{ number_format($n) }}</strong>
                </div>
            @endforeach
            <div style="{{ $sub }};margin-top:.7rem;text-align:center">{{ number_format($predios['cartas']) }} cartas enviadas en total</div>
            @if($predios['ultimos']->isNotEmpty())
            <details><summary style="{{ $sum }}">Últimos que respondieron</summary>
                @foreach($predios['ultimos'] as $pp)<div style="{{ $li }}"><span>{{ \Illuminate\Support\Str::limit(trim(($pp->calle ?? '') . ' ' . ($pp->numero ?? '') . ($pp->colonia ? ', ' . $pp->colonia : '')) ?: 'Predio #' . $pp->id, 40) }}</span><span style="color:#8a94a6">{{ \App\Models\PredioProspecto::ESTADOS[$pp->estado] ?? $pp->estado }}</span></div>@endforeach
            </details>
            @endif
            <a href="{{ route('prospeccion-predios.index') }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ir a Prospección →</a>
        @else
            <div style="{{ $sub }}">Sin datos de prospección todavía.</div>
        @endif
    </div>
</div>

<div>
    <div style="{{ $h2 }}">📈 Demanda <span style="{{ $hint }}">últimos 90 días</span></div>
    <div style="{{ $card }}">
        @if($demanda['embudo'])
            @php
                $e = $demanda['embudo'];
                $pasosD = [['Leads', (int) $e['leads']], ['Contestaron', (int) $e['contesto']], ['Visita u opinión', (int) $e['visita']], ['Trato', (int) $e['trato']], ['Cerrados', (int) $e['cierre']]];
                [$topeD, $tasasD, $peorD] = $tasasDe($pasosD);
            @endphp
            @foreach($pasosD as $i => [$nombre, $n])
                @if($i > 0)
                    <div style="text-align:center;margin:.12rem 0"><span style="font-size:.68rem;font-weight:700;padding:.1rem .5rem;border-radius:99px;background:{{ $i === $peorD ? '#fee2e2' : '#f1f5f9' }};color:{{ $i === $peorD ? $ROJO : '#64748b' }}">{{ $tasasD[$i] !== null ? round($tasasD[$i] * 100) . ' % pasa' : '—' }}@if($i === $peorD) · aquí se pierde más @endif</span></div>
                @endif
                <div style="margin:0 auto;width:{{ max(26, round($n / $topeD * 100)) }}%;background:linear-gradient(90deg,#4f46e5,{{ $INDIGO }});color:#fff;border-radius:10px;padding:.45rem .7rem;display:flex;justify-content:space-between;font-size:.8rem">
                    <span>{{ $nombre }}</span><strong style="font-variant-numeric:tabular-nums">{{ number_format($n) }}</strong>
                </div>
            @endforeach
            @php $canales = $demanda['canales']; $totC = max(1, $canales->sum('leads')); $pal = ['#4f46e5', '#0891b2', '#f59e0b', '#10b981', '#ec4899']; @endphp
            @if($canales->isNotEmpty())
            <div style="margin-top:.9rem;{{ $lbl }}">De dónde vienen</div>
            <div style="display:flex;height:12px;border-radius:99px;overflow:hidden;margin-top:.35rem">
                @foreach($canales as $c)<div title="{{ $c['nombre'] }}: {{ $c['leads'] }} leads" style="width:{{ $c['leads'] / $totC * 100 }}%;background:{{ $pal[$loop->index % 5] }}"></div>@endforeach
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.25rem .8rem;margin-top:.4rem">
                @foreach($canales as $c)<span style="font-size:.7rem;color:#64748b"><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:{{ $pal[$loop->index % 5] }}"></span> {{ \Illuminate\Support\Str::limit($c['nombre'], 22) }} · {{ $c['leads'] }}</span>@endforeach
            </div>
            @endif
            <a href="{{ route('admin.embudo', ['periodo' => '90']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Ver por canal →</a>
        @endif
    </div>
</div>
</div>

{{-- ══ Velocidad de respuesta: medidor + cifras ══ --}}
@php
    $h = $demanda['mediana_horas'];
    $angulo = $h === null ? -90 : -90 + min(180, $h / 8 * 180);   // escala 0–8 h
    $textoH = $h === null ? '—' : ($h < 1 ? round($h * 60) . ' min' : ($h < 48 ? round($h, 1) . ' h' : round($h / 24, 1) . ' días'));
    $colorH = $h === null ? '#8a94a6' : ($h <= 1 ? $VERDE : ($h <= 4 ? $AMBAR : $ROJO));
@endphp
<div style="{{ $h2 }}">⚡ Velocidad de respuesta <span style="{{ $hint }}">quien contesta en la primera hora gana el lead</span></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.9rem">
    <div style="{{ $card }};text-align:center">
        <svg viewBox="0 0 200 112" width="100%" style="max-width:230px">
            <path d="M20,100 A80,80 0 0,1 47.6,39.6" fill="none" stroke="{{ $VERDE }}" stroke-width="15" stroke-linecap="round"/>
            <path d="M52,36 A80,80 0 0,1 148,36" fill="none" stroke="{{ $AMBAR }}" stroke-width="15"/>
            <path d="M152.4,39.6 A80,80 0 0,1 180,100" fill="none" stroke="{{ $ROJO }}" stroke-width="15" stroke-linecap="round"/>
            @if($h !== null)
            <g transform="rotate({{ $angulo }} 100 100)"><line x1="100" y1="100" x2="100" y2="36" stroke="#0f172a" stroke-width="4" stroke-linecap="round"/></g>
            <circle cx="100" cy="100" r="7" fill="#0f172a"/>
            @endif
        </svg>
        <div style="{{ $big }};color:{{ $colorH }};margin-top:-.1rem">{{ $textoH }}</div>
        <div style="{{ $sub }}">mediana de la primera respuesta · 30 días</div>
    </div>
    <div style="{{ $card }}"><div style="{{ $lbl }}">Leads · 30 días</div><div style="{{ $big }}">{!! $num($demanda['leads_30']) !!}</div><div style="{{ $sub }}">sin contar repetidos</div></div>
    <div style="{{ $card }}"><div style="{{ $lbl }}">Contactados</div>
        <div style="{{ $big }};color:{{ ($demanda['contactados_pct'] ?? 0) >= 60 ? $VERDE : $ROJO }}">{{ $demanda['contactados_pct'] !== null ? $demanda['contactados_pct'] . ' %' : '—' }}</div>
        <div style="height:8px;border-radius:99px;background:#eef1f5;margin-top:.6rem;overflow:hidden;position:relative"><div style="height:100%;width:{{ $demanda['contactados_pct'] ?? 0 }}%;background:{{ ($demanda['contactados_pct'] ?? 0) >= 60 ? $VERDE : $ROJO }}"></div><div style="position:absolute;left:60%;top:-2px;bottom:-2px;width:2px;background:#0f172a;opacity:.35"></div></div>
        <div style="{{ $sub }}">de los leads de 30 días · la raya es la meta (60 %)</div></div>
    <div style="{{ $card }}"><div style="{{ $lbl }}">Por contactar hoy</div>
        <div style="{{ $big }};color:{{ $demanda['por_contactar'] ? $ROJO : $VERDE }}">{!! $num($demanda['por_contactar'] ?? 0) !!}</div>
        <a href="{{ route('admin.form-submissions.index', ['bandeja' => 'por_contactar']) }}" style="{{ $sum }};display:inline-block;text-decoration:none">Abrir la bandeja →</a></div>
</div>

{{-- ══ Inventario: mapa de calor ══ --}}
<div style="{{ $h2 }}">🏠 Inventario <span style="{{ $hint }}">{{ $inventario['total'] }} disponibles · {{ $inventario['venta'] }} venta · {{ $inventario['renta'] }} renta · {{ $inventario['exclusivas_mes'] }} nuevas este mes</span></div>
@php $col = ['rojo' => $ROJO, 'ambar' => $AMBAR, 'verde' => $VERDE]; $nCol = $inventario['filas']->countBy('color'); @endphp
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.7rem">
    <span style="font-size:.74rem;padding:.25rem .65rem;border-radius:99px;background:#fee2e2;color:{{ $ROJO }};font-weight:700">● {{ $nCol['rojo'] ?? 0 }} urgentes · +60 días y arriba del mercado</span>
    <span style="font-size:.74rem;padding:.25rem .65rem;border-radius:99px;background:#fef3c7;color:#b45309;font-weight:700">● {{ $nCol['ambar'] ?? 0 }} a vigilar · +45 días, sin visitas o caras</span>
    <span style="font-size:.74rem;padding:.25rem .65rem;border-radius:99px;background:#d1fae5;color:{{ $VERDE }};font-weight:700">● {{ $nCol['verde'] ?? 0 }} sanas</span>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:.75rem">
    @forelse($inventario['filas'] as $f)
        @php $p = $f['p']; $c = $col[$f['color']]; $dias = $f['dias']; $foto = $p->cover_photo_url; @endphp
        <a href="{{ route('properties.show', $p) }}" style="text-decoration:none;color:inherit;background:var(--card);border-radius:14px;overflow:hidden;border:1px solid #eef1f5;box-shadow:0 1px 2px rgba(15,23,42,.04);border-top:4px solid {{ $c }};display:block">
            <div style="height:92px;background:#e2e8f0 center/cover no-repeat;{{ $foto ? "background-image:url('" . e($foto) . "');" : '' }}display:flex;align-items:flex-start;justify-content:flex-end;padding:.4rem">
                <span style="font-size:.66rem;font-weight:700;padding:.15rem .45rem;border-radius:99px;background:rgba(15,23,42,.65);color:#fff">{{ $f['renta'] ? 'Renta' : 'Venta' }}</span>
            </div>
            <div style="padding:.6rem .7rem .7rem">
                <div style="font-size:.78rem;font-weight:700;line-height:1.25;height:2.5em;overflow:hidden">{{ $p->title }}</div>
                <div style="height:6px;border-radius:99px;background:#eef1f5;margin-top:.45rem;overflow:hidden" title="Días publicada (promesa: 45–60)">
                    <div style="height:100%;width:{{ $dias !== null ? min(100, round($dias / 60 * 100)) : 0 }}%;background:{{ $c }}"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.68rem;color:#64748b;margin-top:.3rem">
                    <span>{{ $dias !== null ? $dias . ' días' : 'sin fecha' }}</span>
                    <span>@if(($f['mercado']['texto'] ?? null) === 'Arriba del mercado')<span style="color:{{ $ROJO }};font-weight:700">▲ caro</span>@elseif($f['sin_visitas'])sin visitas @else ✓ @endif</span>
                </div>
            </div>
        </a>
    @empty
        <div style="{{ $card }};{{ $sub }}">No hay inmuebles disponibles.</div>
    @endforelse
</div>

<p style="{{ $sub }};margin-top:1.6rem;text-align:center">Próximamente: comparación contra el mes anterior, pronóstico del trimestre, rentas y renovaciones, equipo y «3 cosas que mover esta semana».</p>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    // Números que cuentan hacia arriba (respeta «reducir movimiento»)
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-count]').forEach(el => {
        const fin = parseFloat(el.dataset.count) || 0, pre = el.dataset.prefijo || '';
        if (reduce || fin === 0) return;
        const t0 = performance.now(), dur = 900;
        const paso = t => { const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
            el.textContent = pre + Math.round(fin * e).toLocaleString('en-US'); if (k < 1) requestAnimationFrame(paso); };
        requestAnimationFrame(paso);
    });

    // Curva del año: cobrado acumulado, ritmo de la meta y pronóstico con lo que viene en camino
    const el = document.getElementById('curvaAnio');
    if (!el || typeof Chart === 'undefined') return;
    const porMes = @json($dinero['por_mes']);
    const meta = @json($dinero['meta']);
    const camino = @json($dinero['camino_total']);
    const mesActual = {{ now()->month }};
    const meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    let acc = 0; const cobrado = porMes.map((v, i) => { acc += v; return i < mesActual ? acc : null; });
    const ritmo = meta ? meses.map((_, i) => Math.round(meta * (i + 1) / 12)) : [];
    const ultimo = cobrado[mesActual - 1] ?? 0;
    // Pronóstico: lo en camino se reparte en los meses que quedan (si es diciembre, se suma al mismo mes)
    const restantes = Math.max(1, 12 - mesActual);
    const prono = meses.map((_, i) => i < mesActual - 1 ? null : (i === mesActual - 1 ? (mesActual === 12 ? ultimo + camino : ultimo) : Math.round(ultimo + camino * (i - mesActual + 1) / restantes)));
    const g = el.getContext('2d').createLinearGradient(0, 0, 0, 190);
    g.addColorStop(0, 'rgba(52,211,153,.45)'); g.addColorStop(1, 'rgba(52,211,153,0)');
    const fmt = v => '$' + Math.round(v).toLocaleString('en-US');
    new Chart(el, {
        type: 'line',
        data: { labels: meses, datasets: [
            { label: 'Cobrado', data: cobrado, borderColor: '#34d399', backgroundColor: g, fill: true, tension: .35, borderWidth: 3, pointRadius: 0, pointHoverRadius: 5 },
            { label: 'Con lo que viene', data: prono, borderColor: 'rgba(165,180,252,.9)', backgroundColor: 'rgba(165,180,252,.18)', fill: false, borderDash: [4, 4], tension: .35, borderWidth: 2, pointRadius: (c) => c.dataIndex === 11 ? 4 : 0 },
            ...(meta ? [{ label: 'Ritmo de la meta', data: ritmo, borderColor: 'rgba(255,255,255,.55)', borderDash: [6, 6], borderWidth: 1.5, pointRadius: 0, fill: false }] : []),
        ]},
        options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { filter: i => i.raw !== null, callbacks: { label: c => c.dataset.label + ': ' + fmt(c.raw) } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: 'rgba(255,255,255,.6)', font: { size: 11 } }, border: { display: false } },
                y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,.08)' }, border: { display: false }, ticks: { color: 'rgba(255,255,255,.55)', font: { size: 11 }, callback: v => v >= 1e6 ? '$' + (v / 1e6).toFixed(1) + 'M' : '$' + Math.round(v / 1000) + 'k' } },
            },
        },
    });
})();
</script>
@endsection
