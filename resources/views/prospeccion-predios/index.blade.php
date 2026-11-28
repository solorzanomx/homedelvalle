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
</style>

<div class="page-header">
    <div>
        <h1 style="margin:0;font-size:1.35rem;font-weight:800">🎯 Prospección de predios</h1>
        <p class="ayuda">Predios de Benito Juárez con potencial para constructora (SEDUVI + catastro). Para salir a buscarlos: carta, volante o visita.
            @if($actualizado) Calculado {{ \Illuminate\Support\Carbon::parse($actualizado)->format('d/m/Y') }}. @endif</p>
    </div>
    <div style="display:flex;gap:.5rem">
        <a class="btn btn-green" href="{{ route('prospeccion-predios.index', \App\Http\Controllers\ProspeccionPredioController::IDEAL) }}">⭐ Ideal para constructora</a>
        <a class="btn" href="{{ route('prospeccion-predios.export', request()->query()) }}">⬇ Exportar CSV</a>
    </div>
</div>

@if($total === 0)
    <div class="card empty">La lista está vacía. En el servidor corre <code>php artisan predios:prospectos</code> (tarda unos segundos).</div>
@else
<div class="card filtros">
    <form class="filter-form" method="GET">
        <div class="ff"><label>Colonia</label>
            <select name="colonia"><option value="">Todas</option>
                @foreach($colonias as $c)<option value="{{ $c }}" @selected(request('colonia') === $c)>{{ $c }}</option>@endforeach
            </select></div>
        <div class="ff"><label>Calle</label><input name="calle" value="{{ request('calle') }}" placeholder="Ej. Pilares"></div>
        <div class="ff"><label>Niveles mín.</label><input type="number" name="niveles_min" value="{{ request('niveles_min') }}" style="min-width:80px"></div>
        <div class="ff"><label>Terreno mín. m²</label><input type="number" name="terreno_min" value="{{ request('terreno_min') }}" style="min-width:90px"></div>
        <div class="ff"><label>Terreno máx. m²</label><input type="number" name="terreno_max" value="{{ request('terreno_max') }}" style="min-width:90px"></div>
        <div class="ff"><label>Veces lo construido mín.</label><input type="number" step="0.1" name="multiplo_min" value="{{ request('multiplo_min') }}" style="min-width:80px"></div>
        <div class="ff"><label>Construida antes de</label><input type="number" name="anio_max" value="{{ request('anio_max') }}" placeholder="1985" style="min-width:80px"></div>
        <div class="ff"><label>Estado</label>
            <select name="estado"><option value="">Activos (sin descartados)</option>
                @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <label style="display:flex;align-items:center;gap:.35rem;font-size:.8rem;padding-bottom:.45rem"><input type="checkbox" name="un_dueno" value="1" @checked(request()->boolean('un_dueno'))> Un solo dueño</label>
        <button class="btn btn-primary" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('prospeccion-predios.index') }}">Limpiar</a>
    </form>
</div>

<div class="card filtros" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
    <form method="POST" action="{{ route('prospeccion-predios.cartas') }}" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin:0">
        @csrf
        @foreach(request()->only(['colonia','calle','niveles_min','terreno_min','terreno_max','multiplo_min','anio_max','un_dueno','nivel','estado']) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <strong style="font-size:.85rem">📄 Cartas "Al propietario"</strong>
        <select name="cuantas" style="border:1px solid var(--border);border-radius:8px;padding:.4rem .5rem;font-size:.82rem">
            <option value="25">25 mejores</option><option value="50" selected>50 mejores</option><option value="100">100 mejores</option>
        </select>
        <label style="font-size:.8rem;display:flex;gap:.3rem;align-items:center"><input type="checkbox" name="marcar" value="1" checked> marcarlas "En campaña"</label>
        <button class="btn btn-primary" type="submit">Generar PDF</button>
    </form>
    <span class="ayuda" style="margin:0">Del filtro actual, mejor puntaje primero. Sin filtro de estado solo toma los "Nuevo" (no reenvía). Excluye condominios y predios de menos de 2 deptos. Tarda ~1 min por cada 50.</span>
</div>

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
        <thead><tr>
            <th>Pts</th><th>Dirección</th><th>Zonif.</th><th class="num">Terreno</th><th class="num">Deptos</th>
            <th class="num">Construido hoy</th><th class="num">×</th><th>Ver</th><th>Estado</th>
        </tr></thead>
        <tbody>
        @foreach($prospectos as $p)
            <tr>
                <td><span class="pts {{ $p->puntaje >= 80 ? 'pts-a' : ($p->puntaje >= 60 ? 'pts-b' : 'pts-c') }}" title="Deptos (40) + veces lo construido (25) + antigüedad (15) + un solo dueño (20)">{{ $p->puntaje }}</span></td>
                <td><strong>{{ $p->calle }} {{ $p->numero }}</strong><br><span style="font-size:.75rem;color:var(--text-muted)">{{ $p->colonia }}@if($p->cuentas > 1) · condominio ({{ $p->cuentas }} cuentas)@elseif($p->cuentas === null) · sin dato de catastro @endif</span></td>
                <td>{{ $p->clave ?? '—' }}</td>
                <td class="num">{{ $p->terreno ? number_format($p->terreno) . ' m²' : '—' }}</td>
                <td class="num">{{ $p->viviendas ?? '—' }}</td>
                <td class="num">{{ $p->existente ? number_format($p->existente) . ' m²' : '—' }}@if($p->anio)<br><span style="font-size:.72rem;color:var(--text-muted)">{{ $p->anio }}</span>@endif</td>
                <td class="num">{{ $p->multiplo ? $p->multiplo . '×' : '—' }}</td>
                <td class="links">
                    <a href="{{ route('catastro-bj.index', ['dir_calle' => $p->calle, 'dir_numero' => $p->numero, 'dir_colonia' => $p->colonia]) }}" target="_blank">Ficha</a>
                    @if($p->mapa_url)<a href="{{ $p->mapa_url }}" target="_blank" rel="noopener">Mapa</a>@endif
                    @if($p->liga_seduvi)<a href="{{ $p->liga_seduvi }}" target="_blank" rel="noopener">SEDUVI</a>@endif
                    @if($p->apareceEnCarta())<a href="{{ route('prospeccion-predios.carta', $p) }}" target="_blank">Carta</a>@endif
                </td>
                <td>
                    <form class="estado-form" method="POST" action="{{ route('prospeccion-predios.update', $p) }}">
                        @csrf @method('PATCH')
                        <select name="estado" onchange="this.form.submit()">
                            @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($p->estado === $k)>{{ $v }}</option>@endforeach
                        </select>
                        <input type="hidden" name="notas" value="{{ $p->notas }}">
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
<div style="margin-top:1rem">{{ $prospectos->links() }}</div>
@endif
@endsection
