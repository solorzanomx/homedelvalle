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

<div class="page-header">
    <div>
        <h2>Clientes</h2>
        <p class="text-muted">{{ $clients->total() }} cliente{{ $clients->total() !== 1 ? 's' : '' }}@if($sinContacto) sin contacto en {{ $sinContacto }}+ días @endif</p>
    </div>
    <div style="display:flex; gap:0.75rem; align-items:center;">
        <div class="view-toggle">
            <button type="button" class="vt-btn" id="btnCards" onclick="setView('cards')" title="Tarjetas">&#9638;</button>
            <button type="button" class="vt-btn" id="btnList" onclick="setView('list')" title="Lista">&#9776;</button>
        </div>
        <a href="{{ route('clients.create') }}" class="btn btn-primary" style="white-space:nowrap;">+ Nuevo</a>
    </div>
</div>

{{-- Qué es el cliente --}}
<div class="temp-pills">
    @foreach($tipoPills as $t => $lbl)
        <a href="{{ route('clients.index', array_merge(request()->except(['tipo', 'page']), $t ? ['tipo' => $t] : [])) }}"
           class="temp-pill {{ (string) request('tipo') === $t ? 'active' : '' }}">
            {{ $lbl }} <span class="pill-count">{{ $conteoTipos[$t] ?? 0 }}</span>
        </a>
    @endforeach
</div>

{{-- A quién hay que volver a buscar --}}
<div class="pills-sub">
    <span>Sin contacto en:</span>
    @foreach([7, 15, 30, 60] as $d)
        <a href="{{ route('clients.index', array_merge(request()->except(['sin_contacto', 'page']), $sinContacto === $d ? [] : ['sin_contacto' => $d])) }}"
           class="pill-sm {{ $sinContacto === $d ? 'active' : '' }}">{{ $d }}+ días</a>
    @endforeach
</div>

{{-- Filtros --}}
<div class="filter-bar">
    <div class="filter-bar-toggle" onclick="this.nextElementSibling.classList.toggle('show'); this.querySelector('.fchev').style.transform = this.nextElementSibling.classList.contains('show') ? 'rotate(180deg)' : '';">
        &#128269; Filtros {{ $hayFiltros ? '(activos)' : '' }}
        <span class="fchev" style="font-size:0.7rem; transition:transform 0.2s;">&#9660;</span>
    </div>
    <form method="GET" action="{{ route('clients.index') }}" class="filter-bar-body {{ $hayFiltros ? 'show' : '' }}">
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
</div>

{{-- ===== CARD VIEW ===== --}}
<div id="viewCards" style="display:none;">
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

{{-- ===== TABLE VIEW ===== --}}
<div id="viewList">
    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th></th><th>Cliente</th><th>Contacto</th><th>Trato</th><th>Último contacto</th><th>Próximo</th><th>Responsable</th><th></th></tr></thead>
                    <tbody>
                        @forelse($clients as $client)
                        @php $r = $resumenes[$client->id] ?? []; $uc = $r['ultimo_contacto'] ?? null; $px = $r['proxima'] ?? null; $tr = $r['trato'] ?? null; @endphp
                        <tr style="cursor:pointer;" onclick="window.location='{{ route('clients.show', $client) }}'">
                            <td style="width:48px;">
                                <div class="tbl-avatar" style="background: {{ $client->lead_temperature === 'caliente' ? '#ef4444' : ($client->lead_temperature === 'tibio' ? '#f59e0b' : 'var(--primary)') }};" @if($client->lead_temperature) title="{{ $tempLabels[$client->lead_temperature] ?? '' }}" @endif>
                                    @if($client->photo)<img src="{{ asset('storage/' . $client->photo) }}" alt="">@else{{ strtoupper(substr($client->name, 0, 1)) }}@endif
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:500;">{{ $client->name }}</div>
                                <div class="tbl-sub">{{ $r['que_es'] ?? '' }}</div>
                            </td>
                            <td style="font-size:0.82rem;" onclick="event.stopPropagation();">
                                @if($client->phone)
                                    <div>{{ $client->phone }}</div>
                                    <div style="display:flex; gap:0.4rem; margin-top:2px;">
                                        <a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($client->whatsapp ?? $client->phone) }}" target="_blank" style="font-size:0.72rem; color:#16a34a;">WhatsApp</a>
                                        <a href="tel:{{ $client->phone }}" style="font-size:0.72rem; color:var(--primary);">Llamar</a>
                                    </div>
                                @elseif($client->email)
                                    <div class="tbl-sub">{{ $client->email }}</div>
                                @else — @endif
                            </td>
                            <td style="font-size:0.82rem;">
                                @if($tr)
                                    <div style="font-weight:500;">{{ $tr['tipo'] }}@if(($r['tratos'] ?? 0) > 1) <span class="tbl-sub">+{{ $r['tratos'] - 1 }}</span>@endif</div>
                                    <span class="etapa-chip" style="color:{{ $tr['color'] }};border-color:{{ $tr['color'] }}55;">{{ $tr['etapa'] }}</span>
                                @else <span class="tbl-sub">—</span> @endif
                            </td>
                            <td style="font-size:0.82rem; white-space:nowrap;">
                                @if($uc)
                                    <div class="uc-{{ $uc['nivel'] }}" style="font-weight:600;">{{ $uc['texto'] }}</div>
                                    <div class="tbl-sub">{{ $uc['canal'] }}</div>
                                @else <span class="uc-frio" style="font-weight:600;">Nunca</span> @endif
                            </td>
                            <td style="font-size:0.82rem; max-width:220px;">
                                @if($px)
                                    <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;{{ $px['alerta'] ? 'color:#dc2626;font-weight:600;' : '' }}">{{ $px['texto'] }}</div>
                                    <div class="tbl-sub">{{ $px['fecha'] ? ($px['fecha']->isToday() ? 'Hoy' : $px['fecha']->translatedFormat('d M')) : 'Sin fecha' }}@if(($r['pendientes'] ?? 0) > 1) · {{ $r['pendientes'] }} pendientes @endif</div>
                                @else <span class="tbl-sub">—</span> @endif
                            </td>
                            <td style="font-size:0.82rem;">{{ $r['responsable'] ?? '—' }}</td>
                            <td onclick="event.stopPropagation();"><div class="action-btns"><a href="{{ route('clients.edit', $client) }}" class="btn btn-sm btn-outline">Editar</a></div></td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted" style="padding:3rem;">
                            @if(request()->hasAny(array_merge($filtrosAvanzados, ['tipo', 'sin_contacto'])))
                                Ningún cliente con estos filtros. <a href="{{ route('clients.index') }}" style="color:var(--primary); font-weight:500;">Quitar filtros</a>
                            @else
                                No hay clientes. <a href="{{ route('clients.create') }}" style="color:var(--primary); font-weight:500;">+ Agregar primero</a>
                            @endif
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($clients->hasPages())<div style="padding:0.75rem 1.25rem; border-top:1px solid var(--border);">{{ $clients->links() }}</div>@endif
        </div>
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
