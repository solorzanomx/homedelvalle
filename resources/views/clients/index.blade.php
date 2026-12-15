@extends('layouts.app-sidebar')
@section('title', 'Clientes')

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una; anidarla descartaba
     la primera regla (docs/funcionalidades/ficha-cliente-resumen.md). --}}
/* ===== VIEW TOGGLE ===== */
.view-toggle { display: flex; gap: 2px; background: var(--bg); border-radius: var(--radius); padding: 3px; }
.view-toggle .vt-btn {
    padding: 0.35rem 0.6rem; border: none; background: none; cursor: pointer; border-radius: 6px;
    font-size: 14px; color: var(--text-muted); transition: all 0.15s; line-height: 1;
}
.view-toggle .vt-btn.active { background: var(--card); color: var(--text); box-shadow: 0 1px 3px rgba(0,0,0,0.08); }

/* ===== PÍLDORAS (tipo de cliente / sin contacto) ===== */
.temp-pills { display: flex; gap: 0.5rem; margin-bottom: 0.75rem; overflow-x: auto; padding-bottom: 2px; }
.temp-pill {
    display: flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.9rem; border-radius: 20px;
    font-size: 0.78rem; font-weight: 500; border: 1px solid var(--border); background: var(--card);
    color: var(--text-muted); text-decoration: none; white-space: nowrap; transition: all 0.15s;
}
.temp-pill:hover { border-color: var(--primary); color: var(--text); }
.temp-pill.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.temp-pill .pill-count { font-size: 0.7rem; background: rgba(0,0,0,0.08); padding: 1px 6px; border-radius: 10px; }
.temp-pill.active .pill-count { background: rgba(255,255,255,0.25); }
.pills-sub { display: flex; gap: .4rem; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; font-size: .75rem; color: var(--text-muted); }
.pill-sm { padding: .25rem .65rem; border-radius: 14px; border: 1px solid var(--border); background: var(--card); color: var(--text-muted); text-decoration: none; font-size: .74rem; }
.pill-sm:hover { border-color: #dc2626; color: #dc2626; }
.pill-sm.active { background: #dc2626; border-color: #dc2626; color: #fff; }

/* ===== FILTER BAR ===== */
.filter-bar {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    margin-bottom: 1.25rem; overflow: hidden;
}
.filter-bar-toggle {
    display: flex; align-items: center; gap: 0.5rem; padding: 0.7rem 1.25rem; cursor: pointer;
    font-size: 0.82rem; font-weight: 500; color: var(--text-muted); user-select: none;
}
.filter-bar-toggle:hover { color: var(--text); }
.filter-bar-body { padding: 0 1.25rem 1rem; display: none; }
.filter-bar-body.show { display: block; }
.filter-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 0.75rem; align-items: end; }
.filter-actions { display: flex; gap: 0.5rem; margin-top: 0.75rem; }

/* ===== CLIENT CARDS ===== */
.client-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
@media (max-width: 1200px) { .client-cards { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px) { .client-cards { grid-template-columns: 1fr; } }
.cli-card {
    background: var(--card); border: 1px solid var(--border); border-radius: 10px;
    overflow: hidden; transition: box-shadow 0.2s, transform 0.15s; cursor: pointer; display: flex; flex-direction: column;
}
.cli-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.08); transform: translateY(-1px); }
.cli-card-temp { height: 3px; }
.temp-hot { background: #ef4444; } .temp-warm { background: #f59e0b; } .temp-cold { background: #3b82f6; } .temp-none { background: var(--border); }
.cli-card-body { padding: 1rem; flex: 1; }
.cli-card-top { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.7rem; }
.cli-avatar {
    width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0; overflow: hidden;
    background: var(--primary); display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 600; font-size: 0.9rem;
}
.cli-avatar img { width: 100%; height: 100%; object-fit: cover; }
.cli-name { font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cli-email { font-size: 0.76rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cli-card-rows { display: grid; gap: .3rem; font-size: .78rem; }
.cli-card-row { display: flex; justify-content: space-between; gap: .5rem; }
.cli-card-row .k { color: var(--text-muted); flex-shrink: 0; }
.cli-card-row .v { text-align: right; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }
.cli-card-actions { display: flex; gap: 0.4rem; padding: 0.6rem 1rem; border-top: 1px solid var(--border); }
.cli-card-actions .btn { flex: 1; justify-content: center; font-size: 0.78rem; padding: 0.35rem 0.5rem; }
.btn-whatsapp { color: #25d366 !important; border-color: #25d366 !important; }

/* ===== TABLE ===== */
.tbl-avatar {
    width: 32px; height: 32px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.75rem; color: #fff;
}
.tbl-avatar img { width: 100%; height: 100%; object-fit: cover; }
.tbl-sub { font-size: .74rem; color: var(--text-muted); }
.etapa-chip { font-size: .7rem; font-weight: 600; padding: 1px 8px; border: 1px solid; border-radius: 10px; white-space: nowrap; }
.uc-ok { color: #15803d; } .uc-atento { color: #b45309; } .uc-frio { color: #dc2626; }

/* ===== FAB ===== */
.cli-fab {
    display: none; position: fixed; bottom: 80px; right: 16px; z-index: 91;
    width: 52px; height: 52px; border-radius: 50%; border: none;
    background: var(--primary); color: #fff; font-size: 26px; font-weight: 300;
    box-shadow: 0 4px 14px rgba(102,126,234,0.4);
    align-items: center; justify-content: center; cursor: pointer; text-decoration: none;
}
@media (max-width: 768px) {
    .cli-fab { display: flex; }
    .filter-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 480px) { .filter-grid { grid-template-columns: 1fr; } }
@endsection

@section('content')
@php
    // Resumen por cliente (qué es, trato, último contacto, próxima acción): App\Support\ClienteResumen::paraLista
    $R = \App\Support\ClienteResumen::class;
    $tempLabels = ['caliente' => 'Caliente', 'tibio' => 'Tibio', 'frio' => 'Frío'];
    $tempColors = ['caliente' => 'hot', 'tibio' => 'warm', 'frio' => 'cold'];
    $tipoPills = ['' => 'Todos', 'venta' => 'Venden', 'compra' => 'Compran', 'renta_propietario' => 'Rentan su inmueble', 'renta_inquilino' => 'Buscan rentar', 'tercero' => 'Obligados y co-arrendatarios'];
    $filtrosAvanzados = ['search','property_type','broker_id','assigned_user_id','marketing_channel_id','priority','lead_temperature','budget_min','budget_max'];
    $hayFiltros = request()->hasAny($filtrosAvanzados);
    $sinContacto = (int) request('sin_contacto');
@endphp

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15): mismos filtros y conteos. --}}
@php
    $chipUrl = fn ($extra, $quitar) => route('clients.index', array_merge(request()->except(array_merge($quitar, ['page'])), $extra));
@endphp
<x-ui.franja titulo="Clientes" :sub="$clients->total() . ' ' . ($clients->total() !== 1 ? 'clientes' : 'cliente') . ($sinContacto ? ' sin contacto en ' . $sinContacto . '+ días' : '') . ' · ¿a quién vuelvo a buscar?'">
    <x-slot:derecha>
        <div style="display:flex;gap:.4rem;align-items:center">
            <div class="view-toggle ui-vt">
                <button type="button" class="vt-btn" id="btnCards" onclick="setView('cards')" title="Tarjetas">▦ Tarjetas</button>
                <button type="button" class="vt-btn" id="btnList" onclick="setView('list')" title="Lista">☰ Lista</button>
            </div>
            <a href="{{ route('clients.create') }}" class="ui-pildora" style="font-size:.8rem;padding:.4rem .9rem;background:var(--ui-acento);color:#fff;text-decoration:none">+ Nuevo</a>
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.6rem">
        @foreach(['venta' => 'Venden', 'compra' => 'Compran', 'renta_propietario' => 'Rentan su inmueble', 'renta_inquilino' => 'Buscan rentar'] as $t => $lbl)
            <x-ui.cifra :etiqueta="$lbl" :valor="$conteoTipos[$t] ?? 0" :color="(string) request('tipo') === $t ? '#93c5fd' : '#fff'" :href="$chipUrl(['tipo' => $t], ['tipo'])" />
        @endforeach
    </div>
</x-ui.franja>

{{-- Qué es el cliente --}}
<div class="ui-chips">
    @foreach($tipoPills as $t => $lbl)
        <a href="{{ $chipUrl($t ? ['tipo' => $t] : [], ['tipo']) }}" class="ui-chip {{ (string) request('tipo') === $t ? 'activo' : '' }}">{{ $lbl }} <span class="n">{{ $conteoTipos[$t] ?? 0 }}</span></a>
    @endforeach
</div>

{{-- A quién hay que volver a buscar --}}
<div class="ui-chips" style="align-items:center">
    <span style="font-size:.78rem;color:var(--ui-tenue);font-weight:600">Sin contacto en:</span>
    @foreach([7, 15, 30, 60] as $d)
        <a href="{{ $chipUrl($sinContacto === $d ? [] : ['sin_contacto' => $d], ['sin_contacto']) }}" class="ui-chip {{ $sinContacto === $d ? 'activo' : '' }}" style="padding:.3rem .75rem;font-size:.76rem">{{ $d }}+ días</a>
    @endforeach
</div>

{{-- Filtros --}}
<details class="ui-tarjeta ui-ficha" style="margin-bottom:1rem;padding:.4rem 1.1rem" @if($hayFiltros) open @endif>
    <summary style="cursor:pointer;font-size:.84rem;font-weight:600;color:var(--ui-tenue-2);padding:.45rem 0">🔎 Filtros {{ $hayFiltros ? '(activos)' : '' }}</summary>
    <form method="GET" action="{{ route('clients.index') }}" style="padding:.4rem 0 .6rem">
        @if(request('tipo'))<input type="hidden" name="tipo" value="{{ request('tipo') }}">@endif
        @if($sinContacto)<input type="hidden" name="sin_contacto" value="{{ $sinContacto }}">@endif
        <div class="filter-grid">
            <div class="form-group" style="margin:0;"><label class="form-label">Buscar</label><input type="text" name="search" class="form-input" value="{{ request('search') }}" placeholder="Nombre, email, tel..."></div>
            <div class="form-group" style="margin:0;"><label class="form-label">Asignado a</label>
                <select name="assigned_user_id" class="form-select"><option value="">Todos</option><option value="ninguno" {{ request('assigned_user_id') === 'ninguno' ? 'selected' : '' }}>Sin asignar</option>@foreach($asignables as $u)<option value="{{ $u->id }}" {{ request('assigned_user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select>
            </div>
            <div class="form-group" style="margin:0;"><label class="form-label">Busca</label>
                <select name="property_type" class="form-select"><option value="">Todos</option>@foreach(['house'=>'Casa','apartment'=>'Departamento','condo'=>'Condominio','land'=>'Terreno'] as $v => $l)<option value="{{ $v }}" {{ request('property_type') === $v ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="form-group" style="margin:0;"><label class="form-label">Temperatura</label>
                <select name="lead_temperature" class="form-select"><option value="">Todas</option>@foreach($tempLabels as $v => $l)<option value="{{ $v }}" {{ request('lead_temperature') === $v ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="form-group" style="margin:0;"><label class="form-label">Prioridad</label>
                <select name="priority" class="form-select"><option value="">Todas</option>@foreach(['alta' => 'Alta', 'media' => 'Media', 'baja' => 'Baja'] as $v => $l)<option value="{{ $v }}" {{ request('priority') === $v ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="form-group" style="margin:0;"><label class="form-label">Canal</label>
                <select name="marketing_channel_id" class="form-select"><option value="">Todos</option>@foreach($channels as $ch)<option value="{{ $ch->id }}" {{ request('marketing_channel_id') == $ch->id ? 'selected' : '' }}>{{ $ch->name }}</option>@endforeach</select>
            </div>
            @if($brokers->count())
            <div class="form-group" style="margin:0;"><label class="form-label">Broker</label>
                <select name="broker_id" class="form-select"><option value="">Todos</option>@foreach($brokers as $b)<option value="{{ $b->id }}" {{ request('broker_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</select>
            </div>
            @endif
            <div class="form-group" style="margin:0;"><label class="form-label">Presupuesto desde</label><input type="number" name="budget_min" class="form-input" value="{{ request('budget_min') }}" placeholder="0"></div>
            <div class="form-group" style="margin:0;"><label class="form-label">Presupuesto hasta</label><input type="number" name="budget_max" class="form-input" value="{{ request('budget_max') }}" placeholder="Sin límite"></div>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary btn-sm">Aplicar</button>
            <a href="{{ route('clients.index') }}" class="btn btn-outline btn-sm">Limpiar</a>
        </div>
    </form>
</details>

{{-- ===== CARD VIEW ===== --}}
<div id="viewCards" class="ui-ficha" style="display:none;">
    @if($clients->count())
    <div class="client-cards">
        @foreach($clients as $client)
        @php $r = $resumenes[$client->id] ?? []; $uc = $r['ultimo_contacto'] ?? null; $px = $r['proxima'] ?? null; $tr = $r['trato'] ?? null; @endphp
        <div class="cli-card" onclick="window.location='{{ route('clients.show', $client) }}'">
            <div class="cli-card-temp temp-{{ $tempColors[$client->lead_temperature] ?? 'none' }}"></div>
            <div class="cli-card-body">
                <div class="cli-card-top">
                    <div class="cli-avatar" style="background: {{ $client->lead_temperature === 'caliente' ? '#ef4444' : ($client->lead_temperature === 'tibio' ? '#f59e0b' : 'var(--primary)') }};">
                        @if($client->photo)<img src="{{ asset('storage/' . $client->photo) }}" alt="">@else{{ strtoupper(substr($client->name, 0, 1)) }}@endif
                    </div>
                    <div style="overflow:hidden; flex:1;">
                        <div class="cli-name">{{ $client->name }}</div>
                        <div class="cli-email">{{ $r['que_es'] ?? '' }}</div>
                    </div>
                </div>
                <div class="cli-card-rows">
                    <div class="cli-card-row"><span class="k">Trato</span>
                        <span class="v">@if($tr){{ $tr['tipo'] }} · <span style="color:{{ $tr['color'] }};">{{ $tr['etapa'] }}</span>@else<span class="tbl-sub">Ninguno</span>@endif</span></div>
                    <div class="cli-card-row"><span class="k">Último contacto</span>
                        <span class="v">@if($uc)<span class="uc-{{ $uc['nivel'] }}">{{ $uc['texto'] }}</span>@else<span class="uc-frio">Nunca</span>@endif</span></div>
                    <div class="cli-card-row"><span class="k">Próximo</span>
                        <span class="v" @if($px && $px['alerta']) style="color:#dc2626;" @endif>{{ $px ? \Illuminate\Support\Str::limit($px['texto'], 30) : '—' }}</span></div>
                    <div class="cli-card-row"><span class="k">Responsable</span><span class="v">{{ $r['responsable'] ?? 'Sin asignar' }}</span></div>
                </div>
            </div>
            <div class="cli-card-actions" onclick="event.stopPropagation();">
                @if($client->whatsapp ?? $client->phone)
                    <a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($client->whatsapp ?? $client->phone) }}" target="_blank" class="btn btn-sm btn-outline btn-whatsapp">WhatsApp</a>
                @endif
                @if($client->phone)
                    <a href="tel:{{ $client->phone }}" class="btn btn-sm btn-outline">Llamar</a>
                @endif
                <a href="{{ route('clients.show', $client) }}" class="btn btn-sm btn-outline">Ver</a>
            </div>
        </div>
        @endforeach
    </div>
    @if($clients->hasPages())
    <div style="margin-top:1.25rem; text-align:center;">{{ $clients->links() }}</div>
    @endif
    @else
    <div class="card"><div style="text-align:center; padding:4rem 2rem; color:var(--text-muted);"><div style="font-size:3rem; margin-bottom:0.75rem; opacity:0.4;">&#9823;</div><div style="font-size:0.95rem; margin-bottom:1rem;">{{ request()->hasAny(array_merge($filtrosAvanzados, ['tipo', 'sin_contacto'])) ? 'Ningún cliente con estos filtros.' : 'No hay clientes registrados' }}</div><a href="{{ route('clients.create') }}" class="btn btn-primary">+ Agregar cliente</a></div></div>
    @endif
</div>

{{-- ===== LISTA (renglones del sistema de diseño) ===== --}}
<div id="viewList">
    <div class="ui-lista">
        @if($clients->count())
        <div class="ui-cli-cab">
            <span></span><span>Cliente · qué es</span><span class="ui-col-contacto">Contacto</span><span>Trato</span>
            <span class="ui-col-uc">Último contacto</span><span class="ui-col-px">Próximo</span><span class="ui-col-resp">Responsable</span><span></span>
        </div>
        @foreach($clients as $client)
        @php
            $r = $resumenes[$client->id] ?? []; $uc = $r['ultimo_contacto'] ?? null; $px = $r['proxima'] ?? null; $tr = $r['trato'] ?? null;
            $ucCol = $uc ? (['ok' => 'var(--ui-verde)', 'atento' => 'var(--ui-ambar-texto)', 'frio' => 'var(--ui-rojo)'][$uc['nivel']] ?? 'inherit') : 'var(--ui-rojo)';
            $avBg = $client->lead_temperature === 'caliente' ? 'var(--ui-rojo-suave)' : ($client->lead_temperature === 'tibio' ? 'var(--ui-ambar-suave)' : 'var(--ui-indigo-suave)');
            $avFg = $client->lead_temperature === 'caliente' ? 'var(--ui-rojo)' : ($client->lead_temperature === 'tibio' ? 'var(--ui-ambar-texto)' : 'var(--ui-indigo-fuerte)');
            $iniciales = collect(preg_split('/\s+/', trim((string) $client->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
        @endphp
        <div class="ui-cli-fila" onclick="if (!event.target.closest('a,button')) window.location='{{ route('clients.show', $client) }}'">
            <div class="ui-avatar" style="background:{{ $avBg }};color:{{ $avFg }};overflow:hidden" @if($client->lead_temperature) title="{{ $tempLabels[$client->lead_temperature] ?? '' }}" @endif>
                @if($client->photo)<img src="{{ asset('storage/' . $client->photo) }}" alt="" style="width:100%;height:100%;object-fit:cover">@else{{ $iniciales }}@endif
            </div>
            <div class="ui-celda">
                <div style="font-weight:700;font-size:.88rem;color:var(--ui-texto)">{{ $client->name }}</div>
                <div style="color:var(--ui-tenue-2);font-size:.76rem">{{ $r['que_es'] ?? '' }}</div>
            </div>
            <div class="ui-celda ui-col-contacto">
                @if($client->phone)
                    <div>{{ $client->phone }}</div>
                    <div style="display:flex;gap:.5rem;font-size:.72rem"><a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($client->whatsapp ?? $client->phone) }}" target="_blank" style="color:var(--ui-verde);font-weight:600">WhatsApp</a><a href="tel:{{ $client->phone }}" style="color:var(--ui-indigo);font-weight:600">Llamar</a></div>
                @elseif($client->email)
                    <div style="color:var(--ui-tenue-2)">{{ $client->email }}</div>
                @else <div style="color:var(--ui-tenue)">—</div> @endif
            </div>
            <div class="ui-celda">
                @if($tr)
                    <div style="font-weight:600">{{ $tr['tipo'] }}@if(($r['tratos'] ?? 0) > 1) <span style="color:var(--ui-tenue);font-weight:400">+{{ $r['tratos'] - 1 }}</span>@endif</div>
                    <span class="ui-pildora" style="font-size:.68rem;padding:.12rem .5rem;background:#fff;border:1px solid {{ $tr['color'] }}55;color:{{ $tr['color'] }}">{{ $tr['etapa'] }}</span>
                @else <div style="color:var(--ui-tenue)">—</div> @endif
            </div>
            <div class="ui-celda ui-col-uc">
                <div style="color:{{ $ucCol }};font-weight:700">{{ $uc ? $uc['texto'] : 'Nunca' }}</div>
                @if($uc)<div style="color:var(--ui-tenue);font-size:.74rem">{{ $uc['canal'] }}</div>@endif
            </div>
            <div class="ui-celda ui-col-px">
                @if($px)
                    <div style="{{ $px['alerta'] ? 'color:var(--ui-rojo);font-weight:700' : '' }}">{{ $px['texto'] }}</div>
                    <div style="color:var(--ui-tenue);font-size:.74rem">{{ $px['fecha'] ? ($px['fecha']->isToday() ? 'Hoy' : $px['fecha']->translatedFormat('d M')) : 'Sin fecha' }}@if(($r['pendientes'] ?? 0) > 1) · {{ $r['pendientes'] }} pendientes @endif</div>
                @else <div style="color:var(--ui-tenue)">—</div> @endif
            </div>
            <div class="ui-celda ui-col-resp" style="color:var(--ui-tenue-2)">{{ $r['responsable'] ?? '—' }}</div>
            <div class="ui-acciones"><a href="{{ route('clients.edit', $client) }}" class="ui-btn-mini" title="Editar">✎</a><a href="{{ route('clients.show', $client) }}" class="ui-btn-mini" title="Abrir">→</a></div>
        </div>
        @endforeach
        @if($clients->hasPages())<div style="padding:.75rem 1.1rem;border-top:1px solid var(--ui-linea)">{{ $clients->links() }}</div>@endif
        @else
        <div class="ui-vacio" style="padding:3rem;text-align:center">
            @if(request()->hasAny(array_merge($filtrosAvanzados, ['tipo', 'sin_contacto'])))
                Ningún cliente con estos filtros. <a href="{{ route('clients.index') }}" style="color:var(--ui-indigo);font-weight:600">Quitar filtros</a>
            @else
                No hay clientes. <a href="{{ route('clients.create') }}" style="color:var(--ui-indigo);font-weight:600">+ Agregar el primero</a>
            @endif
        </div>
        @endif
    </div>
</div>

<a href="{{ route('clients.create') }}" class="cli-fab">+</a>
@endsection

@section('scripts')
<script>
function setView(mode) {
    var cards = document.getElementById('viewCards'), list = document.getElementById('viewList');
    var btnC = document.getElementById('btnCards'), btnL = document.getElementById('btnList');
    if (mode === 'cards') {
        cards.style.display = ''; list.style.display = 'none';
        btnC.classList.add('active'); btnL.classList.remove('active');
    } else {
        cards.style.display = 'none'; list.style.display = '';
        btnL.classList.add('active'); btnC.classList.remove('active');
    }
    try { localStorage.setItem('clients_view', mode); } catch(e) {}
}
// Por defecto la lista: trae trato, último contacto y próximo de un vistazo.
(function() { var s = 'list'; try { s = localStorage.getItem('clients_view') || 'list'; } catch(e) {} setView(s); })();
</script>
@endsection
