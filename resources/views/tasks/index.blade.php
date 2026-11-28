@extends('layouts.app-sidebar')
@section('title', 'Tareas')

@section('styles')
{{-- Sin etiqueta style propia (el layout ya envuelve @yield('styles')). Tareas por "cuándo toca":
     docs/funcionalidades/tareas.md --}}
.tk-top { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; margin-bottom: 1rem; }
.tk-top h2 { margin: 0; }
.tk-add { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: .75rem 1rem; margin-bottom: 1.25rem; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
.tk-add input[name=title] { flex: 1; min-width: 220px; }
.tk-quick { display: flex; gap: .25rem; }
.tk-quick button { font-size: .72rem; padding: .3rem .55rem; border: 1px solid var(--border); background: var(--card); border-radius: 14px; cursor: pointer; color: var(--text-muted); }
.tk-quick button.on { background: var(--primary); border-color: var(--primary); color: #fff; }
.tk-group { background: var(--card); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; margin-bottom: 1rem; }
.tk-group-head { padding: .6rem 1.1rem; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); border-bottom: 1px solid var(--border); display: flex; gap: .4rem; align-items: center; }
.tk-group-head.rojo { color: #b91c1c; background: #fef2f2; }
.tk-group-head.ambar { color: #92400e; background: #fffbeb; }
.tk-item { display: flex; align-items: center; gap: .7rem; padding: .6rem 1.1rem; border-bottom: 1px solid var(--border); }
.tk-item:last-child { border-bottom: none; }
.tk-item:hover { background: var(--bg); }
.tk-check { width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--border); background: var(--card); cursor: pointer; padding: 0; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; }
.tk-check:hover { border-color: #10b981; background: #ecfdf5; }
.tk-check.done { background: #10b981; border-color: #10b981; }
.tk-body { flex: 1; min-width: 0; }
.tk-title { font-size: .87rem; font-weight: 500; }
.tk-title a { color: inherit; text-decoration: none; }
.tk-title a:hover { color: var(--primary); }
.tk-title.done { text-decoration: line-through; color: var(--text-muted); }
.tk-sub { font-size: .74rem; color: var(--text-muted); display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; margin-top: .1rem; }
.tk-sub a { color: inherit; }
.tk-sub a:hover { color: var(--primary); }
.tk-prio { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
.tk-tag { font-size: .64rem; font-weight: 700; padding: 1px 6px; border-radius: 8px; background: #eef2ff; color: #4338ca; }
.tk-right { display: flex; align-items: center; gap: .3rem; flex-shrink: 0; }
.tk-fecha { font-size: .74rem; white-space: nowrap; color: var(--text-muted); }
.tk-fecha.rojo { color: #b91c1c; font-weight: 600; }
.tk-mini { font-size: .68rem; padding: .2rem .45rem; border: 1px solid var(--border); background: var(--card); border-radius: 6px; cursor: pointer; color: var(--text-muted); white-space: nowrap; }
.tk-mini:hover { border-color: var(--primary); color: var(--primary); }
.tk-empty { text-align: center; padding: 2.5rem; color: var(--text-muted); font-size: .9rem; background: var(--card); border: 1px solid var(--border); border-radius: 10px; }
@media (max-width: 640px) { .tk-mini.pos { display: none; } }
@endsection

@section('content')
@php
    $prioColor = ['urgent' => '#ef4444', 'high' => '#f59e0b', 'medium' => '#3b82f6', 'low' => '#94a3b8'];
    $prioLabel = ['urgent' => 'Urgente', 'high' => 'Alta', 'medium' => 'Media', 'low' => 'Baja'];
    $titulos = ['vencidas' => ['Vencidas', 'rojo'], 'hoy' => ['Hoy', 'ambar'], 'manana' => ['Mañana', ''], 'semana' => ['Esta semana', ''], 'despues' => ['Más adelante', ''], 'sin_fecha' => ['Sin fecha', '']];
    $tipoOp = ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'];
    $totalPend = collect($grupos)->sum(fn ($g) => $g->count());
    $deQuien = $quien === 'equipo' ? 'del equipo' : ($quien === 'mias' ? 'tuyas' : 'de ' . ($equipo->firstWhere('id', (int) $quien)?->name ?? '—'));
@endphp

<div class="tk-top">
    <div style="flex:1">
        <h2>Tareas</h2>
        <p class="text-muted" style="font-size:.84rem;margin:.1rem 0 0">{{ $totalPend }} pendientes {{ $deQuien }}@if($grupos['vencidas']->count()) · <span style="color:#b91c1c;font-weight:600">{{ $grupos['vencidas']->count() }} vencidas</span>@endif</p>
    </div>
    <form method="GET" action="{{ route('tasks.index') }}">
        <select name="quien" class="form-select" onchange="this.form.submit()" style="width:auto">
            <option value="mias" {{ $quien === 'mias' ? 'selected' : '' }}>Mis tareas</option>
            <option value="equipo" {{ $quien === 'equipo' ? 'selected' : '' }}>Todo el equipo</option>
            @foreach($equipo as $u)
                @if($u->id !== auth()->id())<option value="{{ $u->id }}" {{ $quien === (string) $u->id ? 'selected' : '' }}>De {{ $u->name }}</option>@endif
            @endforeach
        </select>
    </form>
    <a href="{{ route('tasks.create') }}" class="btn btn-outline btn-sm">Tarea con detalle</a>
</div>

{{-- Alta rápida: título, cuándo y para quién --}}
<form action="{{ route('tasks.store') }}" method="POST" class="tk-add">
    @csrf
    <input type="hidden" name="volver" value="tareas">
    <input type="hidden" name="quien" value="{{ $quien }}">
    <input type="text" name="title" class="form-input" placeholder="Agregar tarea… (ej. Llamar a Juan para la visita)" required>
    <div class="tk-quick" id="tkQuick">
        <button type="button" data-d="0" class="on">Hoy</button>
        <button type="button" data-d="1">Mañana</button>
        <button type="button" data-d="7">Próx. semana</button>
    </div>
    <input type="date" name="due_date" id="tkFecha" class="form-input" style="width:auto" value="{{ today()->toDateString() }}">
    <select name="user_id" class="form-select" style="width:auto" title="Responsable">
        @foreach($equipo as $u)<option value="{{ $u->id }}" {{ $u->id === auth()->id() ? 'selected' : '' }}>{{ $u->id === auth()->id() ? 'Para mí' : 'Para ' . $u->name }}</option>@endforeach
    </select>
    <button type="submit" class="btn btn-primary">Agregar</button>
</form>

@if($totalPend === 0)
    <div class="tk-empty">No tienes tareas pendientes {{ $deQuien === 'tuyas' ? '' : $deQuien }}. 👌</div>
@endif

@foreach($titulos as $g => [$tit, $tono])
    @if($grupos[$g]->isNotEmpty())
    <div class="tk-group">
        <div class="tk-group-head {{ $tono }}">{{ $tit }} <span>({{ $grupos[$g]->count() }})</span></div>
        @foreach($grupos[$g] as $t)
            @include('tasks._fila', ['t' => $t, 'g' => $g])
        @endforeach
    </div>
    @endif
@endforeach

@if($hechas->isNotEmpty())
<details class="tk-group">
    <summary class="tk-group-head" style="cursor:pointer">Hechas esta semana ({{ $hechas->count() }})</summary>
    @foreach($hechas as $t)
        @include('tasks._fila', ['t' => $t, 'g' => 'hecha'])
    @endforeach
</details>
@endif
@endsection

@section('scripts')
<script>
document.querySelectorAll('#tkQuick button').forEach(function (b) {
    b.addEventListener('click', function () {
        var d = new Date(); d.setDate(d.getDate() + parseInt(b.dataset.d, 10));
        document.getElementById('tkFecha').value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        document.querySelectorAll('#tkQuick button').forEach(function (x) { x.classList.toggle('on', x === b); });
    });
});
</script>
@endsection
