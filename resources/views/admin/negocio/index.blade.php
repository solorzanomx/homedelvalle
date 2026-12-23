@extends('layouts.app-sidebar')
@section('title', 'Negocio')

{{-- Tablero del negocio (docs/funcionalidades/tablero-negocio.md), armado con el sistema de diseño <x-ui.*>
     (docs/funcionalidades/sistema-diseno.md). Colores con significado fijo: verde entró · ámbar pendiente · índigo en camino · rojo alerta. --}}
@section('content')
@php
    $m = fn ($v) => '$' . number_format((float) $v, 0);
    $pctAnio = round(now()->dayOfYear / (now()->isLeapYear() ? 366 : 365) * 100);
    $paletaEtapas = ['#0d1d35', '#1e3a8a', '#1d4ed8', '#2563eb', '#60a5fa', '#93c5fd', '#dbeafe'];
@endphp

{{-- ══ Franja: meta, curva del año y cifras ══ --}}
<x-ui.franja class="ui-franja-sutil" titulo="Negocio" :sub="ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM, YYYY')) . ' · toca cualquier número para ver de qué está hecho'">
    @if($dinero['meta'])
        <x-slot:derecha>
            <span class="ui-pildora" style="background:{{ $dinero['ritmo'] >= 0 ? 'rgba(16,185,129,.18)' : 'rgba(248,113,113,.18)' }};color:{{ $dinero['ritmo'] >= 0 ? '#6ee7b7' : '#fca5a5' }};font-size:.82rem;padding:.35rem .8rem">
                {{ $dinero['ritmo'] >= 0 ? '▲ Adelante del ritmo por ' : '▼ Atrás del ritmo por ' }}{{ $m(abs($dinero['ritmo'])) }}
            </span>
        </x-slot:derecha>
    @endif

    <div style="display:flex;gap:1.4rem;align-items:center;flex-wrap:wrap">
        <div style="text-align:center;flex:0 0 220px;margin:0 auto">
            @if($dinero['meta'])
                <x-ui.anillo :pct="$dinero['avance']" :marca="$pctAnio" :texto="'de la meta ' . $dinero['anio']" />
                <div style="font-size:.78rem;opacity:.85;margin-top:.4rem">{{ $m($dinero['cobrado']) }} de {{ $m($dinero['meta']) }}</div>
                <div style="font-size:.68rem;opacity:.6">la marca blanca = dónde deberías ir hoy</div>
            @else
                <x-ui.anillo :pct="0" texto="sin meta todavía" />
            @endif
            <details style="margin-top:.3rem" @if(! $dinero['meta']) open @endif>
                <summary class="ui-liga" style="color:#93c5fd">{{ $dinero['meta'] ? 'Cambiar meta' : '🎯 Fijar meta del año' }}</summary>
                <form method="POST" action="{{ route('admin.negocio.meta') }}" style="display:flex;gap:.35rem;justify-content:center;margin-top:.4rem">
                    @csrf
                    <input name="meta" inputmode="decimal" value="{{ $dinero['meta'] ? number_format($dinero['meta'], 0, '.', ',') : '' }}" placeholder="1,800,000" style="border:0;border-radius:8px;padding:.35rem .5rem;width:120px;color:#0f172a">
                    <button type="submit" style="border:0;border-radius:8px;padding:.35rem .6rem;background:#34d399;color:#064e3b;font-weight:700;cursor:pointer">OK</button>
                </form>
            </details>
        </div>

        <div style="flex:1 1 380px;min-width:0">
            <x-ui.grafica id="curvaAnio" :alto="190" />
            <div style="display:flex;gap:1.6rem;flex-wrap:wrap;margin-top:.7rem;align-items:flex-end">
                <x-ui.cifra etiqueta="Por cobrar" :valor="$dinero['por_cobrar']" prefijo="$" color="#fcd34d" />
                <x-ui.cifra etiqueta="En camino" :valor="$dinero['camino_total']" prefijo="$" color="#93c5fd" />
                @if($dinero['meta'])<x-ui.cifra etiqueta="Te faltan" :valor="$dinero['falta']" prefijo="$" />@endif
                <div class="ui-leyenda" style="margin-left:auto;opacity:.75">
                    <span style="color:rgba(255,255,255,.8)"><i style="background:#34d399;height:3px;width:14px"></i>cobrado</span>
                    <span style="color:rgba(255,255,255,.8)"><i style="border-top:2px dashed #94a3b8;height:0;width:14px;background:none"></i>ritmo de la meta</span>
                    <span style="color:rgba(255,255,255,.8)"><i style="background:rgba(147,197,253,.6);width:14px"></i>con lo que viene</span>
                </div>
            </div>
        </div>
    </div>
</x-ui.franja>

@if($dinero['ventas_sin_comision'])
<x-ui.aviso color="rojo">
    ⚠ {{ $dinero['ventas_sin_comision'] }} {{ $dinero['ventas_sin_comision'] === 1 ? 'venta cerrada no tiene' : 'ventas cerradas no tienen' }} comisión capturada: no cuentan aquí.
    <a href="{{ route('operations.index', ['type' => 'venta', 'estado' => 'cerradas']) }}">Capturar en Vendidas →</a>
</x-ui.aviso>
@endif

{{-- ══ Esta quincena (2026-12-23): lo que se mide en la revisión de 15 días, por fecha del hecho ══ --}}
@php
    $qa = $quincena['actual']; $qb = $quincena['anterior']; $qc = $quincena['constructoras'];
    $antes = fn ($k) => 'quincena anterior: ' . number_format($qb[$k]);
@endphp
<x-ui.seccion titulo="🗓 Esta quincena" :ayuda="'del ' . $quincena['desde']->isoFormat('D MMM') . ' a hoy, contra los 15 días anteriores'" />
<x-ui.rejilla min="180px">
    <x-ui.kpi etiqueta="Leads de dueños" :valor="$qa['leads_duenos']" :sub="$antes('leads_duenos')" />
    <x-ui.kpi etiqueta="Opiniones de valor entregadas" :valor="$qa['opiniones']" :color="$qa['opiniones'] ? 'verde' : null" :sub="$antes('opiniones')" />
    <x-ui.kpi etiqueta="Exclusivas firmadas" :valor="$qa['exclusivas']" :color="$qa['exclusivas'] ? 'verde' : null" :sub="$antes('exclusivas')" />
    <x-ui.kpi etiqueta="Panoramas legales enviados" :valor="$qa['panoramas']" :sub="$antes('panoramas')" />
    <x-ui.kpi etiqueta="Constructoras con criterios por escrito" :valor="$qc['con_criterios'] . ' de ' . $qc['activas']" :color="$qc['con_criterios'] ? 'verde' : 'ambar'"
              sub="activas en Desarrolladores" :href="route('developer-contacts.index')" liga="Capturar criterios →" />
</x-ui.rejilla>
<div class="ui-sub" style="margin:.3rem 0 0">
    Comparar el embudo de dueños por cohorte:
    <a class="ui-liga" style="display:inline" href="{{ route('admin.embudo', ['segmento' => 'duenos', 'desde' => $quincena['antes_desde']->toDateString(), 'hasta' => $quincena['desde']->copy()->subDay()->toDateString()]) }}">15 días anteriores</a> ·
    <a class="ui-liga" style="display:inline" href="{{ route('admin.embudo', ['segmento' => 'duenos', 'desde' => $quincena['desde']->toDateString()]) }}">esta quincena</a>.
    Las entrevistas a dueños, los casos documentados y los testimonios no se registran en el CRM.
</div>

{{-- ══ Dinero ══ --}}
<x-ui.seccion titulo="💰 Dinero" ayuda="¿cuánto gano y cuánto viene?" />
@php
    $etapas = $dinero['camino']->groupBy('etapa')->map(fn ($g) => $g->sum('ponderada'))->sortDesc();
    $partesCamino = $etapas->values()->map(fn ($v, $i) => ['nombre' => $etapas->keys()[$i], 'valor' => $v, 'color' => $paletaEtapas[$i % count($paletaEtapas)]])->all();
@endphp
<x-ui.rejilla>
    <x-ui.kpi :etiqueta="'Cobrado en ' . $dinero['anio']" :valor="$dinero['cobrado']" prefijo="$" color="verde"
              :sub="$dinero['cobradas']->count() . ' ' . ($dinero['cobradas']->count() === 1 ? 'comisión' : 'comisiones') . ' de Home del Valle · por mes'">
        <x-ui.meses :valores="$dinero['por_mes']" formato="$" />
    </x-ui.kpi>
    <x-ui.kpi etiqueta="Por cobrar" :valor="$dinero['por_cobrar']" prefijo="$" color="ambar" :sub="'ganado, todavía no pagado · ' . $dinero['n_por_cobrar']"
              :href="route('admin.finance.commissions', ['ver' => 'por_cobrar'])" liga="Ver y marcar cobradas →" />
    <x-ui.kpi etiqueta="En camino · ponderado" :valor="$dinero['camino_total']" prefijo="$" color="indigo"
              :sub="$dinero['camino']->count() . ' tratos · ' . $m($dinero['camino_bruto']) . ' si todos cierran'">
        @if($partesCamino)<div style="margin-top:.6rem"><x-ui.barra :partes="$partesCamino" formato="$" /></div>@endif
    </x-ui.kpi>
    <x-ui.kpi etiqueta="Honorarios legales aceptados" :valor="$dinero['honorarios']['monto']" prefijo="$" :color="$dinero['honorarios']['casos'] ? 'ambar' : null"
              :sub="$dinero['honorarios']['casos'] . ' ' . ($dinero['honorarios']['casos'] === 1 ? 'caso aceptó' : 'casos aceptaron') . ' en el Panorama · aún no es cobrado'" />
    <x-ui.kpi :etiqueta="'Gastos de ' . now()->locale('es')->isoFormat('MMMM')" :valor="$dinero['gastos_mes']" prefijo="$"
              sub="fijos (entran solos) e IA; los demás se capturan en Finanzas" :href="route('admin.finance.transactions', ['type' => 'expense'])" liga="Ver gastos →" />
</x-ui.rejilla>
{{-- Listas de detalle (debajo para no apretar las tarjetas) --}}
<div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-top:.3rem">
    @if($dinero['cobradas']->isNotEmpty())
    <x-ui.desplegable titulo="Ver comisiones cobradas" style="flex:1 1 320px">
        @foreach($dinero['cobradas'] as $c)<div class="ui-fila"><span>{{ $c['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($c['nombre'], 44) }}</span><span style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $m($c['monto']) }}</span></div>@endforeach
    </x-ui.desplegable>
    @endif
    @if($dinero['camino']->isNotEmpty())
    <x-ui.desplegable titulo="Ver tratos en camino" style="flex:1 1 420px">
        @foreach($dinero['camino'] as $t)<div class="ui-fila"><a href="{{ $t['url'] }}">{{ $t['tipo'] === 'renta' ? '🔑' : '🏠' }} {{ \Illuminate\Support\Str::limit($t['nombre'], 36) }} <span style="color:var(--ui-tenue)">· {{ $t['etapa'] }} {{ round($t['prob'] * 100) }} %</span></a><span style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $m($t['ponderada']) }}</span></div>@endforeach
    </x-ui.desplegable>
    @endif
</div>

{{-- ══ Tres embudos (2026-12-23): dueños, compradores e inquilinos, legal. Antes uno solo revuelto. ══ --}}
@php
    $pal = ['#2563eb', '#0891b2', '#f59e0b', '#10b981', '#ec4899'];
    $colores = ['duenos' => ['#1d4ed8', '#2563eb'], 'compradores' => ['#0e7490', '#0891b2'], 'legal' => ['#6d28d9', '#7c3aed']];
    $horas = fn ($h) => $h === null ? '—' : ($h < 1 ? round($h * 60) . ' min' : $h . ' h');
@endphp
<x-ui.seccion titulo="📈 Los tres embudos" ayuda="leads que llegaron en los últimos 90 días · cada persona cuenta una vez por embudo" />
<x-ui.rejilla min="300px" gap="1rem">
@foreach(['duenos', 'compradores', 'legal'] as $seg)
    @php $sg = $demanda['segmentos'][$seg] ?? null; @endphp
    @continue(! $sg)
    @php $t = $sg['total']; $resp = $demanda['responsables'][$seg] ?? null; $pc = $demanda['por_contactar_seg'][$seg] ?? 0; @endphp
    <x-ui.tarjeta>
        <div style="font-weight:700;font-size:1rem">{{ $sg['icono'] }} {{ $sg['nombre'] }}</div>
        <div class="ui-sub" style="margin-bottom:.7rem">{{ $sg['pregunta'] }}@if($resp) · lo atiende {{ $resp }}@endif</div>
        @if($t['leads'])
            <x-ui.embudo :pasos="collect($sg['etapas'])->map(fn ($lbl, $k) => [$lbl, (int) $t[$k]])->values()->all()" :desde="$colores[$seg][0]" :hasta="$colores[$seg][1]" />
        @else
            <div class="ui-sub">Sin leads de este tipo en 90 días.</div>
        @endif
        <div style="display:flex;gap:1.2rem;flex-wrap:wrap;margin-top:.8rem">
            <div><div class="ui-lbl">Primera respuesta</div><strong>{{ $horas($sg['mediana_horas']) }}</strong> <span class="ui-sub">hábiles · mediana</span></div>
            <div><div class="ui-lbl">Contactados</div><strong>{{ $sg['contactados_pct'] !== null ? $sg['contactados_pct'] . ' %' : '—' }}</strong></div>
            <div><div class="ui-lbl">Esperan hoy</div><strong style="color:{{ $pc ? 'var(--ui-rojo)' : 'var(--ui-verde)' }}">{{ $pc }}</strong></div>
        </div>
        @if($seg === 'duenos' && $t['comision'] > 0)<div class="ui-sub" style="margin-top:.4rem">Comisión de sus cierres: <strong>{{ $m($t['comision']) }}</strong></div>@endif
        @if($seg === 'legal' && $t['honorarios'] > 0)<div class="ui-sub" style="margin-top:.4rem">Honorarios aceptados: <strong>{{ $m($t['honorarios']) }}</strong></div>@endif
        @php $canales = $sg['filas']->sortByDesc('leads')->take(5)->values(); @endphp
        @if($canales->isNotEmpty())
            <div class="ui-lbl" style="margin-top:.9rem;margin-bottom:.35rem">De dónde vienen</div>
            <x-ui.barra :alto="10" :partes="$canales->map(fn ($c, $i) => ['nombre' => \Illuminate\Support\Str::limit($c['nombre'], 22), 'valor' => $c['leads'], 'color' => $pal[$i % 5], 'mostrar' => $c['leads']])->all()" />
        @endif
        <a href="{{ route('admin.embudo', ['periodo' => '90', 'segmento' => $seg]) }}" class="ui-liga">Ver por canal →</a>
    </x-ui.tarjeta>
@endforeach
</x-ui.rejilla>
@php $otros = $demanda['segmentos']['otros']['total']['leads'] ?? 0; @endphp
@if($otros)
<x-ui.aviso color="ambar" style="margin-top:.6rem">
    ❔ {{ $otros }} {{ $otros === 1 ? 'persona llegó' : 'personas llegaron' }} sin decir qué busca (formulario de contacto general, brokers): no entran a ningún embudo hasta que se sepa.
    Al convertirlas a cliente, marca qué le interesa (comprar, vender, rentar) y se acomodan solas.
    <a href="{{ route('admin.embudo', ['periodo' => '90', 'segmento' => 'otros']) }}">Ver cuáles canales →</a>
</x-ui.aviso>
@endif

{{-- ══ Predios → constructoras: las dos puntas (2026-12-23) ══ --}}
<x-ui.seccion titulo="🏗 Predios → constructoras" ayuda="tu ingreso #1: dueños de predio de un lado, constructoras que compran del otro" />
<x-ui.rejilla min="300px" gap="1rem">
    <x-ui.tarjeta>
        <div style="font-weight:700">✉️ Dueños por carta</div>
        @if($predios)
            <x-ui.embudo :pasos="[['Con carta', $predios['con_carta']], ['Respondieron', $predios['respondieron']], ['Interesados', $predios['interesados']], ['Visita', $predios['visita']], ['Captados', $predios['captados']]]" desde="#0e7490" hasta="#0891b2" style="margin-top:.6rem" />
            <div class="ui-sub" style="margin-top:.7rem;text-align:center">{{ number_format($predios['cartas']) }} cartas enviadas en total</div>
            @if($predios['ultimos']->isNotEmpty())
            <x-ui.desplegable titulo="Últimos que respondieron">
                @foreach($predios['ultimos'] as $pp)<div class="ui-fila"><span>{{ \Illuminate\Support\Str::limit(trim(($pp->calle ?? '') . ' ' . ($pp->numero ?? '') . ($pp->colonia ? ', ' . $pp->colonia : '')) ?: 'Predio #' . $pp->id, 40) }}</span><span style="color:var(--ui-tenue)">{{ \App\Models\PredioProspecto::ESTADOS[$pp->estado] ?? $pp->estado }}</span></div>@endforeach
            </x-ui.desplegable>
            @endif
            <a href="{{ route('prospeccion-predios.index') }}" class="ui-liga">Ir a Prospección →</a>
        @else
            <div class="ui-sub">Sin datos de prospección todavía.</div>
        @endif
    </x-ui.tarjeta>
    <x-ui.tarjeta>
        <div style="font-weight:700">🌐 Dueños de predio por el sitio</div>
        <div class="ui-sub">Analiza tu predio y Vende a desarrolladora · 90 días</div>
        @php $ps = $predios['sitio'] ?? ['leads' => 0, 'contesto' => 0, 'cita' => 0, 'exclusiva' => 0]; @endphp
        @if($ps['leads'])
            <x-ui.embudo :pasos="[['Leads', $ps['leads']], ['Contestaron', $ps['contesto']], ['Visita al predio', $ps['cita']], ['Exclusiva firmada', $ps['exclusiva']]]" desde="#0e7490" hasta="#0891b2" style="margin-top:.6rem" />
        @else
            <div class="ui-sub" style="margin-top:.6rem">Sin leads de predio del sitio en 90 días.</div>
        @endif
        <a href="{{ route('admin.embudo', ['periodo' => '90', 'segmento' => 'duenos']) }}" class="ui-liga">Ver en el embudo de dueños →</a>
    </x-ui.tarjeta>
    <x-ui.tarjeta>
        <div style="font-weight:700">🏢 Constructoras que compran</div>
        @php $cs = $predios['constructoras'] ?? ['activas' => 0, 'con_criterios' => 0, 'fichas_90' => 0]; @endphp
        <div style="display:flex;gap:1.4rem;flex-wrap:wrap;margin-top:.7rem">
            <div><div class="ui-lbl">Activas</div><div class="ui-num sm">{{ $cs['activas'] }}</div></div>
            <div><div class="ui-lbl">Criterios por escrito</div><div class="ui-num sm {{ $cs['con_criterios'] ? 'ui-c-verde' : 'ui-c-ambar' }}">{{ $cs['con_criterios'] }}</div></div>
            <div><div class="ui-lbl">Fichas mandadas · 90 días</div><div class="ui-num sm">{{ $cs['fichas_90'] }}</div></div>
        </div>
        <div class="ui-sub" style="margin-top:.6rem">Sin criterios por escrito no sabes qué predio ofrecerle. Cuentan las fichas técnicas enviadas por correo desde la ficha del inmueble.</div>
        <a href="{{ route('developer-contacts.index') }}" class="ui-liga">Ir a Desarrolladores →</a>
    </x-ui.tarjeta>
</x-ui.rejilla>

{{-- ══ Inventario: mapa de calor ══ --}}
@php $nCol = $inventario['filas']->countBy('color'); @endphp
<x-ui.seccion titulo="🏠 Inventario" :ayuda="$inventario['total'] . ' disponibles · ' . $inventario['venta'] . ' venta · ' . $inventario['renta'] . ' renta · ' . $inventario['exclusivas_mes'] . ' exclusivas firmadas este mes'" />
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.7rem">
    <x-ui.pildora color="rojo">● {{ $nCol['rojo'] ?? 0 }} urgentes · +60 días y arriba del mercado</x-ui.pildora>
    <x-ui.pildora color="ambar">● {{ $nCol['ambar'] ?? 0 }} a vigilar · +45 días, sin visitas en 30 días o caras</x-ui.pildora>
    <x-ui.pildora color="verde">● {{ $nCol['verde'] ?? 0 }} sanas</x-ui.pildora>
</div>
<div class="ui-calor">
    @forelse($inventario['filas'] as $f)
        @php $p = $f['p']; $dias = $f['dias']; $caro = ($f['mercado']['texto'] ?? null) === 'Arriba del mercado'; @endphp
        <x-ui.calor :href="route('properties.show', $p)" :foto="$p->cover_photo_url" :color="$f['color']" :titulo="$p->title"
                    :etiqueta="$f['renta'] ? 'Renta' : 'Venta'" :pct="$dias !== null ? round($dias / 60 * 100) : 0"
                    :izq="$dias !== null ? $dias . ' días' : 'sin fecha'" :der="$caro ? '▲ caro' : ($f['sin_visitas'] ? 'sin visitas' : '✓')" />
    @empty
        <x-ui.tarjeta><div class="ui-sub">No hay inmuebles disponibles.</div></x-ui.tarjeta>
    @endforelse
</div>

@endsection

@section('scripts')
<script>
(function () {
    // Curva del año: cobrado acumulado, ritmo de la meta y pronóstico con lo que viene en camino
    const el = document.getElementById('curvaAnio');
    if (!el || typeof Chart === 'undefined') return;
    const porMes = @json($dinero['por_mes']), meta = @json($dinero['meta']), camino = @json($dinero['camino_total']);
    const mesActual = {{ now()->month }};
    const meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    let acc = 0; const cobrado = porMes.map((v, i) => { acc += v; return i < mesActual ? acc : null; });
    const ritmo = meta ? meses.map((_, i) => Math.round(meta * (i + 1) / 12)) : [];
    const ultimo = cobrado[mesActual - 1] ?? 0, restantes = Math.max(1, 12 - mesActual);
    const prono = meses.map((_, i) => i < mesActual - 1 ? null : (i === mesActual - 1 ? (mesActual === 12 ? ultimo + camino : ultimo) : Math.round(ultimo + camino * (i - mesActual + 1) / restantes)));
    const g = el.getContext('2d').createLinearGradient(0, 0, 0, 190);
    g.addColorStop(0, 'rgba(52,211,153,.45)'); g.addColorStop(1, 'rgba(52,211,153,0)');
    const fmt = v => '$' + Math.round(v).toLocaleString('en-US');
    new Chart(el, {
        type: 'line',
        data: { labels: meses, datasets: [
            { label: 'Cobrado', data: cobrado, borderColor: '#34d399', backgroundColor: g, fill: true, tension: .35, borderWidth: 3, pointRadius: 0, pointHoverRadius: 5 },
            { label: 'Con lo que viene', data: prono, borderColor: 'rgba(147,197,253,.95)', fill: false, borderDash: [4, 4], tension: .35, borderWidth: 2, pointRadius: c => c.dataIndex === 11 ? 4 : 0 },
            ...(meta ? [{ label: 'Ritmo de la meta', data: ritmo, borderColor: '#94a3b8', borderDash: [6, 6], borderWidth: 1.5, pointRadius: 0, fill: false }] : []),
        ]},
        options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { filter: i => i.raw !== null, callbacks: { label: c => c.dataset.label + ': ' + fmt(c.raw) } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 } }, border: { display: false } },
                y: { beginAtZero: true, grid: { color: '#eef1f5' }, border: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 }, callback: v => v >= 1e6 ? '$' + (v / 1e6).toFixed(1) + 'M' : '$' + Math.round(v / 1000) + 'k' } },
            },
        },
    });
})();
</script>
@endsection
