@extends('layouts.app-sidebar')
@section('title', 'Embudo por canal')

@section('content')
@php
    $pct = fn ($a, $b) => \App\Support\EmbudoCanales::pct($a, $b);
    $money = fn ($v) => '$' . number_format((float) $v);
    $maxLeads = max(1, $filas->max('leads') ?? 1);
    $etapas = $sg['etapas'];
    $pasos = collect($etapas)->except('leads');
    $conDinero = in_array($segmento, ['duenos', 'legal'], true);
    $dineroKey = $segmento === 'legal' ? 'honorarios' : 'comision';
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="Embudo por canal" :sub="$sg['icono'] . ' ' . $sg['nombre'] . ': ' . $sg['pregunta']">
    <x-slot:derecha>
        <form method="GET" style="margin:0;display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
            <input type="hidden" name="segmento" value="{{ $segmento }}">
            <select name="periodo" onchange="this.form.desde.value='';this.form.hasta.value='';this.form.submit()" style="background:rgba(255,255,255,.1);color:#fff;border:0;border-radius:99px;padding:.4rem .8rem;font-size:.8rem">
                @foreach($periodos as $k => $v)<option value="{{ $k }}" style="color:#0f172a" @selected($periodo === (string) $k)>{{ $v }}</option>@endforeach
            </select>
            {{-- Rango libre (2026-12-23): medir un periodo exacto, p. ej. los 15 días después de un cambio --}}
            <input type="date" name="desde" value="{{ $rango ? $desde->toDateString() : '' }}" title="Desde" style="background:rgba(255,255,255,.1);color:#fff;border:0;border-radius:99px;padding:.3rem .6rem;font-size:.78rem">
            <input type="date" name="hasta" value="{{ $rango ? $hasta->toDateString() : '' }}" title="Hasta" style="background:rgba(255,255,255,.1);color:#fff;border:0;border-radius:99px;padding:.3rem .6rem;font-size:.78rem">
            <button type="submit" style="background:rgba(255,255,255,.18);color:#fff;border:0;border-radius:99px;padding:.35rem .8rem;font-size:.78rem;cursor:pointer">Ver</button>
        </form>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        @foreach($etapas as $k => $lbl)
            <div class="ui-franja-cifra"><div class="ui-lbl">{{ $lbl }}</div><div class="ui-num sm">{{ number_format($total[$k]) }}</div>@if($k !== 'leads')<div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ number_format($total[$k]) }} de {{ number_format($total['leads']) }}</div>@endif</div>
        @endforeach
        @if($conDinero)
        <div class="ui-franja-cifra"><div class="ui-lbl">{{ $segmento === 'legal' ? 'Honorarios aceptados' : 'Comisión' }}</div><div class="ui-num sm" style="color:#6ee7b7">{{ $money($total[$dineroKey]) }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $total['leads'] ? $money($total[$dineroKey] / $total['leads']) : '—' }} por lead</div></div>
        @endif
    </div>
</x-ui.franja>

{{-- Un embudo por tipo de lead (2026-12-23) --}}
<div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem">
    @foreach($segmentos as $k => $x)
        <a href="{{ request()->fullUrlWithQuery(['segmento' => $k]) }}" class="ui-pildora" style="padding:.4rem .9rem;font-size:.82rem;text-decoration:none;{{ $k === $segmento ? 'background:#2563eb;color:#fff' : '' }}">{{ $x['icono'] }} {{ $x['nombre'] }} · {{ $x['total']['leads'] }}</a>
    @endforeach
</div>

@if($total['leads'])
<div class="ui-tarjeta" style="margin-bottom:1rem">
    <div class="ui-lbl" style="margin-bottom:.5rem">El embudo completo</div>
    @if($rango)<div style="font-size:.8rem;color:var(--text-muted);margin-bottom:.4rem">Leads que llegaron del {{ $desde->isoFormat('D MMM YYYY') }} al {{ $hasta->isoFormat('D MMM YYYY') }}.</div>@endif
    <x-ui.embudo :pasos="collect($etapas)->map(fn ($lbl, $k) => [$lbl, (int) $total[$k]])->values()->all()" />
    <div class="ui-sub" style="margin-top:.6rem">Primera respuesta: <strong>{{ $sg['mediana_horas'] !== null ? $sg['mediana_horas'] . ' h hábiles' : '—' }}</strong> (mediana) · contactados: <strong>{{ $sg['contactados_pct'] !== null ? $sg['contactados_pct'] . ' %' : '—' }}</strong> de {{ $sg['leads_crudos'] }} leads</div>
</div>
@endif

{{-- Revisión de Marketing 2026-12-15: lo que el embudo no ve todavía --}}
@php $sinComision = $segmento === 'duenos' && $total['cierre'] && ! $total['comision']; @endphp
@if($whatsapp['sin'] || $sinComision)
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.75rem;margin-bottom:1rem">
    @if($whatsapp['sin'])
    <div class="card" style="padding:.8rem 1rem;border-left:4px solid #f59e0b">
        <div style="font-weight:700;font-size:.9rem">💬 {{ number_format($whatsapp['sin']) }} clics a WhatsApp sin registrar</div>
        <div style="font-size:.8rem;color:var(--text-muted);margin-top:.2rem">De {{ number_format($whatsapp['clics']) }} clics en artículos y fichas de inmuebles. Si te escribieron, su mensaje trae «ref: …»: pégalo en @if(Route::has('movil.whatsapp'))<a href="{{ route('movil.whatsapp') }}" style="color:var(--primary);font-weight:600">📥 Me escribieron por WhatsApp</a>@else la app → 📥 @endif y entra a este embudo.@if($whatsapp['con_repetidos']) <span style="font-size:.76rem">({{ number_format($whatsapp['con_repetidos']) }} son de antes del filtro de clics repetidos.)</span>@endif</div>
    </div>
    @endif
    @if($sinComision)
    <div class="card" style="padding:.8rem 1rem;border-left:4px solid #ef4444">
        <div style="font-weight:700;font-size:.9rem">💰 {{ $total['cierre'] }} {{ $total['cierre'] === 1 ? 'cierre' : 'cierres' }} sin comisión capturada</div>
        <div style="font-size:.8rem;color:var(--text-muted);margin-top:.2rem">Captura la comisión en la operación cerrada para ver qué canal te deja dinero. <a href="{{ route('operations.index', ['type' => 'venta', 'estado' => 'cerradas']) }}" style="color:var(--primary);font-weight:600">Ir a Vendidas →</a></div>
    </div>
    @endif
</div>
@endif

<div class="card" style="overflow-x:auto">
    @if($filas->isEmpty())
        <div class="empty" style="padding:2rem;text-align:center;color:var(--text-muted)">No hay leads en este periodo.</div>
    @else
    <table style="width:100%;font-size:.84rem;border-collapse:collapse">
        <thead>
            <tr style="text-align:left;color:var(--text-muted);font-size:.75rem">
                <th style="padding:.6rem .8rem">Canal</th>
                @foreach($etapas as $lbl)<th>{{ $lbl }}</th>@endforeach
                @if($conDinero)<th style="text-align:right">{{ $segmento === 'legal' ? 'Honorarios' : 'Comisión' }}</th><th style="text-align:right;padding-right:.8rem">Por lead</th>@endif
            </tr>
        </thead>
        <tbody>
        @foreach($filas as $f)
            <tr style="border-top:1px solid var(--border)">
                <td style="padding:.6rem .8rem;min-width:200px">
                    <strong>{{ $f['nombre'] }}</strong>
                    <div style="height:6px;border-radius:3px;background:#e0e7ff;margin-top:.3rem;width:{{ max(4, round($f['leads'] * 100 / $maxLeads)) }}%"></div>
                </td>
                <td><strong>{{ number_format($f['leads']) }}</strong></td>
                @foreach($pasos->keys() as $k)
                    <td>{{ number_format($f[$k]) }}</td>
                @endforeach
                @if($conDinero)
                <td style="text-align:right;font-weight:700;color:{{ $f[$dineroKey] > 0 ? '#047857' : 'var(--text-muted)' }}">{{ $f[$dineroKey] > 0 ? $money($f[$dineroKey]) : '—' }}</td>
                <td style="text-align:right;padding-right:.8rem;color:var(--text-muted)">{{ $f[$dineroKey] > 0 ? $money($f[$dineroKey] / $f['leads']) : '—' }}</td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>

<div style="margin-top:1rem;font-size:.82rem;color:var(--text-muted)">
    Más detalle:
    @if(Route::has('admin.blog-leads.index'))<a href="{{ route('admin.blog-leads.index') }}" style="color:var(--primary);font-weight:600">qué artículo del blog convierte →</a> · @endif
    @if(Route::has('admin.attribution'))<a href="{{ route('admin.attribution') }}" style="color:var(--primary);font-weight:600">por página de entrada y fuente →</a> · @endif
    @if(Route::has('admin.marketing.cartera'))<a href="{{ route('admin.marketing.cartera') }}" style="color:var(--primary);font-weight:600">cartera y nutrición →</a>@endif
</div>

<details class="card" style="margin-top:1rem;padding:.8rem 1rem;font-size:.8rem;color:var(--text-muted)">
    <summary style="cursor:pointer;color:var(--text)"><strong>Cómo se cuenta</strong></summary>
    <ul style="margin:.5rem 0 0 1.1rem;padding:0;line-height:1.6">
        <li><strong>Cohorte:</strong> los leads que llegaron en el periodo; lo que pasó después (visita, trato, cierre) se cuenta hasta hoy.</li>
        <li><strong>Tres embudos:</strong> cada lead entra al suyo según el caso del manual de procedimientos — <em>dueños</em> (predios, calculadora, vendedores, dueños que rentan), <em>compradores e inquilinos</em> (portales, quien preguntó por un inmueble) y <em>legal</em> (herencias o un lead con Panorama). Sin tipo: el formulario general y brokers; si ya es cliente, cuenta lo que se marcó en su ficha (comprar, vender, rentar).</li>
        <li><strong>Una persona cuenta una vez por embudo:</strong> si escribió varias veces, va al canal de su primer lead de ese tipo. Quien heredó y luego vende cuenta en Legal y en Dueños.</li>
        <li><strong>Contestaron:</strong> respondió o ya es cliente. Quien llegó a un paso posterior cuenta en los anteriores. Las visitas canceladas no cuentan.</li>
        <li><strong>Dueños — Opinión de valor o precio:</strong> una Opinión de Valor de un inmueble suyo marcada como entregada (📤 Entregar); al dueño que renta cuenta el precio acordado (su exclusiva). <strong>Exclusiva firmada:</strong> firmó el Acuerdo, su captación está en Exclusiva o su inmueble ya tiene operación de venta o renta.</li>
        <li><strong>Compradores:</strong> visita agendada; visita hecha (terminada sin «No llegó», o con opinión); oferta, apartado o trato de renta como inquilino.</li>
        <li><strong>Legal:</strong> llamada o Panorama empezado; Panorama enviado; «¿Qué dijo?» = Aceptó (con sus honorarios); terminó en exclusiva.</li>
        <li><strong>Primera respuesta:</strong> horas hábiles (lunes a sábado en horario de oficina) del lead a su primer contacto.</li>
        <li><strong>Comisión:</strong> de las operaciones cerradas del <em>dueño</em> del inmueble (va al canal por el que llegó el dueño). El lado comprador cuenta el cierre pero no suma comisión, para no contarla dos veces.</li>
        <li>Para que el embudo sea real: convierte los leads a cliente y registra visitas, opiniones de valor y tratos desde su ficha.</li>
    </ul>
</details>
@endsection
