@extends('layouts.app-sidebar')
@section('title', 'Calendario')

@section('styles')
{{-- Sin etiqueta style propia (el layout ya envuelve @yield('styles')). docs/funcionalidades/agenda-llamadas-y-calendario.md --}}
.cal-barra { display:flex; gap:.5rem; align-items:center; flex-wrap:wrap; margin-bottom:.8rem; }
.cal-barra .esp { flex:1; }
.cal-nav a, .cal-nav button { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; padding:0 .7rem; border:1px solid var(--ui-linea); background:#fff; border-radius:99px; color:var(--ui-texto); text-decoration:none; font-weight:600; font-size:.85rem; }
.cal-periodo { font-size:1.05rem; font-weight:800; color:var(--ui-texto); margin:0 .4rem; }
.cal-leyenda { display:flex; gap:.6rem; flex-wrap:wrap; font-size:.74rem; color:var(--ui-tenue-2); margin-bottom:.7rem; }
.cal-leyenda span::before { content:''; display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:.3rem; vertical-align:-1px; background:var(--c); }
.cal-tarjeta { background:#fff; border:1px solid var(--ui-linea); border-radius:14px; overflow:hidden; }
.cal-semana { display:grid; grid-template-columns:56px repeat(var(--dias), minmax(120px, 1fr)); overflow-x:auto; }
.cal-cab { position:sticky; top:0; z-index:3; background:#fff; border-bottom:1px solid var(--ui-linea); padding:.5rem .4rem; text-align:center; font-size:.76rem; color:var(--ui-tenue-2); }
.cal-cab b { display:block; font-size:1.15rem; color:var(--ui-texto); }
.cal-cab.hoy b { background:var(--ui-acento, #2563eb); color:#fff; border-radius:99px; width:34px; height:34px; line-height:34px; margin:2px auto 0; }
.cal-cab a { color:inherit; text-decoration:none; }
.cal-todo { border-bottom:1px solid var(--ui-linea); border-left:1px solid #f1f4f8; padding:.25rem; min-height:34px; display:flex; flex-direction:column; gap:.2rem; }
.cal-todo.sobre, .cal-col.sobre, .cal-mes-dia.sobre { background:#eff6ff; }
.cal-horas { border-right:1px solid var(--ui-linea); }
.cal-hora { height:60px; font-size:.68rem; color:var(--ui-tenue); text-align:right; padding-right:.35rem; transform:translateY(-.45rem); }
.cal-col { position:relative; border-left:1px solid #f1f4f8; }
.cal-slot { height:30px; border-top:1px solid #f6f7fa; cursor:pointer; }
.cal-slot:nth-child(odd) { border-top-color:#eef1f5; }
.cal-slot:hover { background:#f8fafc; }
.cal-ev { position:absolute; left:3px; right:3px; border-radius:7px; padding:.2rem .35rem; font-size:.72rem; line-height:1.25; overflow:hidden; background:var(--bg); color:var(--fg); border-left:3px solid var(--fg); text-decoration:none; z-index:2; box-shadow:0 1px 2px rgba(15,23,42,.06); }
.cal-ev b { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.cal-ev small { opacity:.8; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.cal-ev.hecho { opacity:.5; text-decoration:line-through; }
.cal-ev[draggable=true] { cursor:grab; }
.cal-chip { display:block; border-radius:6px; padding:.15rem .4rem; font-size:.72rem; background:var(--bg); color:var(--fg); text-decoration:none; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-weight:600; }
.cal-chip.hecho { opacity:.5; text-decoration:line-through; }
.cal-ahora { position:absolute; left:0; right:0; height:2px; background:#ef4444; z-index:4; pointer-events:none; }
.cal-ahora::before { content:''; position:absolute; left:-4px; top:-4px; width:10px; height:10px; border-radius:50%; background:#ef4444; }
.cal-mes { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); }
.cal-mes-cab { padding:.45rem; text-align:center; font-size:.72rem; font-weight:700; text-transform:uppercase; color:var(--ui-tenue-2); border-bottom:1px solid var(--ui-linea); }
.cal-mes-dia { min-height:112px; border-top:1px solid #f1f4f8; border-left:1px solid #f1f4f8; padding:.3rem; display:flex; flex-direction:column; gap:.18rem; cursor:pointer; }
.cal-mes-dia.fuera { background:#fafbfc; }
.cal-mes-dia.fuera .num { color:#cbd5e1; }
.cal-mes-dia .num { font-size:.78rem; font-weight:700; color:var(--ui-texto); text-decoration:none; align-self:flex-start; }
.cal-mes-dia.hoy .num { background:var(--ui-acento, #2563eb); color:#fff; border-radius:99px; padding:0 .45rem; }
.cal-mas { font-size:.7rem; color:var(--ui-acento, #2563eb); font-weight:700; text-decoration:none; }
.cal-pop { position:fixed; z-index:50; width:340px; max-width:calc(100vw - 24px); background:#fff; border:1px solid var(--ui-linea); border-radius:14px; box-shadow:0 18px 40px rgba(15,23,42,.18); padding:.9rem; display:none; font-size:.84rem; }
.cal-pop.on { display:block; }
.cal-pop .tabs { display:flex; gap:.3rem; margin-bottom:.6rem; }
.cal-pop .tabs button { flex:1; border:1px solid var(--ui-linea); background:#fff; border-radius:8px; padding:.35rem; font-weight:700; cursor:pointer; font-size:.8rem; }
.cal-pop .tabs button.on { background:var(--ui-acento, #2563eb); border-color:var(--ui-acento, #2563eb); color:#fff; }
.cal-pop form { display:flex; flex-direction:column; gap:.4rem; margin:0; }
.cal-res { max-height:180px; overflow:auto; border:1px solid var(--ui-linea); border-radius:8px; display:none; }
.cal-res button { display:block; width:100%; text-align:left; border:0; border-bottom:1px solid #f1f4f8; background:#fff; padding:.4rem .55rem; cursor:pointer; font-size:.8rem; }
.cal-res button:hover { background:#f8fafc; }
.cal-res small { color:var(--ui-tenue-2); display:block; }
.cal-toast { position:fixed; bottom:22px; left:50%; transform:translateX(-50%); background:#0f172a; color:#fff; padding:.6rem 1rem; border-radius:10px; font-size:.84rem; z-index:60; display:none; max-width:90vw; }
.cal-lado { display:grid; grid-template-columns:minmax(0, 1fr) 300px; gap:1rem; align-items:start; }
@media (max-width: 900px) { .cal-lado { grid-template-columns:1fr; } .cal-semana { grid-template-columns:44px repeat(var(--dias), minmax(110px, 1fr)); } .cal-mes-dia { min-height:78px; } }
@endsection

@section('content')
@php
    $C = \App\Support\Calendario::class;
    $desdeH = 7; $hastaH = 21;
    foreach ($eventos as $e) {
        if (! $e['todo_dia']) { $desdeH = min($desdeH, $e['inicio']->hour); $hastaH = max($hastaH, min(23, $e['fin']->hour + 1)); }
    }
    $dias = collect();
    for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) { $dias->push($d->copy()); }
    $url = fn (array $extra = []) => route('tasks.calendario', array_merge(['vista' => $vista, 'fecha' => $fecha->toDateString(), 'quien' => $quien], $extra));
    $periodo = match ($vista) {
        'dia' => ucfirst($fecha->locale('es')->isoFormat('dddd D [de] MMMM')),
        'mes' => ucfirst($fecha->locale('es')->isoFormat('MMMM YYYY')),
        default => $desde->month === $hasta->month
            ? $desde->format('j') . '–' . $hasta->locale('es')->isoFormat('D [de] MMMM')
            : $desde->locale('es')->isoFormat('D MMM') . ' – ' . $hasta->locale('es')->isoFormat('D MMM YYYY'),
    };
    $n = fn ($tipos) => $eventos->whereIn('tipo', (array) $tipos)->where('hecho', false)->count();
    $col = fn ($e) => $C::COLORES[$e['tipo']] ?? $C::COLORES['tarea'];
    $cssEv = fn ($e) => '--bg:' . $col($e)[0] . ';--fg:' . $col($e)[1];
    // Carriles por día para que lo que se empalma quede lado a lado
    $carriles = [];
    foreach ($eventos->where('todo_dia', false)->groupBy(fn ($e) => $e['inicio']->toDateString()) as $dia => $lista) {
        $fines = [];
        foreach ($lista->sortBy(fn ($e) => $e['inicio']->timestamp) as $e) {
            $k = $e['tipo'] . $e['id'];
            $lane = 0;
            while (isset($fines[$lane]) && $fines[$lane] > $e['inicio']->timestamp) { $lane++; }
            $fines[$lane] = $e['fin']->timestamp;
            $carriles[$k] = $lane;
        }
        $carriles['_max' . $dia] = max(1, count($fines));
    }
    $esMovible = fn ($e) => $e['movible'] && ! $e['hecho'] && $e['inicio']->copy()->endOfDay()->gte(now());
    $volver = request()->getRequestUri();
@endphp

<x-ui.franja titulo="Calendario" :sub="$periodo . ' · ' . ($quien === 'equipo' ? 'todo el equipo' : (ctype_digit($quien) ? 'de ' . ($equipo->firstWhere('id', (int) $quien)?->name ?? '') : 'tu agenda'))">
    <div class="ui-franja-cifras" style="gap:.6rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Llamadas</div><div class="ui-num sm">{{ $n(['llamada', 'video']) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Visitas</div><div class="ui-num sm">{{ $n('visita') }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Tareas y recordatorios</div><div class="ui-num sm">{{ $n(['tarea', 'recordatorio']) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Seguimientos de leads</div><div class="ui-num sm">{{ $eventos->where('tipo', 'seguimientos')->sum(fn ($e) => (int) preg_replace('/\D/', '', explode(' ', $e['titulo'])[1] ?? 0)) }}</div></div>
    </div>
</x-ui.franja>

<div class="cal-barra">
    <div class="cal-nav" style="display:flex;gap:.3rem;align-items:center">
        <a href="{{ $url(['fecha' => $anterior]) }}" title="Anterior">‹</a>
        <a href="{{ $url(['fecha' => today()->toDateString()]) }}">Hoy</a>
        <a href="{{ $url(['fecha' => $siguiente]) }}" title="Siguiente">›</a>
        <span class="cal-periodo">{{ $periodo }}</span>
    </div>
    <div class="esp"></div>
    <div class="ui-chips" style="margin:0">
        @foreach(\App\Http\Controllers\CalendarioController::VISTAS as $k => $lbl)
            <a href="{{ $url(['vista' => $k]) }}" class="ui-chip {{ $vista === $k ? 'activo' : '' }}">{{ $lbl }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('tasks.calendario') }}" style="margin:0">
        <input type="hidden" name="vista" value="{{ $vista }}"><input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}">
        <select name="quien" class="form-select" onchange="this.form.submit()" style="width:auto;border-radius:99px;font-size:.82rem">
            <option value="mias" @selected($quien === 'mias')>Mi agenda</option>
            <option value="equipo" @selected($quien === 'equipo')>Todo el equipo</option>
            @foreach($equipo as $u)@if($u->id !== auth()->id())<option value="{{ $u->id }}" @selected($quien === (string) $u->id)>De {{ $u->name }}</option>@endif @endforeach
        </select>
    </form>
    <a href="{{ route('tasks.index') }}" class="ui-chip">☰ Lista de tareas</a>
</div>

<div class="cal-leyenda">
    @foreach(['llamada' => 'Llamada', 'video' => 'Videollamada', 'visita' => 'Visita', 'tarea' => 'Tarea', 'recordatorio' => 'Recordatorio', 'seguimientos' => 'Seguimientos de leads'] as $k => $lbl)
        <span style="--c:{{ $C::COLORES[$k][1] }}">{{ $lbl }}</span>
    @endforeach
    <span style="--c:transparent;margin-left:auto">Clic en un hueco para agendar · arrastra llamadas y tareas para moverlas</span>
</div>

@if($vista === 'mes')
    <div class="cal-tarjeta">
        <div class="cal-mes">
            @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)<div class="cal-mes-cab">{{ $d }}</div>@endforeach
            @foreach($dias as $d)
                @php $evs = $porDia->get($d->toDateString(), collect()); @endphp
                <div class="cal-mes-dia {{ $d->month !== $fecha->month ? 'fuera' : '' }} {{ $d->isToday() ? 'hoy' : '' }}" data-fecha="{{ $d->toDateString() }}" data-drop="dia">
                    <a class="num" href="{{ $url(['vista' => 'dia', 'fecha' => $d->toDateString()]) }}">{{ $d->day }}</a>
                    @foreach($evs->take(4) as $e)
                        <a class="cal-chip {{ $e['hecho'] ? 'hecho' : '' }}" href="{{ $e['url'] }}" style="{{ $cssEv($e) }}" title="{{ $e['titulo'] }}{{ $e['sub'] ? ' · ' . $e['sub'] : '' }}"
                           @if($esMovible($e)) draggable="true" data-tipo="{{ $e['tipo'] }}" data-id="{{ $e['id'] }}" data-hora="{{ $e['todo_dia'] ? '' : $e['inicio']->format('H:i') }}" @endif>@unless($e['todo_dia']){{ $e['inicio']->format('G:i') }} @endunless{{ $e['titulo'] }}</a>
                    @endforeach
                    @if($evs->count() > 4)<a class="cal-mas" href="{{ $url(['vista' => 'dia', 'fecha' => $d->toDateString()]) }}">+{{ $evs->count() - 4 }} más</a>@endif
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="{{ $vista === 'dia' ? 'cal-lado' : '' }}">
    <div class="cal-tarjeta">
        <div class="cal-semana" style="--dias:{{ $dias->count() }}">
            {{-- Cabecera --}}
            <div class="cal-cab" style="border-right:1px solid var(--ui-linea)"></div>
            @foreach($dias as $d)
                <div class="cal-cab {{ $d->isToday() ? 'hoy' : '' }}"><a href="{{ $url(['vista' => 'dia', 'fecha' => $d->toDateString()]) }}">{{ ucfirst($d->locale('es')->isoFormat('ddd')) }}<b>{{ $d->day }}</b></a></div>
            @endforeach
            {{-- Todo el día --}}
            <div class="cal-hora" style="height:auto;transform:none;border-bottom:1px solid var(--ui-linea);border-right:1px solid var(--ui-linea);padding-top:.4rem;font-size:.62rem">todo el día</div>
            @foreach($dias as $d)
                <div class="cal-todo" data-fecha="{{ $d->toDateString() }}" data-drop="todo">
                    @foreach($porDia->get($d->toDateString(), collect())->where('todo_dia', true) as $e)
                        <a class="cal-chip {{ $e['hecho'] ? 'hecho' : '' }}" href="{{ $e['url'] }}" style="{{ $cssEv($e) }}" title="{{ $e['titulo'] }}{{ $e['sub'] ? ' · ' . $e['sub'] : '' }}"
                           @if($esMovible($e)) draggable="true" data-tipo="{{ $e['tipo'] }}" data-id="{{ $e['id'] }}" data-hora="" @endif>{{ $e['titulo'] }}@if($e['sub'] && $e['tipo'] === 'seguimientos') · {{ $e['sub'] }}@endif</a>
                    @endforeach
                </div>
            @endforeach
            {{-- Horas --}}
            <div class="cal-horas">
                @for($h = $desdeH; $h < $hastaH; $h++)<div class="cal-hora">{{ $h > 12 ? $h - 12 : $h }} {{ $h < 12 ? 'am' : 'pm' }}</div>@endfor
            </div>
            @foreach($dias as $d)
                @php $maxL = $carriles['_max' . $d->toDateString()] ?? 1; @endphp
                <div class="cal-col" data-fecha="{{ $d->toDateString() }}" data-drop="hora">
                    @for($h = $desdeH; $h < $hastaH; $h++)
                        @foreach(['00', '30'] as $m)<div class="cal-slot" data-fecha="{{ $d->toDateString() }}" data-hora="{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:{{ $m }}"></div>@endforeach
                    @endfor
                    @foreach($porDia->get($d->toDateString(), collect())->where('todo_dia', false) as $e)
                        @php
                            [$top, $alto] = $C::posicion($e, $desdeH);
                            $lane = $carriles[$e['tipo'] . $e['id']] ?? 0;
                            $ancho = 100 / $maxL;
                        @endphp
                        <a class="cal-ev {{ $e['hecho'] ? 'hecho' : '' }}" href="{{ $e['url'] }}" title="{{ $e['inicio']->format('g:i a') }} · {{ $e['titulo'] }}{{ $e['sub'] ? ' · ' . $e['sub'] : '' }}"
                           style="{{ $cssEv($e) }};top:{{ $top }}px;height:{{ max(20, $alto - 2) }}px;left:calc({{ $lane * $ancho }}% + 3px);right:auto;width:calc({{ $ancho }}% - 6px)"
                           @if($esMovible($e)) draggable="true" data-tipo="{{ $e['tipo'] }}" data-id="{{ $e['id'] }}" data-hora="{{ $e['inicio']->format('H:i') }}" @endif>
                            <b>{{ $e['inicio']->format('g:i') }} {{ $e['titulo'] }}</b>
                            @if($e['sub'])<small>{{ $e['sub'] }}</small>@endif
                        </a>
                    @endforeach
                    @if($d->isToday() && now()->hour >= $desdeH && now()->hour < $hastaH)
                        <div class="cal-ahora" style="top:{{ ((now()->hour - $desdeH) * 60 + now()->minute) }}px"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if($vista === 'dia')
        {{-- Lado: el día en lista, con la acción de cada cosa --}}
        <div class="ui-tarjeta" style="padding:.9rem 1rem">
            <div style="font-weight:800;margin-bottom:.5rem">{{ $fecha->isToday() ? 'Tu día' : ucfirst($fecha->locale('es')->isoFormat('dddd D')) }}</div>
            @forelse($porDia->get($fecha->toDateString(), collect()) as $e)
                <div style="display:flex;gap:.5rem;align-items:flex-start;padding:.45rem 0;border-top:1px solid #f1f4f8;{{ $e['hecho'] ? 'opacity:.5' : '' }}">
                    <div style="width:52px;font-size:.74rem;color:var(--ui-tenue-2);font-weight:700;padding-top:.1rem">{{ $e['todo_dia'] ? 'día' : $e['inicio']->format('g:i a') }}</div>
                    <div style="flex:1;min-width:0;font-size:.82rem">
                        <a href="{{ $e['url'] }}" style="font-weight:700;color:{{ $col($e)[1] }};text-decoration:none">{{ $e['titulo'] }}</a>
                        @if($e['sub'])<div style="color:var(--ui-tenue-2);font-size:.76rem">{{ $e['sub'] }}</div>@endif
                        @if(! $e['hecho'] && ! empty($e['tel']) && $e['tipo'] === 'llamada')<a href="tel:{{ $e['tel'] }}" style="font-size:.76rem;font-weight:700">📞 Llamar</a>@endif
                        @if(! $e['hecho'] && ! empty($e['liga']))<a href="{{ $e['liga'] }}" target="_blank" rel="noopener" style="font-size:.76rem;font-weight:700">🎥 Abrir videollamada</a>@endif
                    </div>
                </div>
            @empty
                <div style="color:var(--ui-tenue-2);font-size:.84rem">Nada agendado. Haz clic en una hora para agendar.</div>
            @endforelse
        </div>
    </div>
    @endif
@endif

{{-- Verlo en el celular / Google Calendar --}}
<details class="ui-tarjeta" style="padding:.8rem 1rem;margin-top:1rem">
    <summary style="cursor:pointer;font-weight:700">🔗 Ver esta agenda en Google Calendar o en el calendario del iPhone</summary>
    <div style="font-size:.84rem;margin-top:.6rem;line-height:1.6">
        Suscríbete una vez y tus llamadas, visitas y tareas aparecen solas en tu calendario (se actualiza cada pocas horas; los cambios se hacen aquí).
        <div style="display:flex;gap:.4rem;margin:.5rem 0;flex-wrap:wrap">
            <input class="form-input" readonly value="{{ $feedUrl }}" style="flex:1;min-width:260px;font-size:.78rem" onclick="this.select()">
            <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode($feedUrl) }});this.textContent='✓ Copiada'">Copiar liga</button>
            <a class="btn btn-sm btn-outline" href="{{ str_replace('https://', 'webcal://', $feedUrl) }}">Abrir en el iPhone / Mac</a>
            <a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="https://calendar.google.com/calendar/r?cid={{ urlencode(str_replace('https://', 'webcal://', $feedUrl)) }}">Agregar a Google Calendar</a>
        </div>
        <div style="color:var(--ui-tenue-2);font-size:.76rem">Es una liga privada con nombres de tus clientes: no la compartas. Si se filtró, renuévala y la anterior deja de funcionar.
            <form method="POST" action="{{ route('tasks.calendario.renovar') }}" style="display:inline;margin:0" onsubmit="return confirm('¿Renovar la liga? La anterior dejará de funcionar.')">@csrf<button type="submit" style="background:none;border:0;color:#b91c1c;text-decoration:underline;cursor:pointer;font-size:.76rem;padding:0">Renovar liga</button></form>
        </div>
    </div>
</details>

{{-- Agendar desde un hueco --}}
<div class="cal-pop" id="calPop" role="dialog" aria-label="Agendar">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
        <strong id="calPopCuando"></strong>
        <button type="button" onclick="calCerrar()" style="border:0;background:none;font-size:1.1rem;cursor:pointer" aria-label="Cerrar">×</button>
    </div>
    <div class="tabs"><button type="button" data-tab="llamada" class="on">📞 Llamada</button><button type="button" data-tab="tarea">✓ Tarea</button></div>
    <form method="POST" action="{{ route('llamadas.store') }}" id="calFormLlamada">
        @csrf
        <input type="hidden" name="volver" value="{{ $volver }}">
        <input type="hidden" name="fecha"><input type="hidden" name="hora">
        <input type="hidden" name="para"><input type="hidden" name="id">
        <input type="text" class="form-input" id="calBuscar" placeholder="¿Con quién? Nombre o teléfono" autocomplete="off" style="font-size:.82rem">
        <div class="cal-res" id="calRes"></div>
        <div id="calElegido" style="display:none;font-weight:700;color:#1d4ed8"></div>
        <div style="display:flex;gap:.3rem">
            <label style="flex:1;display:flex;gap:.25rem;align-items:center"><input type="radio" name="modalidad" value="telefono" checked> 📞 Llamada</label>
            <label style="flex:1;display:flex;gap:.25rem;align-items:center"><input type="radio" name="modalidad" value="video"> 🎥 Video</label>
        </div>
        <input type="url" name="url" class="form-input" placeholder="Liga de la videollamada (opcional)" style="font-size:.8rem;display:none" id="calUrl">
        <select name="duracion" class="form-select" style="font-size:.8rem">@foreach(\App\Support\Llamadas::DURACIONES as $m => $lbl)<option value="{{ $m }}" @selected($m === 30)>{{ $lbl }}</option>@endforeach</select>
        <input name="motivo" class="form-input" maxlength="240" placeholder="¿Para qué? (opcional)" style="font-size:.8rem">
        <button type="submit" class="btn btn-primary btn-sm" id="calAgendar" disabled>Agendar llamada</button>
    </form>
    <form method="POST" action="{{ route('tasks.calendario.tarea') }}" id="calFormTarea" style="display:none">
        @csrf
        <input type="hidden" name="volver" value="{{ $volver }}">
        <input type="hidden" name="fecha"><input type="hidden" name="hora">
        <input name="title" class="form-input" required maxlength="255" placeholder="¿Qué hay que hacer?" style="font-size:.82rem">
        <label style="font-size:.76rem;display:flex;gap:.3rem;align-items:center"><input type="checkbox" id="calSinHora"> Todo el día (sin hora)</label>
        <button type="submit" class="btn btn-primary btn-sm">Agendar tarea</button>
    </form>
</div>
<div class="cal-toast" id="calToast"></div>
@endsection

@section('scripts')
<script>
(function () {
    // En el celular abre en Día (la semana entera no cabe) salvo que se haya elegido otra vista
    if (window.innerWidth < 700 && !/[?&]vista=/.test(location.search)) { location.replace({!! json_encode($url(['vista' => 'dia', 'fecha' => today()->toDateString()])) !!}); return; }
    var pop = document.getElementById('calPop'), toast = document.getElementById('calToast');
    var fL = document.getElementById('calFormLlamada'), fT = document.getElementById('calFormTarea');
    var csrf = document.querySelector('meta[name=csrf-token]') ? document.querySelector('meta[name=csrf-token]').content : '{{ csrf_token() }}';
    var hoy = '{{ today()->toDateString() }}';
    function avisar(t, ms) { toast.textContent = t; toast.style.display = 'block'; clearTimeout(avisar.t); avisar.t = setTimeout(function () { toast.style.display = 'none'; }, ms || 3500); }
    window.calCerrar = function () { pop.classList.remove('on'); };
    function fmt(f, h) {
        var d = new Date(f + 'T' + (h || '12:00'));
        var txt = d.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long' });
        return txt.charAt(0).toUpperCase() + txt.slice(1) + (h ? ' · ' + d.toLocaleTimeString('es-MX', { hour: 'numeric', minute: '2-digit' }) : '');
    }
    function abrir(f, h, x, y) {
        if (f < hoy) { avisar('Ese día ya pasó.'); return; }
        [fL, fT].forEach(function (fm) { fm.fecha.value = f; fm.hora.value = h || ''; });
        document.getElementById('calPopCuando').textContent = fmt(f, h);
        document.getElementById('calSinHora').checked = !h;
        document.querySelector('[data-tab=llamada]').style.display = h ? '' : 'none';
        tab(h ? 'llamada' : 'tarea');
        pop.style.left = Math.min(x, window.innerWidth - 360) + 'px';
        pop.style.top = Math.min(y, window.innerHeight - 420) + 'px';
        pop.classList.add('on');
        (h ? document.getElementById('calBuscar') : fT.title).focus();
    }
    function tab(t) {
        document.querySelectorAll('.cal-pop .tabs button').forEach(function (b) { b.classList.toggle('on', b.dataset.tab === t); });
        fL.style.display = t === 'llamada' ? '' : 'none'; fT.style.display = t === 'tarea' ? '' : 'none';
    }
    document.querySelectorAll('.cal-pop .tabs button').forEach(function (b) { b.addEventListener('click', function () { tab(b.dataset.tab); }); });
    document.getElementById('calSinHora').addEventListener('change', function () { if (this.checked) fT.hora.value = ''; });
    fL.querySelectorAll('[name=modalidad]').forEach(function (r) { r.addEventListener('change', function () { document.getElementById('calUrl').style.display = this.value === 'video' ? '' : 'none'; }); });
    document.querySelectorAll('.cal-slot').forEach(function (s) { s.addEventListener('click', function (ev) { abrir(s.dataset.fecha, s.dataset.hora, ev.clientX + 8, ev.clientY + 8); }); });
    document.querySelectorAll('.cal-todo').forEach(function (s) { s.addEventListener('click', function (ev) { if (ev.target === s) abrir(s.dataset.fecha, '', ev.clientX + 8, ev.clientY + 8); }); });
    document.querySelectorAll('.cal-mes-dia').forEach(function (s) { s.addEventListener('click', function (ev) { if (ev.target === s) abrir(s.dataset.fecha, '', ev.clientX + 8, ev.clientY + 8); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') calCerrar(); });
    document.addEventListener('click', function (e) { if (pop.classList.contains('on') && !pop.contains(e.target) && !e.target.closest('.cal-slot,.cal-todo,.cal-mes-dia')) calCerrar(); });

    // ¿Con quién? (leads abiertos y clientes)
    var buscar = document.getElementById('calBuscar'), res = document.getElementById('calRes'), t;
    buscar.addEventListener('input', function () {
        clearTimeout(t);
        var q = buscar.value.trim();
        if (q.length < 2) { res.style.display = 'none'; return; }
        t = setTimeout(function () {
            fetch('{{ route('tasks.calendario.buscar') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (lista) {
                res.innerHTML = '';
                if (!lista.length) { res.innerHTML = '<div style="padding:.5rem;color:#64748b;font-size:.8rem">Sin resultados</div>'; }
                lista.forEach(function (p) {
                    var b = document.createElement('button'); b.type = 'button';
                    b.textContent = p.nombre; var s = document.createElement('small'); s.textContent = p.sub; b.appendChild(s);
                    b.addEventListener('click', function () {
                        fL.para.value = p.para; fL.id.value = p.id;
                        var el = document.getElementById('calElegido'); el.textContent = '✓ ' + p.nombre; el.style.display = '';
                        res.style.display = 'none'; buscar.value = ''; document.getElementById('calAgendar').disabled = false;
                    });
                    res.appendChild(b);
                });
                res.style.display = 'block';
            });
        }, 250);
    });

    // Arrastrar para mover (tareas y llamadas)
    var arrastrado = null;
    document.querySelectorAll('[draggable=true]').forEach(function (el) {
        el.addEventListener('dragstart', function (e) { arrastrado = el; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', el.dataset.id); });
        el.addEventListener('dragend', function () { arrastrado = null; document.querySelectorAll('.sobre').forEach(function (x) { x.classList.remove('sobre'); }); });
    });
    function destino(e) { return e.target.closest('.cal-slot, .cal-todo, .cal-mes-dia'); }
    document.addEventListener('dragover', function (e) { var d = destino(e); if (arrastrado && d) { e.preventDefault(); document.querySelectorAll('.sobre').forEach(function (x) { x.classList.remove('sobre'); }); (d.classList.contains('cal-slot') ? d.parentElement : d).classList.add('sobre'); } });
    document.addEventListener('drop', function (e) {
        var d = destino(e); if (!arrastrado || !d) return;
        e.preventDefault();
        var fecha = d.dataset.fecha, hora = d.classList.contains('cal-slot') ? d.dataset.hora : (d.classList.contains('cal-mes-dia') ? arrastrado.dataset.hora : '');
        if (fecha < hoy) { avisar('No se puede mover al pasado.'); return; }
        var body = new FormData(); body.append('tipo', arrastrado.dataset.tipo); body.append('id', arrastrado.dataset.id); body.append('fecha', fecha); if (hora) body.append('hora', hora);
        fetch('{{ route('tasks.calendario.mover') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: body })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok, j: j }; }); })
            .then(function (x) {
                if (!x.ok) { avisar(x.j.error || (x.j.message) || 'No se pudo mover.', 5000); return; }
                if (x.j.avisar) { sessionStorage.setItem('calAvisar', x.j.avisar); }
                if (x.j.aviso) { sessionStorage.setItem('calAviso', x.j.aviso); }
                location.reload();
            });
    });
    var av = sessionStorage.getItem('calAviso'), aw = sessionStorage.getItem('calAvisar');
    if (av || aw) {
        sessionStorage.removeItem('calAviso'); sessionStorage.removeItem('calAvisar');
        toast.innerHTML = '';
        toast.appendChild(document.createTextNode((av ? av + ' · ' : '') + 'Llamada movida. '));
        if (aw) { var a = document.createElement('a'); a.href = aw; a.target = '_blank'; a.textContent = 'Avisarle por WhatsApp →'; a.style.color = '#93c5fd'; a.style.fontWeight = '700'; toast.appendChild(a); }
        toast.style.display = 'block'; setTimeout(function () { toast.style.display = 'none'; }, 9000);
    }
})();
</script>
@endsection
