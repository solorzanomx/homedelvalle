@extends('layouts.app-sidebar')
@section('title', 'Tareas')

@section('styles')
{{-- Sin etiqueta style propia (el layout ya envuelve @yield('styles')). Tareas con el sistema de diseño (2026-12-15):
     docs/funcionalidades/tareas.md --}}
.tk-barra { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; margin-bottom: .9rem; }
.tk-barra .esp { flex: 1; }
.tk-add { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; padding: .8rem 1rem; margin-bottom: .9rem; }
.tk-add input[name=title] { flex: 1; min-width: 240px; border: 0; font-size: .95rem; outline: none; background: transparent; padding: .35rem 0; }
.tk-add .tk-fechas button { font-size: .74rem; padding: .32rem .7rem; border: 1px solid var(--ui-linea); background: #fff; border-radius: 99px; cursor: pointer; color: var(--ui-tenue-2); font-weight: 600; }
.tk-add .tk-fechas button.on { background: var(--ui-oscuro); border-color: var(--ui-oscuro); color: #fff; }
.tk-detecta { font-size: .74rem; color: var(--ui-indigo); font-weight: 700; display: none; }
.ui-tarjeta.tk-grupo { margin-bottom: .9rem; padding: 0; overflow: hidden; }
.tk-grupo-cab { padding: .6rem 1.1rem; font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--ui-tenue-2); display: flex; gap: .45rem; align-items: center; border-bottom: 1px solid var(--ui-linea); }
.tk-grupo-cab .n { background: var(--ui-fondo-suave); border-radius: 99px; padding: 1px 8px; font-variant-numeric: tabular-nums; }
.tk-grupo-cab.rojo { color: var(--ui-rojo); background: #fff7f7; } .tk-grupo-cab.rojo .n { background: var(--ui-rojo-suave); }
.tk-grupo-cab.ambar { color: var(--ui-ambar-texto); background: #fffcf2; } .tk-grupo-cab.ambar .n { background: var(--ui-ambar-suave); }
.tk-fila { display: flex; align-items: center; gap: .75rem; padding: .65rem 1.1rem; border-top: 1px solid #f3f5f8; transition: opacity .35s, transform .35s, max-height .35s, padding .35s; max-height: 140px; }
.tk-grupo-cab + .tk-fila { border-top: 0; }
.tk-fila:hover { background: #fafbfd; }
.tk-fila.fuera { display: none; }
.tk-fila.saliendo { opacity: 0; transform: translateX(24px); max-height: 0; padding-top: 0; padding-bottom: 0; }
.tk-check-form { margin: 0; }
.tk-check { width: 22px; height: 22px; border-radius: 50%; border: 2px solid #cbd5e1; background: #fff; cursor: pointer; padding: 0; color: transparent; font-size: 12px; font-weight: 800; display: flex; align-items: center; justify-content: center; transition: all .15s; }
.tk-check:hover { border-color: var(--ui-verde); color: var(--ui-verde); background: var(--ui-verde-suave); }
.tk-check.done, .tk-fila.saliendo .tk-check { background: var(--ui-verde); border-color: var(--ui-verde); color: #fff; }
.tk-body { flex: 1; min-width: 0; }
.tk-title { font-size: .88rem; font-weight: 600; display: flex; gap: .4rem; align-items: center; flex-wrap: wrap; }
.tk-title a { color: var(--ui-texto); text-decoration: none; }
.tk-title a:hover { color: var(--ui-indigo); }
.tk-fila.hecha .tk-title a { text-decoration: line-through; color: var(--ui-tenue); }
.tk-sub { font-size: .75rem; color: var(--ui-tenue-2); display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .1rem; }
.tk-sub a { color: inherit; text-decoration: none; } .tk-sub a:hover { color: var(--ui-indigo); }
.tk-title a.tk-editar { color: var(--ui-tenue); font-weight: 400; font-size: .85rem; padding: 0 .2rem; border-radius: 4px; }
.tk-title a.tk-editar:hover { color: var(--ui-indigo); background: var(--ui-fondo, #f1f5f9); }
.tk-card .t a { color: inherit; text-decoration: none; } .tk-card .t a:hover { color: var(--ui-indigo); }
.tk-card .s a { color: inherit; text-decoration: none; }
.tk-tag { font-size: .62rem; font-weight: 800; padding: 1px 7px; border-radius: 99px; background: var(--ui-indigo-suave); color: var(--ui-indigo-fuerte); text-transform: uppercase; letter-spacing: .03em; }
.tk-tag.rojo { background: var(--ui-rojo-suave); color: var(--ui-rojo); }
.tk-right { display: flex; align-items: center; gap: .35rem; flex-shrink: 0; }
.tk-pos { margin: 0; }
.tk-fecha { font-size: .74rem; white-space: nowrap; color: var(--ui-tenue-2); margin-right: .2rem; }
.tk-fecha.rojo { color: var(--ui-rojo); font-weight: 700; }
@media (max-width: 700px) { .tk-pos { display: none; } }

/* Semana en tablero: arrastra una tarea a otro día */
.tk-semana { display: flex; gap: .6rem; overflow-x: auto; padding-bottom: .6rem; }
.tk-col { flex: 0 0 210px; background: var(--ui-fondo-suave); border-radius: 14px; display: flex; flex-direction: column; max-height: 70vh; }
.tk-col-cab { padding: .6rem .8rem .4rem; display: flex; justify-content: space-between; align-items: baseline; }
.tk-col-cab b { font-size: .8rem; color: var(--ui-texto); }
.tk-col-cab small { font-size: .68rem; color: var(--ui-tenue); }
.tk-col-cab .n { font-size: .7rem; font-weight: 800; background: #fff; border-radius: 99px; padding: 0 7px; color: var(--ui-tenue-2); }
.tk-col.hoy { background: #eff6ff; } .tk-col.hoy .tk-col-cab b { color: var(--ui-indigo-fuerte); }
.tk-col.vencidas { background: #fff5f5; } .tk-col.vencidas .tk-col-cab b { color: var(--ui-rojo); }
.tk-col-cuerpo { padding: .3rem .5rem .6rem; display: flex; flex-direction: column; gap: .4rem; overflow-y: auto; min-height: 60px; flex: 1; border-radius: 0 0 14px 14px; transition: background .15s; }
.tk-col.sobre .tk-col-cuerpo { background: rgba(37, 99, 235, .1); outline: 2px dashed var(--ui-indigo); outline-offset: -4px; }
.tk-card { background: #fff; border-radius: 10px; padding: .55rem .65rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .06); cursor: grab; display: flex; gap: .5rem; align-items: flex-start; transition: opacity .3s, transform .3s; }
.tk-card:active { cursor: grabbing; }
.tk-card.arrastrando { opacity: .4; }
.tk-card.saliendo { opacity: 0; transform: scale(.9); }
.tk-card .tk-check { width: 18px; height: 18px; font-size: 10px; flex-shrink: 0; margin-top: 1px; }
.tk-card .t { font-size: .8rem; font-weight: 600; color: var(--ui-texto); line-height: 1.3; }
.tk-card .s { font-size: .7rem; color: var(--ui-tenue-2); margin-top: .15rem; }
.tk-card.alta { border-left: 3px solid var(--ui-rojo); }

.tk-toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 120px); background: var(--ui-oscuro); color: #fff; padding: .7rem 1rem; border-radius: 12px; font-size: .85rem; display: flex; gap: .9rem; align-items: center; box-shadow: 0 12px 30px -10px rgba(0, 0, 0, .4); transition: transform .3s; z-index: 50; }
.tk-toast.ver { transform: translate(-50%, 0); }
.tk-toast button { background: none; border: 0; color: #93c5fd; font-weight: 800; cursor: pointer; font-size: .85rem; }
.tk-semanita { display: flex; gap: 5px; align-items: flex-end; height: 46px; }
.tk-semanita div { display: flex; flex-direction: column; align-items: center; gap: 3px; font-size: .6rem; color: #94a3b8; }
.tk-semanita span { width: 12px; border-radius: 4px 4px 2px 2px; background: #dbe1ea; display: block; }
.tk-semanita .hoy span { background: #10b981; } .tk-semanita .hoy { color: #0f172a; font-weight: 800; }
@endsection

@section('content')
@php
    $prioLabel = ['urgent' => 'Urgente', 'high' => 'Alta', 'medium' => 'Media', 'low' => 'Baja'];
    $titulos = ['vencidas' => ['Vencidas', 'rojo'], 'hoy' => ['Hoy', 'ambar'], 'manana' => ['Mañana', ''], 'semana' => ['Esta semana', ''], 'despues' => ['Más adelante', ''], 'sin_fecha' => ['Sin fecha', '']];
    $tipoOp = ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'];
    $totalPend = collect($grupos)->sum(fn ($g) => $g->count());
    $deQuien = $quien === 'equipo' ? 'del equipo' : ($quien === 'mias' ? 'tuyas' : 'de ' . ($equipo->firstWhere('id', (int) $quien)?->name ?? '—'));
    $nV = $grupos['vencidas']->count(); $nH = $grupos['hoy']->count(); $nS = $grupos['manana']->count() + $grupos['semana']->count();
    // «Tu día»: de lo que tocaba hoy (vencidas + hoy + lo que ya hiciste hoy), cuánto llevas
    $diaTotal = $hechasHoy + $nV + $nH;
    $diaPct = $diaTotal ? round($hechasHoy / $diaTotal * 100) : 100;
    $maxSem = max(1, $semana->max('n'));
    $circ = 2 * M_PI * 40;   // anillo «tu día»
    $filtros = [
        'todas' => ['Todas', $totalPend],
        'wa' => ['💬 WhatsApp listo', $pendientes->filter(fn ($t) => $t->wa_url)->count()],
        'alta' => ['🔥 Urgentes', $pendientes->whereIn('priority', ['urgent', 'high'])->count()],
        'cliente' => ['👤 Con cliente', $pendientes->whereNotNull('client_id')->count()],
        'auto' => ['⚙ Automáticas', $pendientes->whereNotNull('source')->count()],
    ];
    // Semana en tablero: vencidas, hoy … +6 días, más adelante, sin fecha
    $hoy = today();
    $columnas = [['clave' => 'vencidas', 'titulo' => 'Vencidas', 'sub' => 'reprográmalas', 'fecha' => null, 'drop' => false, 'items' => $grupos['vencidas']]];
    for ($d = 0; $d <= 6; $d++) {
        $f = $hoy->copy()->addDays($d);
        $columnas[] = ['clave' => $d === 0 ? 'hoy' : 'dia', 'titulo' => $d === 0 ? 'Hoy' : ($d === 1 ? 'Mañana' : ucfirst($f->translatedFormat('l'))), 'sub' => $f->translatedFormat('d M'),
            'fecha' => $f->toDateString(), 'drop' => true, 'items' => $pendientes->filter(fn ($t) => $t->due_date && $t->due_date->isSameDay($f))];
    }
    $columnas[] = ['clave' => 'despues', 'titulo' => 'Más adelante', 'sub' => 'después de 7 días', 'fecha' => null, 'drop' => false, 'items' => $pendientes->filter(fn ($t) => $t->due_date && $t->due_date->gt($hoy->copy()->addDays(6)))];
    $columnas[] = ['clave' => 'sin_fecha', 'titulo' => 'Sin fecha', 'sub' => 'suelta aquí para quitarla', 'fecha' => '', 'drop' => true, 'items' => $grupos['sin_fecha']];
@endphp

<x-ui.franja titulo="Tareas" :sub="$totalPend . ' pendientes ' . $deQuien . ' · ¿qué hago hoy?'">
    <x-slot:derecha>
        <div style="display:flex;gap:1.2rem;align-items:center">
            <div title="Hechas por día esta semana">
                <div class="tk-semanita">
                    @foreach($semana as $d)
                        <div class="{{ $d['hoy'] ? 'hoy' : '' }}"><span style="height:{{ max(3, round($d['n'] / $maxSem * 30)) }}px"></span>{{ $d['dia'] }}</div>
                    @endforeach
                </div>
            </div>
            <div style="position:relative;width:92px;height:92px" title="De lo que tocaba hoy, cuánto llevas">
                <svg viewBox="0 0 100 100" width="92" height="92" style="transform:rotate(-90deg)">
                    <circle cx="50" cy="50" r="40" fill="none" stroke="#e8ecf2" stroke-width="10"/>
                    <circle id="tkAnillo" cx="50" cy="50" r="40" fill="none" stroke="#10b981" stroke-width="10" stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $circ * (1 - $diaPct / 100) }}" style="transition:stroke-dashoffset .6s"/>
                </svg>
                <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff">
                    <b id="tkDiaNum" style="font-size:1.25rem;line-height:1">{{ $hechasHoy }}/{{ $diaTotal }}</b>
                    <span style="font-size:.6rem;opacity:.7">tu día</span>
                </div>
            </div>
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.6rem">
        <a href="#" class="ui-franja-cifra" data-ir="vencidas"><div class="ui-lbl">Vencidas</div><div class="ui-num sm" style="color:{{ $nV ? '#fca5a5' : '#6ee7b7' }}" data-cuenta="vencidas">{{ $nV }}</div></a>
        <a href="#" class="ui-franja-cifra" data-ir="hoy"><div class="ui-lbl">Para hoy</div><div class="ui-num sm" style="color:{{ $nH ? '#fcd34d' : '#fff' }}" data-cuenta="hoy">{{ $nH }}</div></a>
        <a href="#" class="ui-franja-cifra" data-ir="semana"><div class="ui-lbl">Esta semana</div><div class="ui-num sm" data-cuenta="semana">{{ $nS }}</div></a>
        <div class="ui-franja-cifra" style="padding:.55rem .8rem"><div class="ui-lbl">Hechas esta semana</div><div class="ui-num sm" style="color:#6ee7b7" data-cuenta="hechas">{{ $semana->sum('n') }}</div></div>
    </div>
</x-ui.franja>

@if(($seguimientosTotal ?? 0) > 0)
    <x-ui.aviso color="ambar">🔁 Además {{ $quien === 'equipo' ? 'el equipo tiene' : 'tienes' }} <strong>{{ $seguimientosTotal }} {{ $seguimientosTotal === 1 ? 'seguimiento de lead' : 'seguimientos de leads' }}</strong> para hoy o vencidos. No son tareas: viven en cada lead y se atienden desde la bandeja. <a href="{{ $ligaSeguimientos }}">Verlos →</a></x-ui.aviso>
@endif

<div class="tk-barra">
    <div class="ui-chips" style="margin:0">
        <button type="button" class="ui-chip activo" data-vista="lista">☰ Lista</button>
        <button type="button" class="ui-chip" data-vista="semana">▦ Semana</button>
        <a href="{{ route('tasks.calendario', array_filter(['quien' => $quien !== 'mias' ? $quien : null])) }}" class="ui-chip" style="font-weight:700">📅 Calendario</a>
    </div>
    <div class="esp"></div>
    <form method="GET" action="{{ route('tasks.index') }}" style="margin:0">
        <select name="quien" class="form-select" onchange="this.form.submit()" style="width:auto;border-radius:99px;font-size:.82rem">
            <option value="mias" {{ $quien === 'mias' ? 'selected' : '' }}>Mis tareas</option>
            <option value="equipo" {{ $quien === 'equipo' ? 'selected' : '' }}>Todo el equipo</option>
            @foreach($equipo as $u)
                @if($u->id !== auth()->id())<option value="{{ $u->id }}" {{ $quien === (string) $u->id ? 'selected' : '' }}>De {{ $u->name }}</option>@endif
            @endforeach
        </select>
    </form>
    <a href="{{ route('tasks.create') }}" class="ui-chip">+ Tarea con detalle</a>
</div>

{{-- Alta rápida: entiende «mañana», «el viernes», «en 3 días», «la próxima semana» --}}
<form action="{{ route('tasks.store') }}" method="POST" class="ui-tarjeta tk-add" id="tkAdd">
    @csrf
    <input type="hidden" name="volver" value="tareas">
    <input type="hidden" name="quien" value="{{ $quien }}">
    <span style="font-size:1.1rem">＋</span>
    <input type="text" name="title" id="tkTitulo" placeholder="Agregar tarea… (ej. Llamar a Juan el viernes)" required autocomplete="off">
    <span class="tk-detecta" id="tkDetecta"></span>
    <div class="tk-fechas" id="tkQuick" style="display:flex;gap:.3rem">
        <button type="button" data-d="0" class="on">Hoy</button>
        <button type="button" data-d="1">Mañana</button>
        <button type="button" data-d="7">+1 sem</button>
    </div>
    <input type="date" name="due_date" id="tkFecha" class="form-input" style="width:auto;font-size:.8rem" value="{{ today()->toDateString() }}">
    <input type="time" name="hora" step="900" class="form-input" style="width:auto;font-size:.8rem" title="Hora (opcional)">
    <select name="user_id" class="form-select" style="width:auto;font-size:.8rem" title="Responsable">
        @foreach($equipo as $u)<option value="{{ $u->id }}" {{ $u->id === auth()->id() ? 'selected' : '' }}>{{ $u->id === auth()->id() ? 'Para mí' : 'Para ' . $u->name }}</option>@endforeach
    </select>
    <button type="submit" class="ui-pildora" style="background:var(--ui-acento);color:#fff;border:0;padding:.45rem 1rem;cursor:pointer;font-weight:700">Agregar</button>
</form>

<div class="ui-chips" id="tkFiltros">
    @foreach($filtros as $k => [$lbl, $n])
        <button type="button" class="ui-chip {{ $k === 'todas' ? 'activo' : '' }}" data-f="{{ $k }}">{{ $lbl }} <span class="n">{{ $n }}</span></button>
    @endforeach
</div>

{{-- ══ LISTA ══ --}}
<div id="vistaLista">
    @if($totalPend === 0)
        <div class="ui-tarjeta" style="text-align:center;padding:2.5rem;color:var(--ui-tenue-2)">No tienes tareas pendientes {{ $deQuien === 'tuyas' ? '' : $deQuien }}. 👌</div>
    @endif
    @foreach($titulos as $g => [$tit, $tono])
        @if($grupos[$g]->isNotEmpty())
        <div class="ui-tarjeta tk-grupo" id="g-{{ $g }}" data-grupo="{{ $g }}">
            <div class="tk-grupo-cab {{ $tono }}">{{ $tit }} <span class="n" data-cuenta-grupo="{{ $g }}">{{ $grupos[$g]->count() }}</span></div>
            @foreach($grupos[$g] as $t)
                @include('tasks._fila', ['t' => $t, 'g' => $g])
            @endforeach
        </div>
        @endif
    @endforeach

    @if($hechas->isNotEmpty())
    <details class="ui-tarjeta tk-grupo">
        <summary class="tk-grupo-cab" style="cursor:pointer;border-bottom:0">✓ Hechas esta semana <span class="n">{{ $hechas->count() }}</span></summary>
        @foreach($hechas as $t)
            @include('tasks._fila', ['t' => $t, 'g' => 'hecha'])
        @endforeach
    </details>
    @endif
</div>

{{-- ══ SEMANA EN TABLERO: arrastra para cambiar de día ══ --}}
<div id="vistaSemana" style="display:none">
    <p style="font-size:.8rem;color:var(--ui-tenue-2);margin:0 0 .6rem">Arrastra una tarea a otro día para reprogramarla. Toca el círculo para marcarla hecha.</p>
    <div class="tk-semana">
        @foreach($columnas as $c)
        <div class="tk-col {{ $c['clave'] }}" @if($c['drop']) data-fecha="{{ $c['fecha'] }}" @endif>
            <div class="tk-col-cab"><div><b>{{ $c['titulo'] }}</b><br><small>{{ $c['sub'] }}</small></div><span class="n">{{ $c['items']->count() }}</span></div>
            <div class="tk-col-cuerpo">
                @foreach($c['items'] as $t)
                <div class="tk-card {{ in_array($t->priority, ['urgent', 'high'], true) ? 'alta' : '' }}" draggable="true" data-tarea="{{ $t->id }}" data-mover="{{ route('tasks.mover', $t) }}"
                     data-wa="{{ $t->wa_url ? 1 : 0 }}" data-alta="{{ in_array($t->priority, ['urgent', 'high'], true) ? 1 : 0 }}" data-cliente="{{ $t->client_id ? 1 : 0 }}" data-auto="{{ $t->source ? 1 : 0 }}">
                    <form method="POST" action="{{ route('tasks.toggleComplete', $t) }}" class="tk-check-form">@csrf @method('PATCH')<button type="submit" class="tk-check" title="Marcar como hecha">✓</button></form>
                    <div style="min-width:0">
                        @php $dst = $t->destino(); @endphp
                        <div class="t"><a href="{{ $dst['url'] ?? route('tasks.edit', $t) }}" draggable="false" title="{{ $dst['ir'] ?? 'Abrir la tarea' }}">{{ $t->title }}</a>@if($dst) <a href="{{ route('tasks.edit', $t) }}" draggable="false" title="Editar la tarea" style="color:var(--ui-tenue);font-weight:400">✎</a>@endif</div>
                        @if($t->client)<div class="s"><a href="{{ route('clients.show', $t->client) }}" draggable="false">👤 {{ $t->client->name }}</a></div>
                        @elseif($t->formSubmission)<div class="s"><a href="{{ route('admin.form-submissions.show', $t->formSubmission) }}" draggable="false">🎯 {{ $t->formSubmission->full_name ?: 'Lead' }}</a></div>@endif
                        @if($t->wa_url)<a href="{{ $t->wa_url }}" target="_blank" rel="noopener" class="s" style="color:var(--ui-verde);font-weight:700;text-decoration:none">💬 WhatsApp</a>@endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</div>

<div class="tk-toast" id="tkToast"><span id="tkToastTxt"></span><button type="button" id="tkDeshacer">Deshacer</button></div>
@endsection

@section('scripts')
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var hechasHoy = {{ $hechasHoy }}, diaTotal = {{ $diaTotal }}, circ = {{ $circ }};
    var sucio = false;

    // ── Vista: lista o semana (se recuerda) ──
    function vista(v) {
        if (v === 'lista' && sucio) { location.reload(); return; }   // la lista se reacomoda con lo que moviste
        document.getElementById('vistaLista').style.display = v === 'lista' ? '' : 'none';
        document.getElementById('vistaSemana').style.display = v === 'semana' ? '' : 'none';
        document.querySelectorAll('[data-vista]').forEach(function (b) { b.classList.toggle('activo', b.dataset.vista === v); });
        try { localStorage.setItem('tareas_vista', v); } catch (e) {}
    }
    document.querySelectorAll('[data-vista]').forEach(function (b) { b.addEventListener('click', function () { vista(b.dataset.vista); }); });
    try { if (localStorage.getItem('tareas_vista') === 'semana') vista('semana'); } catch (e) {}

    // ── Cifras de la franja: llevan al grupo ──
    document.querySelectorAll('[data-ir]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault(); vista('lista');
            var g = document.getElementById('g-' + a.dataset.ir) || (a.dataset.ir === 'semana' && (document.getElementById('g-manana') || document.getElementById('g-semana')));
            if (g) g.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // ── Filtros en vivo ──
    document.querySelectorAll('#tkFiltros [data-f]').forEach(function (b) {
        b.addEventListener('click', function () {
            var f = b.dataset.f;
            document.querySelectorAll('#tkFiltros [data-f]').forEach(function (x) { x.classList.toggle('activo', x === b); });
            document.querySelectorAll('.tk-fila[data-g]:not([data-g="hecha"]), .tk-card').forEach(function (el) {
                el.classList.toggle('fuera', f !== 'todas' && el.dataset[f] !== '1');
                if (el.classList.contains('tk-card')) el.style.display = el.classList.contains('fuera') ? 'none' : '';
            });
            recontar();
        });
    });

    function recontar() {
        document.querySelectorAll('[data-grupo]').forEach(function (g) {
            var n = g.querySelectorAll('.tk-fila:not(.fuera):not(.saliendo)').length;
            var c = g.querySelector('[data-cuenta-grupo]'); if (c) c.textContent = n;
            g.style.display = n ? '' : 'none';
        });
        document.querySelectorAll('.tk-col').forEach(function (col) {
            col.querySelector('.tk-col-cab .n').textContent = col.querySelectorAll('.tk-card:not(.fuera):not(.saliendo)').length;
        });
    }

    // ── Marcar hecha sin recargar (con Deshacer) ──
    var toast = document.getElementById('tkToast'), ultimo = null, timer = null;
    function avisar(txt, form) {
        document.getElementById('tkToastTxt').textContent = txt; ultimo = form;
        toast.classList.add('ver'); clearTimeout(timer); timer = setTimeout(function () { toast.classList.remove('ver'); }, 5000);
    }
    function sumar(clave, d) {
        var el = document.querySelector('[data-cuenta="' + clave + '"]'); if (el) el.textContent = Math.max(0, parseInt(el.textContent, 10) + d);
    }
    function enviar(form) {
        return fetch(form.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: new FormData(form) })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
    }
    document.querySelectorAll('.tk-check-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var cont = form.closest('.tk-fila, .tk-card');
            if (!cont || (cont.classList.contains('tk-fila') && cont.dataset.g === 'hecha')) return;   // reabrir una hecha: recarga normal
            e.preventDefault();
            var id = cont.dataset.tarea, g = cont.dataset.g || '';
            enviar(form).then(function (j) {
                if (!j.hecha) return;
                document.querySelectorAll('[data-tarea="' + id + '"]').forEach(function (el) {
                    el.classList.add('saliendo'); setTimeout(function () { el.remove(); recontar(); }, 380);
                });
                if (g === 'vencidas' || g === 'hoy') { sumar(g, -1); hechasHoy++; }
                else if (g === 'manana' || g === 'semana') { sumar('semana', -1); hechasHoy++; diaTotal++; }
                else { hechasHoy++; diaTotal++; }
                sumar('hechas', 1);
                var pct = diaTotal ? hechasHoy / diaTotal : 1;
                document.getElementById('tkAnillo').style.strokeDashoffset = circ * (1 - pct);
                document.getElementById('tkDiaNum').textContent = hechasHoy + '/' + diaTotal;
                avisar('✓ Hecha: ' + (cont.querySelector('.tk-title a, .t') || {}).textContent, form);
            }).catch(function () { form.submit(); });
        });
    });
    document.getElementById('tkDeshacer').addEventListener('click', function () {
        if (!ultimo) return;
        enviar(ultimo).then(function () { location.reload(); });
    });

    // ── Semana: arrastrar a otro día ──
    var arrastrada = null;
    document.querySelectorAll('.tk-card').forEach(function (c) {
        c.addEventListener('dragstart', function (e) { arrastrada = c; c.classList.add('arrastrando'); e.dataTransfer.effectAllowed = 'move'; });
        c.addEventListener('dragend', function () { c.classList.remove('arrastrando'); });
    });
    document.querySelectorAll('.tk-col[data-fecha]').forEach(function (col) {
        col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('sobre'); });
        col.addEventListener('dragleave', function () { col.classList.remove('sobre'); });
        col.addEventListener('drop', function (e) {
            e.preventDefault(); col.classList.remove('sobre');
            if (!arrastrada || arrastrada.closest('.tk-col') === col) return;
            var card = arrastrada, fd = new FormData();
            fd.append('_method', 'PATCH'); fd.append('fecha', col.dataset.fecha);
            fetch(card.dataset.mover, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function () {
                    col.querySelector('.tk-col-cuerpo').appendChild(card); sucio = true; recontar();
                    avisar('📅 Movida a ' + col.querySelector('.tk-col-cab b').textContent.toLowerCase(), null);
                    document.getElementById('tkDeshacer').style.display = 'none';
                    setTimeout(function () { document.getElementById('tkDeshacer').style.display = ''; }, 5000);
                })
                .catch(function () { alertaSuave('No se pudo mover (¿día pasado?).'); });
        });
    });
    function alertaSuave(t) { avisar(t, null); }

    // ── Alta rápida: entiende la fecha en el texto ──
    var titulo = document.getElementById('tkTitulo'), fecha = document.getElementById('tkFecha'), det = document.getElementById('tkDetecta');
    var dias = { 'domingo': 0, 'lunes': 1, 'martes': 2, 'miércoles': 3, 'miercoles': 3, 'jueves': 4, 'viernes': 5, 'sábado': 6, 'sabado': 6 };
    function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    function marcarRapido(n) { document.querySelectorAll('#tkQuick button').forEach(function (x) { x.classList.toggle('on', parseInt(x.dataset.d, 10) === n); }); }
    var detectada = null;
    function leerFecha(txt) {
        var t = txt.toLowerCase(), d = new Date(), m;
        if ((m = t.match(/\b(pasado ma[ñn]ana)\b/))) { d.setDate(d.getDate() + 2); return [d, m[0]]; }
        if ((m = t.match(/\b(ma[ñn]ana)\b/))) { d.setDate(d.getDate() + 1); return [d, m[0]]; }
        if ((m = t.match(/\b(hoy)\b/))) { return [d, m[0]]; }
        if ((m = t.match(/\ben (\d{1,2}) d[ií]as?\b/))) { d.setDate(d.getDate() + parseInt(m[1], 10)); return [d, m[0]]; }
        if ((m = t.match(/\b(la )?(pr[oó]xima semana|siguiente semana)\b/))) { d.setDate(d.getDate() + 7); return [d, m[0]]; }
        if ((m = t.match(/\b(el |este |para el )?(domingo|lunes|martes|mi[ée]rcoles|jueves|viernes|s[áa]bado)\b/))) {
            var dia = dias[m[2]] !== undefined ? dias[m[2]] : dias[m[2].normalize('NFD').replace(/[̀-ͯ]/g, '')];
            var falta = (dia - d.getDay() + 7) % 7 || 7; d.setDate(d.getDate() + falta); return [d, m[0]];
        }
        return null;
    }
    titulo.addEventListener('input', function () {
        detectada = leerFecha(titulo.value);
        if (detectada) {
            fecha.value = iso(detectada[0]); marcarRapido(-1);
            det.style.display = 'inline'; det.textContent = '📅 ' + detectada[0].toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'short' });
        } else { det.style.display = 'none'; }
    });
    document.getElementById('tkAdd').addEventListener('submit', function () {
        // «Llamar a Juan el viernes» → título «Llamar a Juan», fecha el viernes
        if (detectada) { var limpio = titulo.value.replace(detectada[1], '').replace(/\s{2,}/g, ' ').trim(); if (limpio.length > 2) titulo.value = limpio; }
    });
    document.querySelectorAll('#tkQuick button').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = new Date(); d.setDate(d.getDate() + parseInt(b.dataset.d, 10));
            fecha.value = iso(d); marcarRapido(parseInt(b.dataset.d, 10)); det.style.display = 'none'; detectada = null;
        });
    });
})();
</script>
@endsection
