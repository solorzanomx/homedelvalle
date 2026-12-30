@extends('layouts.app-sidebar')
@section('title', 'Prospección de predios')

@section('content')
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; flex-wrap:wrap; gap:.75rem; }
.btn { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem 1rem; border-radius:8px; font-size:.82rem; font-weight:600; cursor:pointer; border:1px solid var(--border); text-decoration:none; background:#fff; color:var(--text); }
.btn-primary { background:var(--primary); color:#fff; border-color:var(--primary); }
.btn-green { background:#059669; color:#fff; border-color:#059669; }
.card { background:#fff; border-radius:12px; border:1px solid var(--border); }
.filtros { padding:1rem 1.2rem; margin-bottom:1rem; }
.filter-form { display:flex; gap:.6rem; flex-wrap:wrap; align-items:flex-end; }
.ff { display:flex; flex-direction:column; gap:.25rem; }
.ff label { font-size:.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.03em; }
.ff input, .ff select { border:1px solid var(--border); border-radius:8px; padding:.45rem .6rem; font-size:.83rem; min-width:110px; }
.chips { display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:1rem; }
.chip { background:#fff; border:1px solid var(--border); border-radius:10px; padding:.4rem .8rem; font-size:.78rem; color:var(--text-muted); }
.chip strong { color:var(--text); }
table { width:100%; border-collapse:collapse; }
thead th { padding:.6rem .75rem; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted); border-bottom:1px solid var(--border); text-align:left; background:#fafafa; white-space:nowrap; }
tbody td { padding:.55rem .75rem; font-size:.82rem; border-bottom:1px solid var(--border); vertical-align:middle; }
td.num { text-align:right; white-space:nowrap; }
.pts { display:inline-block; min-width:2.2rem; text-align:center; padding:.15rem .45rem; border-radius:999px; font-weight:700; font-size:.75rem; }
.pts-a { background:#dcfce7; color:#166534; } .pts-b { background:#fef9c3; color:#854d0e; } .pts-c { background:#f3f4f6; color:#4b5563; }
.links a { font-size:.75rem; font-weight:600; color:var(--primary); text-decoration:none; margin-right:.5rem; white-space:nowrap; }
.estado-form select { border:1px solid var(--border); border-radius:6px; padding:.25rem .4rem; font-size:.75rem; }
.ayuda { font-size:.8rem; color:var(--text-muted); margin:.2rem 0 0; }
.empty { text-align:center; padding:2.5rem; color:var(--text-muted); }
/* Filtros 2026-12-30: grupos, píldoras seleccionables, filtros activos, columnas para ordenar */
.grupo { border:1px solid var(--border); border-radius:10px; padding:.55rem .75rem .7rem; margin:0; display:flex; flex-direction:column; gap:.45rem; min-width:0; }
.grupo legend { font-size:.72rem; font-weight:800; color:var(--text); padding:0 .3rem; text-transform:uppercase; letter-spacing:.04em; }
.grupo .ff select[multiple] { min-height:5.5rem; }
.toggle { display:flex; align-items:center; gap:.4rem; font-size:.8rem; font-weight:600; cursor:pointer; }
.mini { text-transform:none; font-weight:500; letter-spacing:0; }
.ff .chips { margin:0; gap:.3rem; }
.chip-sel { cursor:pointer; }
.chip-sel input { display:none; }
.chip-sel span { display:inline-block; border:1px solid var(--border); border-radius:99px; padding:.2rem .6rem; font-size:.75rem; background:#fff; color:var(--text); text-transform:none; letter-spacing:0; font-weight:600; }
.chip-sel input:checked + span { background:var(--primary); border-color:var(--primary); color:#fff; }
a.chip { text-decoration:none; color:var(--text); font-weight:600; }
a.chip:hover { border-color:var(--primary); color:var(--primary); }
a.chip.on { background:#eff6ff; border-color:#bfdbfe; color:#1d4ed8; padding:.2rem .6rem; border-radius:99px; font-size:.74rem; }
thead th a { color:inherit; text-decoration:none; }
thead th a:hover, thead th a.activo { color:var(--primary); }
.aviso { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:.7rem 1rem; font-size:.83rem; margin-bottom:1rem; }
</style>

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="🎯 Prospección de predios" sub="Predios de Benito Juárez con potencial para constructora (SEDUVI + catastro). Para salir a buscarlos: carta, volante o visita.{{ $actualizado ? ' Calculado ' . \Illuminate\Support\Carbon::parse($actualizado)->format('d/m/Y') . '.' : '' }}">
    <x-slot:derecha>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end;align-items:center">
            <a class="ui-pildora" style="background:#059669;color:#fff;text-decoration:none;padding:.4rem .85rem;font-size:.78rem" href="{{ route('prospeccion-predios.index', \App\Http\Controllers\ProspeccionPredioController::IDEAL) }}">⭐ Ideal para constructora</a>
            <a class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem;border:0" href="{{ route('prospeccion-predios.departamentos') }}">🏢 Cartas a departamentos</a>
            <a class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem;border:0" href="{{ route('prospeccion-predios.export', request()->query()) }}">⬇ CSV</a>
            <form method="GET" action="{{ route('prospeccion-predios.ficha-buscar') }}" style="display:flex;gap:.3rem;margin:0">
                <input name="ref" placeholder="📞 ¿Te llamaron? Referencia" style="border:0;border-radius:99px;padding:.42rem .8rem;font-size:.78rem;width:190px;background:rgba(255,255,255,.92);color:#0f172a">
                <button class="ui-pildora" type="submit" style="background:var(--ui-acento);color:#fff;border:0;padding:.4rem .8rem;font-size:.78rem;cursor:pointer">Ver ficha</button>
            </form>
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Con este filtro</div><div class="ui-num sm">{{ number_format($prospectos->total()) }}</div></div>
        @foreach(['en_campana' => ['En campaña', '#93c5fd'], 'interesado' => ['Interesados', '#fcd34d'], 'visita' => ['Visita', '#fff'], 'entrega' => ['Entrega', '#fff'], 'captado' => ['Captados', '#6ee7b7']] as $kE => [$lblE, $colE])
            <div class="ui-franja-cifra"><div class="ui-lbl">{{ $lblE }}</div><div class="ui-num sm" style="color:{{ $colE }}">{{ number_format($porEstado[$kE] ?? 0) }}</div></div>
        @endforeach
    </div>
</x-ui.franja>

{{-- Buscar una casa en particular (por ubicación): otra tarea, plegada para no estorbar la prospección (2026-12-30) --}}
<details class="card filtros" @if(request()->filled('ubicacion')) open @endif>
    <summary style="cursor:pointer;font-weight:600;font-size:.85rem">📍 Buscar una casa en particular por ubicación (Google Maps o coordenadas)</summary>
    <form class="filter-form" method="GET" style="margin-top:.6rem">
        <div class="ff" style="flex:1;min-width:280px"><label>¿No sale por número? Búscala por ubicación</label>
            <input name="ubicacion" value="{{ request('ubicacion') }}" placeholder="Pega la liga de Google Maps del inmueble o las coordenadas (19.3889, -99.1624)"></div>
        <button class="btn btn-primary" type="submit">Ver predios cerca</button>
    </form>
    <p class="ayuda" style="margin-top:.5rem">Hay casas que en SEDUVI están <strong>sin número</strong>, con otro número o registradas por la calle de la esquina. Por ubicación salen los lotes a ~150 m, el más cercano primero. Cuando encuentres el correcto, anótale en Notas cómo se conoce (ej. "se conoce como el 1008") y la próxima vez saldrá buscando ese número.</p>
    @if($ubicacionError)<p class="aviso" style="margin:.6rem 0 0">{{ $ubicacionError }}</p>@endif
    @if($cercanos !== null)
        @if(! $cercanos)
            <p class="ayuda" style="margin-top:.6rem">No hay lotes de SEDUVI a 150 m de ese punto. ¿Seguro que está en Benito Juárez?</p>
        @else
        <table style="margin-top:.75rem">
            <thead><tr><th>Distancia</th><th>Dirección en SEDUVI</th><th>Zonif.</th><th class="num">Terreno</th><th class="num">Deptos</th><th class="num">Construido hoy</th><th class="num">×</th><th>Ver</th><th>Estado y notas</th></tr></thead>
            <tbody>
            @foreach($cercanos as [$p, $dist])
                @include('prospeccion-predios._fila', ['p' => $p, 'dist' => $dist])
            @endforeach
            </tbody>
        </table>
        @endif
    @endif
</details>

@if($total === 0)
    <div class="card empty">La lista está vacía. En el servidor corre <code>php artisan predios:prospectos</code> (tarda unos segundos).</div>
@else
{{-- 🎯 Campaña piloto (2026-12-30): pocas colonias juntas, la carta que le toca a cada predio y el siguiente lote --}}
<div class="card" style="padding:.9rem 1.1rem;border-color:#bfdbfe">
    <div style="display:flex;gap:.5rem;align-items:baseline;flex-wrap:wrap;margin-bottom:.4rem">
        <strong style="font-size:.9rem">🎯 Campaña piloto</strong>
        <span style="font-size:.8rem;color:var(--text-muted)">{{ collect($piloto['colonias'])->map(fn ($c) => mb_convert_case(mb_strtolower($c), MB_CASE_TITLE))->implode(' · ') }}</span>
        <details style="font-size:.78rem;margin-left:auto"><summary style="cursor:pointer;color:var(--primary)">Cambiar colonias</summary>
            <form method="POST" action="{{ route('prospeccion-predios.piloto.colonias') }}" style="margin:.4rem 0 0">@csrf
                <select name="colonias[]" multiple size="8" style="min-width:260px;border:1px solid var(--border);border-radius:8px;font-size:.8rem">
                    @foreach($colonias as $col)<option value="{{ $col }}" @selected(in_array($col, $piloto['colonias'], true))>{{ $col }}</option>@endforeach
                </select>
                <div><button class="btn btn-sm btn-outline" style="margin-top:.3rem">Guardar</button> <span style="color:var(--text-muted)">Cmd/Ctrl + clic para varias</span></div>
            </form>
        </details>
    </div>
    <div style="font-size:.8rem;color:#374151;margin-bottom:.6rem">
        {{ number_format($piloto['predios']) }} predios · {{ number_format($piloto['con_carta']) }} con carta · {{ $piloto['respondieron'] }} respondieron ·
        @if($piloto['constructoras_con_criterios'])
            carta de constructora solo si alguna de tus <strong>{{ $piloto['constructoras_con_criterios'] }} constructoras</strong> lo compraría según sus criterios
        @else
            <span style="color:#92400e">⚠ ninguna constructora tiene criterios capturados: se usa la regla general (6+ departamentos y el doble de lo construido)</span>
        @endif
    </div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
        @foreach(['constructora' => '🏗️ Constructora', 'residencia' => '🏠 Casa como residencia'] as $t => $et)
        <form method="POST" action="{{ route('prospeccion-predios.piloto.lote') }}" style="display:flex;gap:.35rem;align-items:center;margin:0;border:1px solid var(--border);border-radius:10px;padding:.35rem .5rem">
            @csrf <input type="hidden" name="tipo" value="{{ $t }}">
            <span style="font-size:.8rem;font-weight:600">{{ $et }}</span>
            <select name="n" style="border:1px solid var(--border);border-radius:8px;padding:.25rem .4rem;font-size:.78rem">
                <option value="1">Carta 1 · siguientes {{ \App\Support\CampanaPiloto::LOTE }} nuevos</option>
                @foreach($piloto['listos'][$t] as $i => $cuantos)<option value="{{ $i }}" @disabled(! $cuantos)>Carta {{ $i }} · {{ $cuantos }} listos</option>@endforeach
            </select>
            <button class="btn btn-sm btn-primary">Generar lote</button>
            <a href="{{ route('prospeccion-predios.index', ['campana' => 1, 'sugerida' => $t, 'cartas' => 'sin']) }}" style="font-size:.75rem;color:var(--primary);white-space:nowrap" title="Revisa y descarta antes de generar">Ver en la lista →</a>
        </form>
        @endforeach
    </div>
    <span class="ayuda" style="margin:.4rem 0 0;display:block">El lote se marca «En campaña» al generarlo. La carta 1 de constructora lleva su Ficha de su predio (2 hojas por predio). Las siguientes salen 3–4 semanas después y solo a quien no respondió.</span>
</div>

@php
    $C = \App\Http\Controllers\ProspeccionPredioController::class;
    $selCol = (array) request('colonia', []);
    $selNiv = array_map('strval', (array) request('niveles', []));
    $selUso = (array) request('uso', []);
    // Filtros activos como píldoras que se quitan con ×
    $sin = fn (string $k, $v = null) => route('prospeccion-predios.index', collect(request()->except('page'))
        ->map(fn ($x, $kk) => $kk === $k ? (is_array($x) && $v !== null ? array_values(array_diff($x, [$v])) : null) : $x)->filter(fn ($x) => $x !== null && $x !== [] && $x !== '')->all());
    $activos = [];
    if (request()->boolean('campana')) $activos[] = ['🎯 Campaña', $sin('campana')];
    foreach ($selCol as $c) $activos[] = [mb_convert_case(mb_strtolower($c), MB_CASE_TITLE), $sin('colonia', $c)];
    foreach ($selNiv as $n) $activos[] = [$n === '7' ? '7+ niveles' : $n . ' niveles', $sin('niveles', $n)];
    foreach ($selUso as $u) $activos[] = [$C::USOS[$u] ?? $u, $sin('uso', $u)];
    foreach (['sugerida' => ['constructora' => 'Sugerida: constructora', 'residencia' => 'Sugerida: casa'], 'cartas' => ['sin' => 'Sin carta', 'con' => 'Con carta, sin respuesta', 'respondio' => 'Respondieron']] as $k => $ops)
        if (isset($ops[request($k)])) $activos[] = [$ops[request($k)], $sin($k)];
    foreach (['calle' => 'Calle', 'numero' => 'Núm.', 'terreno_min' => 'Terreno ≥', 'terreno_max' => 'Terreno ≤', 'viviendas_min' => 'Deptos ≥', 'multiplo_min' => '× ≥', 'anio_max' => 'Antes de', 'niveles_min' => 'Niveles ≥'] as $k => $l)
        if (request()->filled($k)) $activos[] = [$l . ' ' . request($k), $sin($k)];
    if (request()->boolean('un_dueno')) $activos[] = ['Un solo dueño', $sin('un_dueno')];
    if (request()->filled('estado')) $activos[] = [\App\Models\PredioProspecto::ESTADOS[request('estado')] ?? request('estado'), $sin('estado')];
    $atajo = fn (array $q) => route('prospeccion-predios.index', $q);
@endphp
<div class="card filtros">
    {{-- Atajos: lo que más se usa, de un clic --}}
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.7rem">
        <a class="chip" href="{{ $atajo(['campana' => 1, 'sugerida' => 'constructora', 'cartas' => 'sin']) }}">🎯 Campaña · para constructora, sin carta</a>
        <a class="chip" href="{{ $atajo(['campana' => 1, 'sugerida' => 'residencia', 'cartas' => 'sin']) }}">🎯 Campaña · casas, sin carta</a>
        <a class="chip" href="{{ $atajo(['campana' => 1, 'niveles' => ['4', '5', '6', '7'], 'uso' => ['H', 'HM'], 'un_dueno' => 1]) }}">🎯 Campaña · H4 a H6+, un dueño</a>
        <a class="chip" href="{{ $atajo(['campana' => 1, 'cartas' => 'con']) }}">✉ Con carta, sin respuesta</a>
        <a class="chip" href="{{ $atajo(['cartas' => 'respondio']) }}">💬 Respondieron</a>
    </div>
    <form class="filter-form" method="GET" id="filtros">
        <input type="hidden" name="orden" value="{{ request('orden') }}">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.8rem 1.2rem;width:100%">
            <fieldset class="grupo"><legend>Dónde</legend>
                <label class="toggle"><input type="checkbox" name="campana" value="1" @checked(request()->boolean('campana'))> 🎯 Solo colonias de la campaña</label>
                <div class="ff"><label>Colonias <span class="mini">(Cmd/Ctrl + clic para varias)</span></label>
                    <select name="colonia[]" multiple size="4">
                        @foreach($colonias as $c)<option value="{{ $c }}" @selected(in_array($c, $selCol, true))>{{ $c }}</option>@endforeach
                    </select></div>
                <div style="display:flex;gap:.5rem">
                    <div class="ff" style="flex:2"><label>Calle</label><input name="calle" value="{{ request('calle') }}" placeholder="Ej. Pilares"></div>
                    <div class="ff" style="flex:1"><label>Número</label><input name="numero" value="{{ request('numero') }}" placeholder="1008"></div>
                </div>
            </fieldset>
            <fieldset class="grupo"><legend>Qué permite construir</legend>
                <div class="ff"><label>Niveles (zonificación)</label>
                    <div class="chips">@foreach(['3' => 'H3', '4' => 'H4', '5' => 'H5', '6' => 'H6', '7' => '7+'] as $v => $l)<label class="chip-sel"><input type="checkbox" name="niveles[]" value="{{ $v }}" @checked(in_array($v, $selNiv, true))><span>{{ $l }}</span></label>@endforeach</div></div>
                <div class="ff"><label>Uso</label>
                    <div class="chips">@foreach($C::USOS as $v => $l)<label class="chip-sel" title="{{ $l }}"><input type="checkbox" name="uso[]" value="{{ $v }}" @checked(in_array($v, $selUso, true))><span>{{ $v }} · {{ $l }}</span></label>@endforeach</div></div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <div class="ff"><label>Terreno m²</label><div style="display:flex;gap:.25rem"><input type="number" name="terreno_min" value="{{ request('terreno_min') }}" placeholder="mín." style="width:80px"><input type="number" name="terreno_max" value="{{ request('terreno_max') }}" placeholder="máx." style="width:80px"></div></div>
                    <div class="ff"><label>Deptos mín.</label><input type="number" name="viviendas_min" value="{{ request('viviendas_min') }}" style="width:70px"></div>
                    <div class="ff"><label>× construido mín.</label><input type="number" step="0.1" name="multiplo_min" value="{{ request('multiplo_min') }}" style="width:70px"></div>
                </div>
            </fieldset>
            <fieldset class="grupo"><legend>En qué va</legend>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <div class="ff"><label>Carta sugerida</label>
                        <select name="sugerida"><option value="">Cualquiera</option><option value="constructora" @selected(request('sugerida') === 'constructora')>Para constructora</option><option value="residencia" @selected(request('sugerida') === 'residencia')>Casa como residencia</option></select></div>
                    <div class="ff"><label>Cartas</label>
                        <select name="cartas"><option value="">Todas</option><option value="sin" @selected(request('cartas') === 'sin')>Sin carta</option><option value="con" @selected(request('cartas') === 'con')>Con carta, sin respuesta</option><option value="respondio" @selected(request('cartas') === 'respondio')>Respondieron</option></select></div>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <div class="ff"><label>Estado</label>
                        <select name="estado"><option value="">Activos (sin descartados)</option>
                            @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>@endforeach
                        </select></div>
                    <div class="ff"><label>Construida antes de</label><input type="number" name="anio_max" value="{{ request('anio_max') }}" placeholder="1985" style="width:80px"></div>
                </div>
                <label class="toggle"><input type="checkbox" name="un_dueno" value="1" @checked(request()->boolean('un_dueno'))> Un solo dueño (sin condominio)</label>
            </fieldset>
        </div>
        <details style="width:100%;margin-top:.4rem" @if(request()->hasAny(['ref', 'cuenta', 'niveles_min'])) open @endif>
            <summary style="cursor:pointer;font-size:.78rem;color:var(--text-muted)">Buscar por referencia de carta o cuenta catastral</summary>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.4rem">
                <div class="ff"><label>Referencia de la carta</label><input name="ref" value="{{ request('ref') }}" placeholder="Ej. MSC-59740A"></div>
                <div class="ff"><label>Cuenta catastral</label><input name="cuenta" value="{{ request('cuenta') }}" placeholder="012-345-06 o 012-345 (manzana)"></div>
                <div class="ff"><label>Niveles mín.</label><input type="number" name="niveles_min" value="{{ request('niveles_min') }}" style="width:70px"></div>
            </div>
        </details>
        <div style="display:flex;gap:.5rem;align-items:center;width:100%;margin-top:.5rem;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Buscar</button>
            <a class="btn" href="{{ route('prospeccion-predios.index') }}">Limpiar</a>
            <label style="font-size:.8rem;margin-left:auto">Ordenar por
                <select onchange="document.querySelector('#filtros [name=orden]').value=this.value;document.getElementById('filtros').submit()" style="border:1px solid var(--border);border-radius:8px;padding:.3rem .4rem;font-size:.8rem">
                    @foreach($C::ORDENES as $k => [$l])<option value="{{ $k }}" @selected((request('orden') ?: 'puntaje') === $k)>{{ $l }}</option>@endforeach
                </select></label>
        </div>
    </form>
    @if($activos)
    <div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.6rem;align-items:center">
        <span style="font-size:.75rem;color:var(--text-muted)">{{ number_format($prospectos->total()) }} predios ·</span>
        @foreach($activos as [$l, $url])<a class="chip on" href="{{ $url }}" title="Quitar">{{ $l }} ×</a>@endforeach
    </div>
    @endif
</div>

<div class="card filtros" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
    <form method="POST" action="{{ route('prospeccion-predios.cartas') }}" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin:0">
        @csrf
        @foreach(request()->except(['page', 'orden', 'ubicacion', 'ref']) as $k => $v)
            @foreach((array) $v as $vv)<input type="hidden" name="{{ is_array($v) ? $k . '[]' : $k }}" value="{{ $vv }}">@endforeach
        @endforeach
        <strong style="font-size:.85rem">📄 Cartas con este filtro</strong>
        <select name="carta" style="border:1px solid var(--border);border-radius:8px;padding:.4rem .5rem;font-size:.82rem">
            <optgroup label="Para constructora (valor como terreno)">
            @foreach(\App\Models\PredioProspecto::CARTAS as $k => $v)
                <option value="{{ $k }}">{{ $v }}@if($k > 1) ({{ $embudo['listas'][$k] ?? 0 }} listos)@endif</option>
            @endforeach
            </optgroup>
            <optgroup label="Casa como residencia">
            @foreach(\App\Support\CartasPropietario::CARTAS['residencia'] as $k => $v)
                <option value="r{{ $k }}">Casa · {{ $v }}@if($k > 1) ({{ $embudo['listas_residencia'][$k] ?? 0 }} listos)@endif</option>
            @endforeach
            </optgroup>
        </select>
        <select name="cuantas" style="border:1px solid var(--border);border-radius:8px;padding:.4rem .5rem;font-size:.82rem">
            <option value="25">25 mejores</option><option value="50" selected>50 mejores</option><option value="100">100 mejores</option>
        </select>
        <label style="font-size:.8rem;display:flex;gap:.3rem;align-items:center"><input type="checkbox" name="marcar" value="1" checked> marcarlas "En campaña"</label>
        <button class="btn btn-primary" type="submit">Generar PDF</button>
    </form>
    <span class="ayuda" style="margin:0">Del filtro actual, mejor puntaje primero. <strong>Carta 1</strong>: solo los "Nuevo" (no reenvía). <strong>Cartas 2–4</strong>: solo a quien recibió la anterior hace 3+ semanas (la 4, 4 semanas) y no ha respondido. Excluye condominios y predios de menos de 2 deptos. <strong>Casa como residencia</strong>: casas de un dueño con construcción; QR a la calculadora con sus m². A una casa en particular le eliges la carta desde su fila. Para departamentos: <a href="{{ route('prospeccion-predios.departamentos') }}">🏢 Cartas a departamentos</a>. Tarda ~1 min por cada 50. Método completo: <a href="{{ route('help.article', 'captar-exclusivas-por-carta') }}">Captar exclusivas por carta</a>.</span>
</div>

{{-- Embudo de cartas (2026-12-09): dónde se cae la captación y qué carta funciona --}}
@php $e = $embudo; $pct = fn ($a, $b) => $b ? round($a * 100 / $b) . '%' : '—'; @endphp
<div class="card" style="padding:.9rem 1.1rem">
    <strong style="font-size:.85rem">📈 Embudo de cartas</strong>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;font-size:.8rem">
        @foreach([['Recibieron carta', $e['con_carta'], null], ['Respondieron', $e['respondieron'], $e['con_carta']], ['Visita', $e['visita'], $e['respondieron']], ['Entrega', $e['entrega'], $e['visita']], ['Firmaron', $e['captado'], $e['entrega']]] as [$lbl, $v, $base])
            <span class="chip">{{ $lbl }}: <strong>{{ number_format($v) }}</strong>@if($base !== null) <span style="color:var(--text-muted)">({{ $pct($v, $base) }})</span>@endif</span>
            @if(! $loop->last)<span style="align-self:center;color:var(--text-muted)">→</span>@endif
        @endforeach
    </div>
    @if($e['por_tipo']->count())
    <div style="margin-top:.45rem;font-size:.75rem;color:var(--text-muted)">Por tipo:
        @foreach($e['por_tipo'] as $t => $x) {{ $t === 'residencia' ? 'casa como residencia' : 'constructora' }}: <strong>{{ $x->r }}</strong> respondieron de {{ $x->c }}@if(! $loop->last) · @endif @endforeach
    </div>
    @endif
    @if($e['con_carta'])
    <div style="margin-top:.45rem;font-size:.75rem;color:var(--text-muted)">
        Respondieron tras…
        @foreach([1, 2, 3, 4] as $i)
            @if(($e['enviadas_por_carta'][$i] ?? 0) > 0)
                carta {{ $i }}: <strong>{{ $e['por_carta'][$i] ?? 0 }}</strong> de {{ $e['enviadas_por_carta'][$i] }}@if(! $loop->last) · @endif
            @endif
        @endforeach
    </div>
    @endif
</div>

@if($cercanos === null)
@if($vecinos !== null)
    <div class="aviso">
        <strong>No está el {{ request('numero') }} en esa calle dentro de SEDUVI.</strong>
        @if($vecinos)
            Números registrados más cercanos:
            @foreach($vecinos as $v)
                <a href="{{ route('prospeccion-predios.index', ['calle' => request('calle'), 'numero' => $v->numero]) }}" style="font-weight:600;margin-left:.4rem">{{ $v->numero }}</a>@if($v->terreno) <span style="font-size:.75rem">({{ number_format($v->terreno) }} m²)</span>@endif
            @endforeach
            . Puede estar sin número, con otro número o registrado por la calle de la esquina: búscalo por ubicación (arriba).
        @else
            Búscalo por ubicación (arriba): puede estar sin número o registrado por otra calle.
        @endif
    </div>
@endif

<div class="chips">
    <span class="chip"><strong>{{ number_format($prospectos->total()) }}</strong> predios con este filtro</span>
    @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)
        @if(($porEstado[$k] ?? 0) > 0)<span class="chip">{{ $v }}: <strong>{{ number_format($porEstado[$k]) }}</strong></span>@endif
    @endforeach
</div>

<div class="card" style="overflow-x:auto">
    @if($prospectos->isEmpty())
        <div class="empty">Ningún predio con estos filtros.</div>
    @else
    <table>
        @php
            $ord = request('orden') ?: 'puntaje';
            $th = fn (string $k, string $l) => '<a href="' . e(route('prospeccion-predios.index', array_merge(request()->except('page'), ['orden' => $k]))) . '" class="' . ($ord === $k ? 'activo' : '') . '" title="Ordenar: ' . e(\App\Http\Controllers\ProspeccionPredioController::ORDENES[$k][0]) . '">' . e($l) . ($ord === $k ? ' ↓' : '') . '</a>';
        @endphp
        <thead><tr>
            <th>{!! $th('puntaje', 'Pts') !!}</th><th>Dirección</th><th>{!! $th('niveles', 'Zonif.') !!}</th><th class="num">{!! $th('terreno', 'Terreno') !!}</th><th class="num">{!! $th('viviendas', 'Deptos') !!}</th>
            <th class="num">{!! $th('construido', 'Construido hoy') !!}</th><th class="num">{!! $th('multiplo', '×') !!}</th><th>Ver</th><th>Estado y notas</th>
        </tr></thead>
        <tbody>
        @foreach($prospectos as $p)
            @include('prospeccion-predios._fila', ['p' => $p, 'dist' => null])
        @endforeach
        </tbody>
    </table>
    @endif
</div>
<div style="margin-top:1rem">{{ $prospectos->links() }}</div>
@endif
@endif
{{-- 🚫 Descartar sin recargar: la fila se va y queda un «Deshacer» unos segundos --}}
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-descartar]');
    if (!b) return;
    var fila = b.closest('tr'), token = document.querySelector('meta[name="csrf-token"]').content;
    b.disabled = true;
    fetch(b.dataset.descartar, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ motivo: b.dataset.motivo }) })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (j) {
            var celdas = fila.children.length, url = b.dataset.descartar.replace(/\/descartar$/, '/recuperar');
            fila.innerHTML = '<td colspan="' + celdas + '" style="font-size:.8rem;color:#6b7280;background:#fef2f2">🚫 Descartado (' + j.motivo + '). '
                + '<a href="#" data-recuperar="' + url + '" style="color:#2563eb;font-weight:600">Deshacer</a></td>';
            setTimeout(function () { if (fila.querySelector('[data-recuperar]')) fila.remove(); }, 8000);
        })
        .catch(function () { b.disabled = false; alert('No se pudo descartar. Recarga la página e inténtalo otra vez.'); });
});
document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-recuperar]');
    if (!a) return;
    e.preventDefault();
    fetch(a.dataset.recuperar, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } })
        .then(function () { location.reload(); });
});
</script>
@endsection
