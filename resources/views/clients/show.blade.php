@extends('layouts.app-sidebar')
@section('title', $client->name)

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una; anidarlo descartaba la
     primera regla (.cli-layout) y la ficha salía en una sola columna. --}}
/* Layout */
.cli-layout { display: grid; grid-template-columns: 1fr 320px; gap: 1.25rem; align-items: start; }
@media (max-width: 1024px) { .cli-layout { grid-template-columns: 1fr; } }

/* Hero card */
.cli-hero {
    background: var(--card); border: 1px solid var(--border); border-radius: 10px;
    overflow: hidden; margin-bottom: 1.25rem;
}
.cli-hero-temp { height: 4px; }
.temp-hot { background: #ef4444; } .temp-warm { background: #f59e0b; } .temp-cold { background: #3b82f6; }

.cli-hero-body { padding: 1.25rem; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
.cli-hero-avatar {
    width: 64px; height: 64px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
    background: var(--primary); display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: 1.5rem;
}
.cli-hero-avatar img { width: 100%; height: 100%; object-fit: cover; }
.cli-hero-info { flex: 1; min-width: 200px; }
.cli-hero-name { font-size: 1.2rem; font-weight: 700; margin-bottom: 0.15rem; }
.cli-hero-sub { font-size: 0.85rem; color: var(--text-muted); }
.cli-hero-badges { display: flex; gap: 0.4rem; flex-wrap: wrap; margin-top: 0.4rem; }

.cli-hero-actions {
    display: flex; gap: 0.4rem; padding: 0.75rem 1.25rem; border-top: 1px solid var(--border); flex-wrap: wrap;
}
.cli-hero-actions .btn { min-width: 100px; justify-content: center; }
.btn-wa { background: #25d366; color: #fff; border-color: #25d366; }
.btn-wa:hover { opacity: 0.9; }
.btn-call { background: #3b82f6; color: #fff; border-color: #3b82f6; }
.btn-call:hover { opacity: 0.9; }

/* Tabs */
.cli-tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 1.25rem; overflow-x: auto; }
.cli-tab {
    padding: 0.6rem 1rem; font-size: 0.82rem; font-weight: 500; color: var(--text-muted);
    border-bottom: 2px solid transparent; margin-bottom: -2px; cursor: pointer;
    white-space: nowrap; transition: all 0.15s; background: none; border-top: none; border-left: none; border-right: none;
}
.cli-tab:hover { color: var(--text); }
.cli-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
.cli-tab-count { font-size: 0.68rem; background: var(--bg); padding: 1px 6px; border-radius: 10px; margin-left: 4px; }
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* Timeline */
.timeline { position: relative; }
.timeline-item { display: flex; gap: 0.75rem; padding: 0.75rem 0; position: relative; }
.timeline-dot {
    width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; margin-top: 4px;
    position: relative; z-index: 1;
}
.timeline-item:not(:last-child) .timeline-dot::after {
    content: ''; position: absolute; top: 12px; left: 4px; width: 2px; height: calc(100% + 14px);
    background: var(--border);
}
.timeline-content { flex: 1; min-width: 0; }
.timeline-type { font-size: 0.68rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.15rem; }
.timeline-body { font-size: 0.85rem; line-height: 1.5; word-wrap: break-word; }
.timeline-meta { font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem; }

/* Quick note */
.quick-note {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1rem; margin-bottom: 1.25rem;
}
.quick-note-row { display: flex; gap: 0.5rem; align-items: flex-start; }
.quick-note textarea { flex: 1; min-height: 50px; resize: vertical; }
.quick-note-type { display: flex; gap: 0.25rem; margin-bottom: 0.5rem; }
.note-type-btn {
    padding: 0.25rem 0.6rem; border-radius: 12px; font-size: 0.72rem; font-weight: 500;
    border: 1px solid var(--border); background: var(--card); color: var(--text-muted);
    cursor: pointer; transition: all 0.15s;
}
.note-type-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }

/* Side card */
.side-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; margin-bottom: 1rem; overflow: hidden; }
.side-card-header { padding: 0.8rem 1rem; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 0.85rem; }
.side-card-body { padding: 1rem; }
.side-card-row { display: flex; justify-content: space-between; padding: 0.35rem 0; font-size: 0.82rem; }
.side-card-row .label { color: var(--text-muted); }
.side-card-row .value { font-weight: 500; text-align: right; }

/* Stats mini */
.stats-mini { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; }
.stat-mini { text-align: center; padding: 0.5rem; background: var(--bg); border-radius: var(--radius); }
.stat-mini-val { font-size: 1.1rem; font-weight: 700; }
.stat-mini-lbl { font-size: 0.68rem; color: var(--text-muted); }

/* Email list */
.email-item {
    display: flex; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid var(--border); align-items: flex-start;
}
.email-item:last-child { border-bottom: none; }
.email-status { font-size: 0.7rem; font-weight: 500; padding: 1px 6px; border-radius: 8px; white-space: nowrap; }
.status-sent { background: #eef2ff; color: #3730a3; }
.status-opened { background: #ecfdf5; color: #065f46; }
.status-failed { background: #fef2f2; color: #991b1b; }

/* Portal section */
.portal-section { background: var(--bg); border-radius: var(--radius); padding: 0.75rem; margin-top: 0.75rem; }

/* Mention autocomplete */
.mention-dropdown {
    position: absolute; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 100; max-height: 160px; overflow-y: auto; display: none;
}
.mention-option {
    padding: 0.4rem 0.75rem; font-size: 0.82rem; cursor: pointer; transition: background 0.1s;
}
.mention-option:hover { background: var(--bg); }

/* Props tag */
.props-sent { display: flex; gap: 0.25rem; flex-wrap: wrap; margin-top: 0.25rem; }
.prop-tag { font-size: 0.7rem; background: #eef2ff; color: #3730a3; padding: 1px 6px; border-radius: 4px; }

/* Prop cards in client */
.prop-card-mini {
    display: flex; gap: 0.75rem; padding: 0.75rem; background: var(--bg); border-radius: var(--radius);
    margin-bottom: 0.5rem; align-items: center; transition: background 0.15s;
}
.prop-card-mini:hover { background: rgba(102,126,234,0.06); }
.prop-thumb {
    width: 56px; height: 56px; border-radius: 6px; overflow: hidden; flex-shrink: 0;
    background: var(--border); display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem; color: var(--text-muted);
}
.prop-thumb img { width: 100%; height: 100%; object-fit: cover; }
.prop-mini-info { flex: 1; min-width: 0; }
.prop-mini-title { font-size: 0.85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.prop-mini-sub { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.1rem; }
.prop-mini-price { font-size: 0.82rem; font-weight: 700; color: var(--primary); white-space: nowrap; }
.prop-section-label { font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin: 1rem 0 0.5rem; padding-bottom: 0.3rem; border-bottom: 1px solid var(--border); }
.prop-section-label:first-child { margin-top: 0; }

/* Resumen "en qué va y qué sigue" (clients/_resumen, _tratos_pendientes) */
.cli-resumen { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); border-top: 1px solid var(--border); }
.cli-resumen-cell { padding: .7rem 1.25rem; border-right: 1px solid var(--border); min-width: 0; }
.cli-resumen-cell:last-child { border-right: none; }
.cli-resumen-lbl { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); margin-bottom: .2rem; }
.cli-resumen-val { font-size: .84rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cli-resumen-sub { color: var(--text-muted); font-weight: 400; }
.cli-contacto-ok { color: #15803d; } .cli-contacto-atento { color: #b45309; } .cli-contacto-frio { color: #dc2626; }
@media (max-width: 1024px) { .cli-resumen { grid-template-columns: repeat(2, minmax(0, 1fr)); } .cli-resumen-cell { border-bottom: 1px solid var(--border); } }
.cli-duo { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; }
@media (max-width: 768px) { .cli-duo { grid-template-columns: 1fr; } }
.cli-trato, .cli-pend { display: flex; align-items: center; gap: .6rem; padding: .5rem 0; border-bottom: 1px solid var(--border); text-decoration: none; color: inherit; }
.cli-trato:last-child, .cli-pend:last-child { border-bottom: none; }
a.cli-trato:hover .cli-trato-tit { color: var(--primary); }
.cli-trato-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.cli-trato-tit { display: block; font-size: .83rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cli-trato-sub { display: block; font-size: .74rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cli-trato-etapa { font-size: .7rem; font-weight: 600; padding: 1px 8px; border: 1px solid; border-radius: 10px; white-space: nowrap; flex-shrink: 0; }
.cli-check { width: 18px; height: 18px; border: 2px solid var(--border); border-radius: 5px; background: var(--card); cursor: pointer; padding: 0; flex-shrink: 0; }
.cli-check:hover { border-color: #10b981; background: #ecfdf5; }
.cli-vacio { font-size: .8rem; color: var(--text-muted); padding: .6rem 0; }
/* Fase 2: filtros de actividad, documentos que faltan, portal plegado */
.act-filtros { display: flex; gap: .35rem; flex-wrap: wrap; margin-bottom: .75rem; }
.act-filtro { padding: .25rem .7rem; border-radius: 14px; font-size: .74rem; font-weight: 500; border: 1px solid var(--border); background: var(--card); color: var(--text-muted); cursor: pointer; }
.act-filtro span { opacity: .7; margin-left: 2px; }
.act-filtro.active { background: var(--primary); border-color: var(--primary); color: #fff; }
.timeline-rel { font-weight: 400; text-transform: none; letter-spacing: 0; opacity: .75; }
.doc-req { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; padding: .75rem 1rem; }
@media (max-width: 768px) { .doc-req { grid-template-columns: 1fr; } }
.doc-req-fila { display: flex; align-items: center; gap: .5rem; padding: .3rem 0; font-size: .8rem; border-bottom: 1px dashed var(--border); }
.doc-req-fila:last-child { border-bottom: none; }
.portal-mas { margin-top: .6rem; border-top: 1px solid var(--border); padding-top: .5rem; }
.portal-mas > summary { font-size: .75rem; color: var(--text-muted); cursor: pointer; }

/* Documentos por inmueble (clients/_documentos_por_inmueble, 2026-11-30) */
.docs-grupo-tit { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted); margin:.25rem 0 .5rem; }
.docs-grupo-tit span { text-transform:none; font-weight:500; letter-spacing:0; }
.docs-inmueble { border:1px solid var(--border); border-radius:var(--radius); background:#f8fafc; padding:.8rem .9rem; margin-bottom:1rem; }
.docs-inmueble-head { display:flex; gap:.6rem; align-items:flex-start; }
.docs-inmueble-tit { font-weight:700; font-size:.9rem; color:var(--text); text-decoration:none; }
.docs-inmueble-tit:hover { color:var(--primary); }
.docs-rol { font-size:.68rem; font-weight:600; padding:.05rem .45rem; border-radius:9999px; background:#e0e7ff; color:#3730a3; }
.docs-trato { font-size:.68rem; font-weight:600; padding:.05rem .45rem; border-radius:9999px; background:#dcfce7; color:#166534; text-decoration:none; }
.docs-trato.inactivo { background:#f1f5f9; color:#64748b; }
.docs-subir-otro { gap:.4rem; flex-wrap:wrap; align-items:center; margin-top:.6rem; padding:.6rem; background:var(--card); border:1px dashed var(--border); border-radius:8px; }
.docs-check { display:flex; flex-wrap:wrap; gap:.4rem .9rem; margin-top:.6rem; font-size:.8rem; }
.docs-check-item { display:inline-flex; align-items:center; gap:.3rem; }
.docs-sub { font-size:.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.04em; margin:.75rem 0 .35rem; }
.docs-contrato { display:flex; align-items:center; gap:.5rem; padding:.5rem .75rem; background:var(--card); border:1px solid var(--border); border-radius:8px; margin-bottom:.4rem; font-size:.82rem; }

@media (max-width: 768px) {
    .cli-hero-body { flex-direction: column; text-align: center; }
    .cli-hero-badges { justify-content: center; }
    .cli-hero-actions { justify-content: center; }
}
@endsection

@section('content')
@php
    $tempColors = ['caliente' => 'hot', 'tibio' => 'warm', 'frio' => 'cold'];
    $tempLabels = ['caliente' => 'Caliente', 'tibio' => 'Tibio', 'frio' => 'Frio'];
    $prioLabels = \App\Support\ClienteResumen::PRIORIDAD;
    $prioBadges = ['alta' => 'badge-red', 'media' => 'badge-yellow', 'baja' => 'badge-blue'];
    $interestLabels = ['compra'=>'Compra','venta'=>'Venta','renta_propietario'=>'Renta (propietario)','renta_inquilino'=>'Renta (inquilino)'];
@endphp

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15): mismos datos (ClienteResumen) y acciones. --}}
@php
    $rs = $resumen; $ucC = $rs['ultimo_contacto']; $pxC = $rs['proxima']; $taC = $rs['tratos_activos'];
    $ucColorC = $ucC ? (['ok' => '#6ee7b7', 'atento' => '#fcd34d', 'frio' => '#fca5a5'][$ucC['nivel']] ?? '#fff') : '#fca5a5';
    $tempPill = match($client->lead_temperature) {
        'caliente' => ['🔥 Caliente', 'rgba(248,113,113,.2)', '#fca5a5'], 'tibio' => ['☀ Tibio', 'rgba(251,191,36,.18)', '#fcd34d'], 'frio' => ['❄ Frío', 'rgba(147,197,253,.18)', '#93c5fd'], default => null,
    };
    $pf = 'font-size:.76rem;padding:.3rem .7rem;text-decoration:none';
    $bf = 'font-size:.8rem;padding:.45rem .85rem;text-decoration:none;border:0;cursor:pointer;background:rgba(255,255,255,.1);color:#fff';
    $waC = ($client->whatsapp ?? $client->phone) ? \App\Models\SiteSetting::waDigitos($client->whatsapp ?: $client->phone) : null;
@endphp
<div class="ui-franja">
    <div class="ui-franja-top" style="align-items:center">
        <div style="display:flex;gap:1rem;align-items:center;min-width:0">
            <div style="width:58px;height:58px;border-radius:16px;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;background:{{ $client->lead_temperature === 'caliente' ? 'var(--ui-rojo)' : ($client->lead_temperature === 'tibio' ? 'var(--ui-ambar)' : 'var(--ui-acento)') }}">
                @if($client->photo)<img src="{{ asset('storage/' . $client->photo) }}" alt="" style="width:100%;height:100%;object-fit:cover">@else{{ strtoupper(mb_substr($client->name, 0, 1)) }}@endif
            </div>
            <div style="min-width:0">
                <div class="ui-franja-titulo">{{ $client->name }}</div>
                <div class="ui-franja-sub">{{ $client->email ?? 'sin correo' }}@if($client->phone) · {{ $client->phone }}@endif</div>
            </div>
        </div>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end;align-items:center">
            @if($tempPill)<span class="ui-pildora" style="{{ $pf }};background:{{ $tempPill[1] }};color:{{ $tempPill[2] }}">{{ $tempPill[0] }}</span>@endif
            @if($client->priority)<span class="ui-pildora" style="{{ $pf }};background:rgba(255,255,255,.12);color:#fff">{{ $prioLabels[$client->priority] ?? $client->priority }}</span>@endif
            <a href="{{ route('clients.index') }}" class="ui-pildora" style="{{ $pf }};background:rgba(255,255,255,.08);color:#fff">← Clientes</a>
        </div>
    </div>

    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem;margin-bottom:1rem">
        <x-ui.cifra etiqueta="Qué es" :valor="$rs['que_es']" />
        <x-ui.cifra etiqueta="Responsable" :valor="$rs['responsable'] ?? 'Sin asignar'" />
        <div class="ui-franja-cifra">
            <div class="ui-lbl">Trato activo</div>
            @if($taC->isNotEmpty())
                @php $tC = $taC->first(); @endphp
                <div class="ui-num sm texto"><a href="{{ $tC['url'] }}">{{ $tC['tipo'] }} · {{ $tC['etapa'] }}</a></div>
                @if($taC->count() > 1)<div class="ui-sub" style="color:rgba(255,255,255,.6)">+{{ $taC->count() - 1 }} más</div>@endif
            @else
                <div class="ui-num sm texto" style="color:rgba(255,255,255,.6)">Ninguno</div>
            @endif
        </div>
        <x-ui.cifra etiqueta="Último contacto" :valor="$ucC ? $ucC['texto'] : 'Nunca'" :color="$ucColorC">{{ $ucC ? $ucC['canal'] : '' }}</x-ui.cifra>
        <x-ui.cifra etiqueta="Próxima acción" :valor="$pxC ? \Illuminate\Support\Str::limit($pxC['texto'], 38) : 'Nada agendado'" :color="$pxC && $pxC['alerta'] ? '#fca5a5' : '#fff'">@if($pxC && $pxC['fecha']){{ $pxC['fecha']->isToday() ? 'hoy' : $pxC['fecha']->translatedFormat('d M') }}@endif</x-ui.cifra>
    </div>

    <div style="display:flex;gap:.45rem;flex-wrap:wrap">
        @if($waC)
            {{-- 2026-12-06: con 52 (un número de 10 dígitos abría Brasil) + pedir reseña en Google al cerrar --}}
            <a href="https://wa.me/{{ $waC }}" target="_blank" class="ui-pildora" style="{{ $bf }};background:#25d366">💬 WhatsApp</a>
            <a href="https://wa.me/{{ $waC }}?text={{ rawurlencode('Hola ' . mb_convert_case(mb_strtolower(explode(' ', trim((string) $client->name))[0]), MB_CASE_TITLE) . ', gracias por confiar en Home del Valle. ¿Nos ayudarías con una reseña en Google? Te toma un minuto y nos ayuda muchísimo: ' . config('services.google_resenas.dejar')) }}" target="_blank" class="ui-pildora" style="{{ $bf }}" title="Mándalo cuando cierren y el cliente esté contento">⭐ Pedir reseña</a>
        @endif
        @if($client->phone)<a href="tel:{{ $client->phone }}" class="ui-pildora" style="{{ $bf }}">📞 Llamar</a>@endif
        @if($client->email && Route::has('clients.email.compose'))<a href="{{ route('clients.email.compose', $client) }}" class="ui-pildora" style="{{ $bf }}">✉ Email</a>@endif
        <a href="{{ route('clients.edit', $client) }}" class="ui-pildora" style="{{ $bf }}">✎ Editar</a>
        {{-- Antes "Nueva renta" creaba un trato sin inquilino en Captación; el trato nace cuando el inquilino
             quiere apartar (docs/funcionalidades/trato-de-renta.md). Para un propietario: captar en renta. --}}
        @unless($client->esTercero())
            <a href="{{ route('admin.captaciones.create-from-call', ['client_id' => $client->id, 'tipo' => 'renta']) }}" class="ui-pildora" style="{{ $bf }}" title="Captación de renta con este propietario: termina al firmar la exclusiva">🏠 Captar en renta</a>
        @endunless
        <button type="button" class="ui-pildora" style="{{ $bf }}" onclick="var r=document.getElementById('quick-rec');r.style.display='block';r.scrollIntoView({behavior:'smooth',block:'center'});r.querySelector('details').open=true;">📅 Recordatorio</button>
    </div>
</div>

<div>
    {{-- Perfil de obligado solidario / co-arrendatario (2026-11-29): no es un prospecto, es parte del trato de otro cliente --}}
    @if($client->esTercero())
    @php
        $tratosTercero = \App\Models\RentalProcess::with(['tenantClient', 'property'])
            ->where(fn ($q) => $q->where('obligado_client_id', $client->id)->orWhere('co_tenant_client_id', $client->id))->get();
    @endphp
    <div style="margin-top:12px;padding:.75rem 1rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;font-size:.84rem;color:#1e3a8a;">
        <strong>{{ \App\Models\Client::FUENTES_TERCERO[$client->lead_source] }}</strong> — no es un prospecto: es parte del trato de renta de otro cliente.
        Sus datos y documentos los captura el inquilino desde su Portal (o tú, en el trato).
        @forelse($tratosTercero as $tr)
            <div style="margin-top:.3rem;">→ <a href="{{ route('rentals.show', $tr) }}" style="font-weight:600;">Renta #{{ $tr->id }}</a>
                · {{ $tr->obligado_client_id === $client->id ? 'obligado solidario' : 'co-arrendatario' }} de {{ \App\Support\RentaResumen::inquilino($tr) ?? '—' }}
                @if($tr->property) · {{ $tr->property->title }}@endif</div>
        @empty
            <div style="margin-top:.3rem;color:#92400e;">Ya no está ligado a ningún trato (¿se quitó por error o es una ficha duplicada?).</div>
        @endforelse
    </div>
    @endif

    {{-- 📅 Recordatorios: misma tarjeta que en la ficha del lead (docs/funcionalidades/recordatorios.md). Antes: «📋 Tarea»
         escondida con título/fecha/prioridad. Visible si ya tiene recordatorios pendientes. --}}

</div>

<div class="cli-layout ui-ficha">
    {{-- LEFT: Tabs content --}}
    <div>
        @include('clients._tratos_pendientes', ['resumen' => $resumen])

        {{-- Quick Note --}}
        <form action="{{ route('clients.interaction.store', $client) }}" method="POST" class="quick-note">
            @csrf
            <div class="quick-note-type">
                @foreach(['note'=>'Nota','call'=>'Llamada','visit'=>'Visita','meeting'=>'Reunion','whatsapp'=>'WhatsApp'] as $type => $label)
                <label class="note-type-btn {{ $type === 'note' ? 'active' : '' }}">
                    <input type="radio" name="type" value="{{ $type }}" {{ $type === 'note' ? 'checked' : '' }} style="display:none;" onchange="this.closest('.quick-note-type').querySelectorAll('.note-type-btn').forEach(b => b.classList.remove('active')); this.parentElement.classList.add('active'); document.getElementById('visit-fields').style.display = (this.value === 'visit') ? 'block' : 'none';">
                    {{ $label }}
                </label>
                @endforeach
            </div>

            {{-- Visit-only fields --}}
            <div id="visit-fields" style="display:none;margin-top:12px;padding:14px 16px;background:var(--bg, #F6F8FB);border-radius:10px;border:1px solid var(--border, #E6EAF1);">
                {{-- Property selector --}}
                <div style="margin-bottom:10px;">
                    <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted,#7A8594);margin-bottom:4px;">Inmueble a visitar</label>
                    <select name="property_id" class="form-select" id="visit-property-select" style="width:100%;">
                        <option value="">— Sin inmueble específico —</option>
                        @if(isset($ownedProperties) && $ownedProperties->count())
                        <optgroup label="Propiedades del cliente">
                            @foreach($ownedProperties as $prop)
                            <option value="{{ $prop->id }}"
                                    data-address="{{ $prop->address }}"
                                    data-colonia="{{ $prop->colony ?? '' }}">
                                {{ $prop->address }}{{ $prop->colony ? ' — ' . $prop->colony : '' }}
                            </option>
                            @endforeach
                        </optgroup>
                        @endif
                        @if(isset($dealProperties) && $dealProperties->count())
                        <optgroup label="Propiedades de interés">
                            @foreach($dealProperties as $prop)
                            <option value="{{ $prop->id }}"
                                    data-address="{{ $prop->address }}"
                                    data-colonia="{{ $prop->colony ?? '' }}">
                                {{ $prop->address }}{{ $prop->colony ? ' — ' . $prop->colony : '' }}
                            </option>
                            @endforeach
                        </optgroup>
                        @endif
                        @if(isset($allActiveProperties) && $allActiveProperties->count())
                        <optgroup label="Inventario disponible">
                            @foreach($allActiveProperties as $prop)
                            <option value="{{ $prop->id }}"
                                    data-address="{{ $prop->address }}"
                                    data-colonia="{{ $prop->colony ?? '' }}">
                                {{ $prop->address }}{{ $prop->colony ? ' — ' . $prop->colony : '' }}
                            </option>
                            @endforeach
                        </optgroup>
                        @endif
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted,#7A8594);margin-bottom:4px;">Fecha de la visita</label>
                        <input type="date" name="scheduled_at_date" class="form-input" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted,#7A8594);margin-bottom:4px;">Hora</label>
                        <input type="time" name="scheduled_at_time" class="form-input" value="10:00" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted,#7A8594);margin-bottom:4px;">Duración</label>
                        <select name="duracion" class="form-select" style="width:100%;">
                            <option value="30">30 min</option>
                            <option value="60">1 hora</option>
                            <option value="90">1:30 h</option>
                            <option value="120">2 horas</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted,#7A8594);margin-bottom:4px;">Asesor que acompaña</label>
                        <select name="asesor_id" class="form-select" style="width:100%;">
                            <option value="">— Sin asesor —</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ $u->id === auth()->id() ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 0.75rem;background:#fff;border-radius:8px;border:1px solid var(--border,#E6EAF1);">
                    <input type="checkbox" name="send_confirmation_email" id="send_confirmation_email" value="1" checked style="width:16px;height:16px;accent-color:#0E304B;cursor:pointer;">
                    <label for="send_confirmation_email" style="font-size:13px;font-weight:600;cursor:pointer;color:var(--ink,#0E304B);">Enviar correo de confirmación al cliente</label>
                </div>
            </div>

            <div class="quick-note-row" style="position:relative;">
                <textarea name="description" class="form-textarea" rows="2" placeholder="Agregar nota... usa @ para mencionar" required id="noteInput"></textarea>
                <button type="submit" class="btn btn-primary" style="align-self:flex-end;">Agregar</button>
                <div class="mention-dropdown" id="mentionDropdown"></div>
            </div>
        </form>

        {{-- Tabs --}}
        <div class="cli-tabs">
            <button class="cli-tab active" onclick="switchTab('timeline')">Actividad <span class="cli-tab-count">{{ $timeline->count() }}</span></button>
            <button class="cli-tab" onclick="switchTab('properties')">Propiedades <span class="cli-tab-count">{{ $ownedProperties->count() + $dealProperties->count() + $emailProperties->count() }}</span></button>
            @php $correosSinContestar = \App\Models\Message::where('client_id', $client->id)->where('channel', 'email')->where('direction', 'inbound')->whereNull('replied_at')->where('created_at', '>', now()->subDays(14))->count(); @endphp
            <button class="cli-tab" onclick="switchTab('emails')">✉️ Correo <span class="cli-tab-count" @if($correosSinContestar) style="background:#fee2e2;color:#b91c1c" title="sin contestar" @endif>{{ $correosSinContestar ?: \App\Models\Message::where('client_id', $client->id)->where('channel', 'email')->count() + $emails->count() }}</span></button>
            @php $totalDocCount = isset($clientDocs) ? $clientDocs->count() + ($captacion ? $captacion->documents->count() : 0) : 0; @endphp
            <button class="cli-tab" onclick="switchTab('documents')">Documentos <span class="cli-tab-count">{{ $totalDocCount }}</span></button>
        </div>

        {{-- Timeline Tab --}}
        <div class="tab-panel active" id="tab-timeline">
            @if($timeline->count())
            @php
                $gruposAct = ['contacto' => 'Contacto', 'visitas' => 'Visitas', 'envios' => 'Envíos', 'automatico' => 'Automáticos', 'lead' => 'Lead'];
                $conteoAct = $timeline->countBy(fn ($i) => $i['grupo'] ?? 'contacto');
            @endphp
            @if($conteoAct->count() > 1)
            <div class="act-filtros" role="group" aria-label="Filtrar actividad">
                <button type="button" class="act-filtro active" data-grupo="todo">Todo <span>{{ $timeline->count() }}</span></button>
                @foreach($gruposAct as $g => $lbl)
                    @if($conteoAct->get($g))
                    <button type="button" class="act-filtro" data-grupo="{{ $g }}">{{ $lbl }} <span>{{ $conteoAct->get($g) }}</span></button>
                    @endif
                @endforeach
            </div>
            @endif
            <div class="timeline">
                @foreach($timeline as $item)
                <div class="timeline-item" data-grupo="{{ $item['grupo'] ?? 'contacto' }}">
                    <div class="timeline-dot" style="background: {{ $item['color'] }};"></div>
                    <div class="timeline-content">
                        <div class="timeline-type" style="color: {{ $item['color'] }};">{{ $item['type_label'] }} &middot; <span title="{{ $item['date']->diffForHumans() }}">{{ $item['date']->translatedFormat('d M Y · H:i') }}</span> <span class="timeline-rel">({{ $item['date']->diffForHumans() }})</span></div>
                        <div class="timeline-body">{!! $item['body'] !!}</div>
                        @if(!empty($item['actions']))<div>{!! $item['actions'] !!}</div>@endif
                        @if(!empty($item['meta']))<div class="timeline-meta">{!! $item['meta'] !!}</div>@endif
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div style="text-align:center; padding:3rem; color:var(--text-muted);">
                <div style="font-size:2rem; margin-bottom:0.5rem; opacity:0.4;">&#128221;</div>
                Sin actividad aun. Agrega una nota arriba.
            </div>
            @endif
        </div>

        {{-- Properties Tab — separada por relación: su inmueble (con estado) / le interesan (etapa) / enviadas --}}
        <div class="tab-panel" id="tab-properties">
            @if($ownedProperties->count() || $dealProperties->count() || $emailProperties->count())
                @if($ownedProperties->count())
                <div class="prop-section-label">&#127968; {{ $ownedProperties->count() > 1 ? 'Sus inmuebles' : 'Su inmueble' }} ({{ $ownedProperties->count() }})</div>
                @foreach($ownedProperties as $prop)
                @php [$estLbl, $estColor] = \App\Support\ClienteResumen::estadoInmueble($prop->status); @endphp
                <a href="{{ route('properties.show', $prop) }}" class="prop-card-mini" style="text-decoration:none; color:inherit;">
                    <div class="prop-thumb">
                        @if($prop->photo)<img src="{{ asset('storage/' . $prop->photo) }}" alt="">@else &#127968; @endif
                    </div>
                    <div class="prop-mini-info">
                        <div class="prop-mini-title">{{ $prop->title }}</div>
                        <div class="prop-mini-sub">
                            {{ $prop->owner_relation === 'representante' ? 'Lo representa' : 'Propietario' }} &middot; {{ $prop->property_type_label }} &middot; {{ $prop->operation_label }}
                            @if($prop->colony) &middot; {{ $prop->colony }}@endif
                        </div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <span class="cli-trato-etapa" style="color:{{ $estColor }};border-color:{{ $estColor }}55;">{{ $estLbl }}</span>
                        @if((float) $prop->price > 0)<div class="prop-mini-price" style="margin-top:.25rem;">{{ $prop->formatted_price }}</div>@endif
                    </div>
                </a>
                @endforeach
                @endif

                @if($dealProperties->count())
                <div class="prop-section-label">&#128200; Le interesan ({{ $dealProperties->count() }})</div>
                @foreach($dealProperties as $prop)
                @php
                    $deal = $prop->deals->where('client_id', $client->id)->sortByDesc('updated_at')->first();
                    [$estLbl, $estColor] = \App\Support\ClienteResumen::estadoInmueble($prop->status);
                @endphp
                <a href="{{ route('properties.show', $prop) }}" class="prop-card-mini" style="text-decoration:none; color:inherit;">
                    <div class="prop-thumb">
                        @if($prop->photo)<img src="{{ asset('storage/' . $prop->photo) }}" alt="">@else &#127968; @endif
                    </div>
                    <div class="prop-mini-info">
                        <div class="prop-mini-title">{{ $prop->title }}</div>
                        <div class="prop-mini-sub">
                            {{ $prop->property_type_label }} &middot; {{ $prop->operation_label }}
                            @if(! in_array($prop->status, ['available', null], true)) &middot; <span style="color:{{ $estColor }};">{{ $estLbl }}</span>@endif
                        </div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        @if($deal)<span class="cli-trato-etapa" style="color:#4338ca;border-color:#c7d2fe;">{{ \App\Support\ClienteResumen::ETAPA_INTERES[$deal->stage] ?? ucfirst($deal->stage) }}</span>@endif
                        @if((float) $prop->price > 0)<div class="prop-mini-price" style="margin-top:.25rem;">{{ $prop->formatted_price }}</div>@endif
                    </div>
                </a>
                @endforeach
                @endif

                @if($emailProperties->count())
                <div class="prop-section-label">&#9993; Se le enviaron por correo ({{ $emailProperties->count() }})</div>
                @foreach($emailProperties as $prop)
                <a href="{{ route('properties.show', $prop) }}" class="prop-card-mini" style="text-decoration:none; color:inherit;">
                    <div class="prop-thumb">
                        @if($prop->photo)<img src="{{ asset('storage/' . $prop->photo) }}" alt="">@else &#127968; @endif
                    </div>
                    <div class="prop-mini-info">
                        <div class="prop-mini-title">{{ $prop->title }}</div>
                        <div class="prop-mini-sub">{{ $prop->property_type_label }} &middot; {{ $prop->operation_label }}</div>
                    </div>
                    <div class="prop-mini-price">{{ $prop->formatted_price }}</div>
                </a>
                @endforeach
                @endif
            @else
            <div style="text-align:center; padding:3rem; color:var(--text-muted);">
                <div style="font-size:2rem; margin-bottom:0.5rem; opacity:0.4;">&#127968;</div>
                Sin propiedades vinculadas a este cliente.
                <div style="font-size:.8rem;margin-top:.4rem;">Si es dueño, ligalo en <a href="{{ route('clients.edit', $client) }}" style="color:var(--primary);">Editar → Su inmueble</a>.</div>
            </div>
            @endif
        </div>

        {{-- Emails Tab --}}
        <div class="tab-panel" id="tab-emails">
            @include('clients._correo')

            @if($emails->count())
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin:.4rem 0">Envíos de propiedades</div>
                @foreach($emails as $email)
                <div class="email-item">
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:500; font-size:0.88rem;">{{ $email->subject }}</div>
                        <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.15rem;">
                            Por {{ $email->user->name ?? 'Sistema' }} &middot; {{ $email->created_at->diffForHumans() }}
                        </div>
                        @if($email->property_ids && count($email->property_ids) > 0)
                            <div class="props-sent" style="margin-top:0.3rem;">
                                @foreach($email->properties() as $p)
                                    <span class="prop-tag">{{ $p->title }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div>
                        @if($email->status === 'failed')
                            <span class="email-status status-failed">Fallido</span>
                        @elseif($email->is_opened)
                            <span class="email-status status-opened">Abierto {{ $email->open_count }}x</span>
                        @else
                            <span class="email-status status-sent">Enviado</span>
                        @endif
                    </div>
                </div>
                @endforeach
            @else
            @endif
        </div>

        {{-- Documents Tab --}}
        <div class="tab-panel" id="tab-documents">
        @php
            $captacionDocs = (isset($captacion) && $captacion) ? $captacion->documents->sortBy('category') : collect();
            $clientDocsAll = isset($clientDocs) ? $clientDocs : collect();
        @endphp

        {{-- Qué tiene y qué le falta (ClienteResumen::documentos). El expediente del inquilino vive en su renta. --}}
        @php $docsReq = $resumen['documentos'] ?? []; @endphp
        @if(!empty($docsReq['persona']))
        @php
            $estDoc = ['ok' => ['✓', '#15803d', 'Aprobado'], 'revision' => ['●', '#2563eb', 'Por revisar'], 'rechazado' => ['!', '#dc2626', 'Rechazado'], 'falta' => ['○', '#94a3b8', 'Falta']];
            // Lo del inmueble se cuenta POR inmueble (ClienteInmuebles): antes una escritura marcaba ✓ a todos sus inmuebles
            $faltan = collect($docsReq['persona'])->whereIn('estado', ['falta', 'rechazado'])->count() + \App\Support\ClienteInmuebles::faltantes($porInmueble);
        @endphp
        <div class="side-card" style="margin-bottom:1rem;">
            <div class="side-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <span>Documentos del cliente</span>
                <span style="font-size:.72rem;font-weight:600;color:{{ $faltan ? '#b45309' : '#15803d' }};">{{ $faltan ? "Faltan {$faltan}" : 'Completo' }}</span>
            </div>
            <div class="side-card-body doc-req">
                @foreach(['persona' => 'Personales'] as $grp => $tit)
                    @if(!empty($docsReq[$grp]))
                    <div class="doc-req-grupo">
                        <div class="cli-resumen-lbl">{{ $tit }}</div>
                        @foreach($docsReq[$grp] as $d)
                        @php [$ic, $col, $txt] = $estDoc[$d['estado']]; @endphp
                        <div class="doc-req-fila" title="{{ $txt }}">
                            <span style="color:{{ $col }};font-weight:700;width:1rem;text-align:center;">{{ $ic }}</span>
                            <span style="flex:1;{{ $d['estado'] === 'falta' ? 'color:var(--text-muted);' : '' }}">{{ $d['label'] }}</span>
                            <span style="font-size:.7rem;color:{{ $col }};">{{ $txt }}</span>
                            @if(in_array($d['estado'], ['falta', 'rechazado'], true) && in_array($d['categoria'] ?? '', \App\Models\Document::PERSONAL_CATEGORIES, true))
                            <button type="button" class="doc-falta-chip" onclick="hdvSubir({{ json_encode(["action" => route("clients.documents.store", $client), "category" => $d["categoria"], "label" => $d["label"], "quien" => $client->name]) }})">+ Subir</button>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @endif
                @endforeach
            </div>
            <div style="padding:0 1rem .75rem;font-size:.74rem;color:var(--text-muted);">Se suben una vez y sirven en todos sus tratos.@if(in_array('renta_inquilino', $client->interest_types ?? [], true)) Los de la renta (ingresos, referencias, garantía) se revisan dentro de su trato de renta.@endif</div>
        </div>
        @endif

        @if(\App\Support\MaterialApoyo::posts()->count())
        <div class="side-card" style="margin-bottom:1rem;">
            <div class="side-card-header"><span>📎 Material de apoyo</span></div>
            <div style="padding:.5rem .75rem;">@include('admin._material-apoyo', ['para' => $client, 'movil' => true])</div>
        </div>
        @endif

        @include('partials._verificar_ine', ['persona' => $client, 'tipo' => 'client', 'quien' => $client->name, 'rental' => null])
        {{-- Constancia de CURP (2026-11-29, docs/funcionalidades/constancia-curp.md): gob.mx tiene captcha, así que
             la descarga la hace una persona; el botón abre la página y copia el CURP, y al subir la constancia la IA
             lee el CURP, lo compara y lo guarda si la ficha no lo tenía. --}}
        @php
            $curpDoc = $clientDocsAll->where('category', 'curp')->reject(fn ($d) => $d->status === 'rejected')->sortByDesc('created_at')->first();
        @endphp
        <div class="side-card" style="margin-bottom:1rem;">
            <div class="side-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <span>Constancia de CURP</span>
                <span style="font-size:.72rem;font-weight:600;color:{{ $curpDoc ? '#15803d' : '#b45309' }};">{{ $curpDoc ? ($curpDoc->status === 'verified' ? 'Aprobada' : 'Subida') : 'Falta' }}</span>
            </div>
            <div class="side-card-body" style="display:flex;flex-direction:column;gap:.55rem;font-size:.82rem;">
                <div>CURP en la ficha: <strong style="font-family:monospace;letter-spacing:.03em;">{{ $client->curp ?: '—' }}</strong>
                    @if(!$client->curp)<span style="color:var(--text-muted);font-size:.74rem;"> (se llena solo al subir la INE o la constancia)</span>@endif
                </div>
                @if(!$curpDoc)
                <ol style="margin:0;padding-left:1.1rem;color:var(--text-muted);font-size:.78rem;line-height:1.5;">
                    <li>Abre gob.mx/curp{{ $client->curp ? ' (el CURP se copia solo: pégalo)' : ' y busca con nombre y fecha de nacimiento' }}.</li>
                    <li>Resuelve el captcha y descarga el PDF.</li>
                    <li>Súbelo aquí abajo: la IA lo lee y lo compara con la ficha.</li>
                </ol>
                @endif
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                    <a href="https://www.gob.mx/curp/" target="_blank" rel="noopener" class="btn btn-sm btn-outline"
                       @if($client->curp) onclick="try{navigator.clipboard.writeText('{{ $client->curp }}');this.textContent='CURP copiado ✓ — abriendo gob.mx…';}catch(e){}" @endif>
                        Obtener constancia en gob.mx ↗
                    </a>
                    <form action="{{ route('clients.documents.store', $client) }}" method="POST" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;margin:0;">
                        @csrf
                        <input type="hidden" name="category" value="curp">
                        <input type="hidden" name="label" value="Constancia de CURP">
                        <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png" style="font-size:.76rem;max-width:200px;">
                        <button type="submit" class="btn btn-sm btn-primary">{{ $curpDoc ? 'Reemplazar' : 'Subir constancia' }}</button>
                    </form>
                </div>
                @if($curpDoc?->ai_verification_notes)
                <div style="font-size:.74rem;color:{{ $curpDoc->ai_verification_status === 'mismatch' ? '#dc2626' : 'var(--text-muted)' }};">🤖 {{ $curpDoc->ai_verification_notes }}</div>
                @endif
            </div>
        </div>

        {{-- Subir documento de identidad directo al expediente del cliente — no
             depende de que exista ya un trato (Operation/Captación). Útil para
             un cliente antiguo al que se le va a armar un trato nuevo y ya
             trae sus documentos (ver ClientController::storeDocument). --}}
        <form action="{{ route('clients.documents.store', $client) }}" method="POST" enctype="multipart/form-data" style="display:flex;gap:.6rem;align-items:flex-end;flex-wrap:wrap;padding:.75rem .85rem;background:var(--card);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:1rem;">
            @csrf
            <div style="flex:1;min-width:160px;">
                <label style="display:block;font-size:.72rem;font-weight:700;color:var(--text-muted);margin-bottom:.25rem;">Categoria</label>
                <select name="category" required style="width:100%;padding:.4rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.82rem;">
                    @foreach(\App\Models\Document::PERSONAL_CATEGORIES as $catKey)
                    <option value="{{ $catKey }}">{{ $allDocCategories[$catKey] ?? $catKey }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex:1;min-width:160px;">
                <label style="display:block;font-size:.72rem;font-weight:700;color:var(--text-muted);margin-bottom:.25rem;">Etiqueta (opcional)</label>
                <input type="text" name="label" placeholder="Nombre" style="width:100%;padding:.4rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.82rem;">
            </div>
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-size:.72rem;font-weight:700;color:var(--text-muted);margin-bottom:.25rem;">Archivo</label>
                <input type="file" name="files[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="width:100%;font-size:.8rem;">
            </div>
            <button type="submit" class="btn btn-sm btn-primary">Subir</button>
        </form>

        @if($captacionDocs->isEmpty() && $clientDocsAll->isEmpty() && empty($porInmueble['inmuebles']))
        <div style="text-align:center;padding:3rem;color:var(--text-muted);">
            <div style="font-size:2rem;opacity:.4;margin-bottom:.5rem;">&#128196;</div>
            Sin documentos cargados aún.
        </div>
        @else

        {{-- Captacion docs --}}
        @if($captacionDocs->isNotEmpty())
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted);margin-bottom:.5rem;">Subidos en la captación</div>
        <div style="display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem;">
            @foreach($captacionDocs as $doc)
            @php
                $sc = match($doc->captacion_status ?? 'pendiente') { 'aprobado' => '#10b981', 'rechazado' => '#ef4444', default => '#f59e0b' };
                $sl = match($doc->captacion_status ?? 'pendiente') { 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', default => 'Pendiente' };
            @endphp
            <div style="display:flex;align-items:center;gap:.6rem;padding:.55rem .85rem;background:var(--card);border:1px solid var(--border);border-radius:var(--radius);">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $doc->label ?? $doc->file_name }}</div>
                    <div style="font-size:.72rem;color:var(--text-muted);">{{ $allDocCategories[$doc->category] ?? $doc->category }} &middot; {{ $doc->created_at->format('d/m/Y') }}@if($doc->uploader) &middot; {{ $doc->uploader->name }}@endif</div>
                    @if($doc->captacion_status === 'rechazado' && $doc->rejection_reason)
                    <div style="font-size:.72rem;color:#ef4444;">&#9888; {{ $doc->rejection_reason }}</div>
                    @endif
                </div>
                <span class="badge" style="background:{{ $sc }}20;color:{{ $sc }};flex-shrink:0;">{{ $sl }}</span>
                <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-sm btn-outline" style="flex-shrink:0;">&#8615;</a>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Presentaciones PDF --}}
        @php $presentacionDocs = $clientDocsAll->where('category', 'presentation_pdf'); @endphp
        @if($presentacionDocs->isNotEmpty())
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted);margin-bottom:.5rem;margin-top:.25rem;">Presentaciones enviadas</div>
        <div style="display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem;">
            @foreach($presentacionDocs as $doc)
            @php
                $sends = $doc->captacion ? $doc->captacion->sends()->latest()->get() : collect();
                $lastSend = $sends->first();
            @endphp
            <div style="padding:.65rem .85rem;background:linear-gradient(135deg,#f0f4ff 0%,#f8f9ff 100%);border:1px solid #c7d2fe;border-radius:var(--radius);">
                <div style="display:flex;align-items:center;gap:.6rem;">
                    <span style="font-size:1.1rem;">&#128196;</span>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:.85rem;">{{ $doc->label ?? 'Presentación inicial' }}</div>
                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:.1rem;">
                            Generada el {{ $doc->updated_at->format('d/m/Y H:i') }}
                            @if($doc->uploader) · por {{ $doc->uploader->name }} @endif
                            @if($doc->captacion) · <a href="{{ route('admin.captaciones.presentation', $doc->captacion_id) }}" style="color:var(--primary);">Ver presentación →</a> @endif
                        </div>
                    </div>
                    <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-sm btn-outline" style="flex-shrink:0;border-color:#667eea;color:#667eea;" title="Descargar PDF">&#8615; PDF</a>
                </div>
                @if($sends->isNotEmpty())
                <div style="margin-top:.5rem;display:flex;flex-wrap:wrap;gap:.35rem;">
                    @foreach($sends as $s)
                    <span style="background:#fff;border:1px solid #e0e7ff;padding:2px 8px;border-radius:4px;font-size:.7rem;color:#4338ca;">
                        {{ $s->channel === 'email' ? '📧' : ($s->channel === 'whatsapp' ? '💬' : '⬇') }}
                        {{ $s->channel_label }} {{ $s->sent_at->format('d/m H:i') }}
                        @if($s->email_opened_at) <span style="color:#059669;font-weight:700;">✓ Abierto</span> @endif
                        @if($s->pdf_viewed_at) <span style="color:#059669;font-weight:700;">· PDF visto ×{{ $s->pdf_view_count }}</span> @endif
                    </span>
                    @endforeach
                </div>
                @else
                <div style="font-size:.72rem;color:#94a3b8;margin-top:.4rem;">Sin envíos registrados</div>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        {{-- General docs --}}
        {{-- Opiniones de Valor PDF --}}
        @php $valuacionDocs = $clientDocsAll->where('category', 'opinion_valor'); @endphp
        @if($valuacionDocs->isNotEmpty())
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted);margin-bottom:.5rem;margin-top:.25rem;">Opiniones de Valor</div>
        <div style="display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem;">
            @foreach($valuacionDocs as $doc)
            <div style="padding:.65rem .85rem;background:linear-gradient(135deg,#f0f9ff 0%,#f8fcff 100%);border:1px solid #bfdbfe;border-radius:var(--radius);">
                <div style="display:flex;align-items:center;gap:.6rem;">
                    <span style="font-size:1.1rem;">&#128200;</span>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:600;font-size:.85rem;">{{ $doc->label ?? $doc->file_name }}</div>
                        <div style="font-size:.72rem;color:var(--text-muted);">
                            {{ $doc->created_at->format('d/m/Y') }}
                            @if($doc->uploader) &middot; {{ $doc->uploader->name }}@endif
                            @if($doc->property) &middot; {{ $doc->property->title }}@endif
                        </div>
                    </div>
                    @if($doc->valuation_id)
                    <a href="{{ route('admin.valuations.show', $doc->valuation_id) }}" class="btn btn-sm btn-outline" style="flex-shrink:0;font-size:.72rem;">Ver →</a>
                    @endif
                    <a href="{{ route('admin.valuations.pdf', $doc->valuation_id ?? 0) }}" target="_blank" class="btn btn-sm btn-outline" style="flex-shrink:0;">&#8615; PDF</a>
                </div>
            </div>
            @endforeach
        </div>
        @endif

@include('clients._documentos_por_inmueble')

        @endif
        @include('rentals._doc_viewer')
        @include('documents._quick_upload')
    </div>
    </div>

    {{-- RIGHT: Sidebar --}}
    <div>
        {{-- Llamadas y recordatorios en la columna derecha (2026-12-20: arriba ocupaban todo el ancho) --}}
        {{-- 💬 Grupos de WhatsApp del cliente (los suyos, de sus leads y de sus operaciones): docs/funcionalidades/grupos-whatsapp.md --}}
        @include('partials._ya_lo_conociamos', ['telefono' => $client->phone ?? $client->whatsapp ?? null, 'email' => $client->email])
        @include('partials._grupo_whatsapp', ['para' => $client])
        @include('partials._llamadas', ['para' => $client])
        <div id="quick-rec" style="{{ \App\Support\Recordatorios::pendientes($client)->isEmpty() ? 'display:none' : '' }}">
            @include('partials._recordatorio', ['para' => $client])
        </div>
        {{-- Details — "Asignado a" es el responsable real (assigned_user_id); "Broker" casi nunca se llena --}}
        @php
            $R = \App\Support\ClienteResumen::class;
            $presupuesto = $R::presupuesto($client->budget_min, $client->budget_max);
            $origen = collect([$client->marketingChannel?->name, \App\Models\Captacion::SOURCES[$client->lead_source] ?? null])->filter()->unique()->implode(' · ');
        @endphp
        <div class="side-card">
            <div class="side-card-header">Información</div>
            <div class="side-card-body" style="padding:0.5rem 1rem;">
                <div class="side-card-row"><span class="label">Teléfono</span><span class="value">{{ $client->phone ?? '—' }}</span></div>
                @if($client->whatsapp && $client->whatsapp !== $client->phone)
                <div class="side-card-row"><span class="label">WhatsApp</span><span class="value">{{ $client->whatsapp }}</span></div>
                @endif
                @if($client->city)
                <div class="side-card-row"><span class="label">Ciudad</span><span class="value">{{ $client->city }}</span></div>
                @endif
                @if($client->property_type)
                <div class="side-card-row"><span class="label">Busca</span><span class="value">{{ $R::tipoInmueble($client->property_type) }}</span></div>
                @endif
                @if($presupuesto)
                <div class="side-card-row"><span class="label">Presupuesto</span><span class="value">{{ $presupuesto }}</span></div>
                @endif
                @if($client->search_urgency)
                <div class="side-card-row"><span class="label">Urgencia</span><span class="value">{{ $R::URGENCIA[$client->search_urgency] ?? $client->search_urgency }}</span></div>
                @endif
                <div class="side-card-row"><span class="label">Asignado a</span><span class="value">{{ $client->assignedUser->name ?? '—' }}</span></div>
                @if($client->broker)
                <div class="side-card-row"><span class="label">Broker</span><span class="value">{{ $client->broker->name }}</span></div>
                @endif
                @if($origen)
                <div class="side-card-row"><span class="label">Origen</span><span class="value">{{ $origen }}</span></div>
                @endif
                @if($client->marketingCampaign)
                <div class="side-card-row"><span class="label">Campaña</span><span class="value">{{ $client->marketingCampaign->name }}</span></div>
                @endif
                <div class="side-card-row"><span class="label">Registro</span><span class="value">{{ $client->created_at->translatedFormat('d M Y') }}</span></div>
                <div class="side-card-row"><span class="label">Actividad</span><span class="value">{{ $interactions->count() }} interacc. · {{ $emailsSent }} correos @if($emailsOpened)({{ $emailsOpened }} abiertos)@endif</span></div>
                @if($client->initial_notes)
                <div style="margin-top:.5rem;padding-top:.5rem;border-top:1px solid var(--border);">
                    <div class="label" style="font-size:.75rem;color:var(--text-muted);margin-bottom:.2rem;">Notas iniciales</div>
                    <div style="font-size:.8rem;line-height:1.45;white-space:pre-line;">{{ $client->initial_notes }}</div>
                </div>
                @endif
            </div>
        </div>

        {{-- Ficha Legal --}}
        <div class="side-card">
            <div class="side-card-header" style="display:flex;align-items:center;justify-content:space-between;">
                <span>Datos Legales</span>
                @php $lc = $client->legal_completeness; @endphp
                <span style="font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:12px;
                    background:{{ $lc >= 80 ? '#dcfce7' : ($lc >= 40 ? '#fef9c3' : '#fee2e2') }};
                    color:{{ $lc >= 80 ? '#166534' : ($lc >= 40 ? '#92400e' : '#991b1b') }};">
                    {{ $lc }}%
                </span>
            </div>
            <div class="side-card-body" style="padding:.5rem 1rem;">
                @if($client->is_company)
                <div class="side-card-row">
                    <span class="label">Empresa</span>
                    <span class="value" style="font-size:.77rem;font-weight:700;">🏢 {{ $client->company_name ?: '— sin razón social —' }}</span>
                </div>
                <div class="side-card-row">
                    <span class="label">Representante</span>
                    <span class="value" style="font-size:.77rem;">{{ ($client->first_name ? trim($client->first_name.' '.$client->last_name_paterno.' '.$client->last_name_materno) : null) ?: $client->name }}</span>
                </div>
                @elseif($client->first_name || $client->last_name_paterno)
                <div class="side-card-row">
                    <span class="label">Nombre legal</span>
                    <span class="value" style="font-size:.77rem;">{{ $client->full_name_legal }}</span>
                </div>
                @endif
                @if($client->curp)
                <div class="side-card-row">
                    <span class="label">CURP</span>
                    <span class="value" style="font-size:.75rem;font-family:monospace;letter-spacing:.5px;">
                        {{ $client->curp }}
                        @if($client->curp_verified_at)<span style="color:#166534;font-size:.65rem;"> ✓</span>@endif
                    </span>
                </div>
                @endif
                @if($client->rfc)
                <div class="side-card-row">
                    <span class="label">RFC</span>
                    <span class="value" style="font-size:.75rem;font-family:monospace;letter-spacing:.5px;">
                        {{ $client->rfc }}
                        @if($client->rfc_verified_at)<span style="color:#166534;font-size:.65rem;"> ✓</span>@endif
                    </span>
                </div>
                @endif
                @if($client->birth_date)
                <div class="side-card-row">
                    <span class="label">Nacimiento</span>
                    <span class="value">{{ $client->birth_date->format('d/m/Y') }}</span>
                </div>
                @endif
                @if($client->marital_status)
                <div class="side-card-row">
                    <span class="label">Estado civil</span>
                    <span class="value">{{ Str::title(str_replace('_',' ',$client->marital_status)) }}</span>
                </div>
                @endif
                @if($client->id_type && $client->id_number)
                <div class="side-card-row">
                    <span class="label">{{ $client->id_type }}</span>
                    <span class="value" style="font-size:.77rem;">{{ $client->id_number }}
                        @if($client->id_expiry && $client->id_expiry->isPast())
                        <span style="color:var(--danger);font-size:.65rem;"> ⚠ Vencida</span>
                        @endif
                    </span>
                </div>
                @endif
                @if($client->legal_address)
                <div class="side-card-row" style="flex-direction:column;align-items:flex-start;gap:.2rem;">
                    <span class="label">Domicilio legal</span>
                    <span style="font-size:.77rem;color:var(--text);line-height:1.4;">{{ $client->legal_address }}</span>
                </div>
                @endif
                @if(!$client->first_name && !$client->curp && !$client->rfc)
                <div style="text-align:center;padding:.5rem 0;font-size:.78rem;color:var(--text-muted);">
                    Faltan nombre legal, CURP y RFC para contratos. <a href="{{ route('clients.edit', ['client' => $client, 'seccion' => 'legales']) }}#legales" style="color:var(--primary);">Completar →</a>
                </div>
                @else
                <div style="margin-top:.5rem;padding-top:.5rem;border-top:1px solid var(--border);">
                    <a href="{{ route('clients.edit', ['client' => $client, 'seccion' => 'legales']) }}#legales" style="font-size:.78rem;color:var(--primary);">Editar datos legales →</a>
                </div>
                @endif
            </div>
        </div>

        {{-- Pausar envíos a este cliente (2026-12-07): ningún correo ni automatización mientras esté pausado --}}
        <div class="side-card" @if($client->envios_pausados_at) style="border-color:#fecaca;" @endif>
            <div class="side-card-header">{{ $client->envios_pausados_at ? '⏸ Envíos pausados' : 'Envíos a este cliente' }}</div>
            <div class="side-card-body" style="font-size:.78rem;">
                @if($client->envios_pausados_at)
                    <div style="color:#991b1b;margin-bottom:.4rem;">No le sale ningún correo (automático ni manual) ni automatización desde el {{ $client->envios_pausados_at->format('d/m/Y H:i') }}.@if($client->envios_pausados_motivo) Motivo: {{ $client->envios_pausados_motivo }}@endif</div>
                    <form method="POST" action="{{ route('clients.pausar-envios', $client) }}">@csrf<button class="btn btn-sm btn-outline" style="width:100%;">▶ Reanudar envíos</button></form>
                @else
                    <form method="POST" action="{{ route('clients.pausar-envios', $client) }}" style="display:flex;gap:.35rem;">@csrf
                        <input name="motivo" class="form-input" style="font-size:.74rem;flex:1;" placeholder="Motivo (opcional)">
                        <button class="btn btn-sm btn-outline" style="white-space:nowrap;">⏸ Pausar envíos</button>
                    </form>
                    <div style="color:var(--text-muted);margin-top:.3rem;">Detiene correos y automatizaciones a este cliente hasta que lo reanudes.</div>
                @endif
            </div>
        </div>

        {{-- Portal Access (admin) --}}
        @if(auth()->user() && auth()->user()->role === 'admin')
        <div class="side-card">
            <div class="side-card-header">Portal del Cliente</div>
            <div class="side-card-body">
                @if(in_array('renta_inquilino', $client->interest_types ?? []))
                <div style="display:flex;gap:0.4rem;margin-bottom:0.4rem;">
                    <form method="POST" action="{{ route('clients.send-tenant-checklist', $client) }}" style="flex:1;">
                        @csrf
                        <button class="btn btn-sm btn-primary" style="width:100%;background:#7c3aed;border-color:#7c3aed;">✉️ Checklist</button>
                    </form>
                    <form method="POST" action="{{ route('clients.send-tenant-checklist-whatsapp', $client) }}" style="flex:1;" target="_blank">
                        @csrf
                        <button class="btn btn-sm btn-outline" style="width:100%;border-color:#25D366;color:#128C4A;">💬 WhatsApp</button>
                    </form>
                </div>
                <p style="font-size:0.72rem;color:var(--text-muted);margin:0 0 0.75rem;line-height:1.4;padding-bottom:0.75rem;border-bottom:1px solid var(--border);">
                    {{ $client->user_id ? 'Ya tiene portal — le reenvía la lista de documentos con el link de acceso.' : 'Crea su acceso al portal y le manda la lista de documentos que necesita subir.' }}
                </p>
                @endif
                @if($client->user_id)
                    @php $portalUser = \App\Models\User::find($client->user_id); @endphp
                    <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                        <span style="width:8px; height:8px; border-radius:50%; background:{{ $portalUser && $portalUser->is_active ? 'var(--success)' : 'var(--danger)' }};"></span>
                        <span style="font-size:0.82rem; font-weight:500;">{{ $portalUser && $portalUser->is_active ? 'Acceso activo' : 'Acceso desactivado' }}</span>
                    </div>
                    <form method="POST" action="{{ route('clients.preview-portal', $client) }}" style="margin-bottom:0.4rem;" target="_blank">
                        @csrf
                        <button class="btn btn-sm btn-outline" style="width:100%;">&#128065; Ver su portal</button>
                    </form>
                    <div style="display:flex;gap:0.4rem;">
                        <form method="POST" action="{{ route('clients.resend-invitation', $client) }}" style="flex:1;">
                            @csrf
                            <button class="btn btn-sm btn-outline" style="width:100%;">✉️ Reenviar acceso</button>
                        </form>
                        <form method="POST" action="{{ route('clients.send-portal-invitation-whatsapp', $client) }}" style="flex:1;" target="_blank">
                            @csrf
                            <button class="btn btn-sm btn-outline" style="width:100%;border-color:#25D366;color:#128C4A;">💬 WhatsApp</button>
                        </form>
                    </div>
                    <details class="portal-mas">
                        <summary>Más opciones del portal</summary>
                    <p style="font-size:0.68rem;color:var(--text-muted);margin:0.4rem 0;">"Ver portal como…" no manda ningún correo: entras tú a su sesión para revisar cómo lo ve.</p>
                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                        <form method="POST" action="{{ route('clients.toggle-portal', $client) }}">@csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline">{{ $portalUser && $portalUser->is_active ? 'Desactivar' : 'Activar' }}</button>
                        </form>
                        <form method="POST" action="{{ route('clients.delete-portal', $client) }}" onsubmit="return confirm('Eliminar acceso al portal?')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('clients.reset-legal-acceptance', $client) }}" style="margin-top:0.4rem;" onsubmit="return confirm('¿Resetear la aceptación de aviso de privacidad y confidencialidad de este cliente? La próxima vez que entre al portal (o que lo veas con \'Ver portal como...\') le volverá a pedir aceptar.')">
                        @csrf
                        <button class="btn btn-sm btn-outline" style="width:100%;">↺ Resetear aceptación legal</button>
                    </form>
                    <p style="font-size:0.68rem;color:var(--text-muted);margin-top:0.3rem;">Para volver a probar la pantalla de "he leído y acepto" cuantas veces necesites.</p>
                    <div class="portal-section" style="margin-top:0.75rem;">
                        <div style="font-size:0.78rem; font-weight:500; margin-bottom:0.35rem;">Resetear contrasena</div>
                        <form method="POST" action="{{ route('clients.reset-portal-password', $client) }}" style="display:flex; gap:0.35rem;">
                            @csrf
                            <input type="password" name="new_password" class="form-input" placeholder="Nueva contrasena" required style="flex:1; font-size:0.82rem; padding:0.35rem 0.6rem;">
                            <button class="btn btn-sm btn-outline">Reset</button>
                        </form>
                    </div>
                    </details>
                @else
                    <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:0.5rem;">Sin acceso al portal</div>

                    {{-- Solicitudes de firma de Confidencialidad por Google Docs YA EN
                         CURSO (de antes de 2026-09-21) — ya no se crean nuevas (ver
                         nota abajo), pero estas 3 siguen necesitando poder avanzarse
                         hasta resolverse. --}}
                    @if($confidencialidadRequest && $confidencialidadRequest->status === 'draft')
                        <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.4rem;">
                            Contrato generado —
                            <a href="https://docs.google.com/document/d/{{ $confidencialidadRequest->file_id }}/edit" target="_blank" style="color:var(--primary);">Revisar en Drive</a>
                        </div>
                        <form method="POST" action="{{ route('admin.contrato.enviar', $confidencialidadRequest) }}" style="margin-bottom:0.5rem;">
                            @csrf
                            <button class="btn btn-sm btn-outline" style="width:100%;">Marcar como enviado al cliente</button>
                        </form>

                    @elseif($confidencialidadRequest && $confidencialidadRequest->status === 'pending')
                        <div style="display:flex; align-items:center; gap:0.4rem; margin-bottom:0.5rem;">
                            <span style="width:8px; height:8px; border-radius:50%; background:var(--warning);"></span>
                            <span style="font-size:0.78rem; color:var(--text-muted);">
                                Confidencialidad: Pendiente de firma —
                                <a href="https://docs.google.com/document/d/{{ $confidencialidadRequest->file_id }}/edit" target="_blank" style="color:var(--primary);">Ver doc</a>
                            </span>
                        </div>
                        <form method="POST" action="{{ route('admin.contrato.confirmar', $confidencialidadRequest) }}" onsubmit="return confirm('¿Confirmar que el cliente ya firmó el contrato? Esto creará su acceso al portal.')">
                            @csrf
                            <button class="btn btn-sm btn-primary" style="width:100%;">Confirmar firma recibida</button>
                        </form>
                    @endif

                    {{-- El Acuerdo de Confidencialidad ya no se firma por Google Docs
                         para clientes nuevos (2026-09-21): al crear el acceso, el
                         portal exige aceptarlo (junto con el Aviso de Privacidad)
                         por clic en el primer login — ver
                         EnsurePortalLegalAcceptance / config/portal.php. --}}
                    <div style="display:flex;gap:0.4rem;">
                        <form method="POST" action="{{ route('clients.create-portal', $client) }}" style="flex:1;">
                            @csrf
                            <button class="btn btn-sm btn-primary" style="width:100%;">✉️ Crear acceso (correo)</button>
                        </form>
                        <form method="POST" action="{{ route('clients.send-portal-invitation-whatsapp', $client) }}" style="flex:1;" target="_blank">
                            @csrf
                            <button class="btn btn-sm btn-outline" style="width:100%;border-color:#25D366;color:#128C4A;">💬 WhatsApp</button>
                        </form>
                    </div>
                    <p style="font-size:0.72rem;color:var(--text-muted);margin-top:0.4rem;line-height:1.4">Al entrar por primera vez, el portal le pedirá aceptar el Aviso de Privacidad y el Acuerdo de Confidencialidad antes de continuar.</p>

                    <details class="portal-mas">
                        <summary>Más opciones del portal</summary>
                    <form method="POST" action="{{ route('clients.preview-portal', $client) }}" style="margin-top:0.5rem;" target="_blank">
                        @csrf
                        <button class="btn btn-sm btn-outline" style="width:100%;">&#128065; Activar y ver portal (sin enviar correo)</button>
                    </form>
                    <p style="font-size:0.68rem;color:var(--text-muted);margin-top:0.3rem;">Crea el acceso en silencio y entras tú a revisarlo. El cliente no se entera hasta que le mandes el link de activación por separado.</p>
                    </details>
                @endif
            </div>
        </div>
        @endif

        {{-- Danger zone --}}
        <div class="side-card" style="border-color:rgba(239,68,68,0.2);">
            <div class="side-card-body" style="text-align:center;">
                <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('Eliminar este cliente permanentemente?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline" style="width:100%;color:var(--danger);border-color:rgba(239,68,68,0.35);">Eliminar cliente</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Filtros de Actividad (data-grupo en cada timeline-item, lo pone ClientController::show)
document.querySelectorAll('.act-filtro').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var g = btn.dataset.grupo;
        document.querySelectorAll('.act-filtro').forEach(function (b) { b.classList.toggle('active', b === btn); });
        document.querySelectorAll('#tab-timeline .timeline-item').forEach(function (it) {
            it.style.display = (g === 'todo' || it.dataset.grupo === g) ? '' : 'none';
        });
    });
});

function switchTab(tab) {
    document.querySelectorAll('.cli-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-panel').forEach(function(p) { p.classList.remove('active'); });
    document.getElementById('tab-' + tab).classList.add('active');
    var btn = (window.event && window.event.currentTarget && window.event.currentTarget.classList) ? window.event.currentTarget
        : document.querySelector(".cli-tab[onclick*=\"'" + tab + "'\"]");
    if (btn) btn.classList.add('active');
}
// Liga "Ver ficha →" desde un trato (…/clients/5#documentos) y regreso tras subir: abre la pestaña Documentos
if (location.hash === '#documentos' && document.getElementById('tab-documents')) { switchTab('documents'); }
// ✉️ Correo: liga de la campanita, del historial («leer y responder») o al volver de enviar (…/clients/5#correo)
function irACorreo() { switchTab('emails'); setTimeout(function () { var c = document.getElementById('correo'); if (c) c.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50); }
if (location.hash === '#correo') { irACorreo(); }
document.addEventListener('click', function (e) { var a = e.target.closest('a[href="#correo"]'); if (a) { e.preventDefault(); irACorreo(); } });

// @mention autocomplete
var noteInput = document.getElementById('noteInput');
var mentionDropdown = document.getElementById('mentionDropdown');
var mentionSearch = '';
var mentionStart = -1;

if (noteInput) {
    noteInput.addEventListener('input', function(e) {
        var val = this.value;
        var pos = this.selectionStart;
        var before = val.substring(0, pos);
        var atIdx = before.lastIndexOf('@');

        if (atIdx >= 0 && (atIdx === 0 || before[atIdx - 1] === ' ' || before[atIdx - 1] === '\n')) {
            mentionSearch = before.substring(atIdx + 1);
            mentionStart = atIdx;
            if (mentionSearch.length >= 1) {
                fetchMentions(mentionSearch);
            } else {
                mentionDropdown.style.display = 'none';
            }
        } else {
            mentionDropdown.style.display = 'none';
        }
    });

    noteInput.addEventListener('keydown', function(e) {
        if (mentionDropdown.style.display === 'block') {
            var items = mentionDropdown.querySelectorAll('.mention-option');
            var active = mentionDropdown.querySelector('.mention-option.active');
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!active && items.length) { items[0].classList.add('active'); return; }
                if (!active) return;
                active.classList.remove('active');
                var idx = Array.from(items).indexOf(active);
                var next = e.key === 'ArrowDown' ? (idx + 1) % items.length : (idx - 1 + items.length) % items.length;
                items[next].classList.add('active');
            } else if ((e.key === 'Enter' || e.key === 'Tab') && active) {
                e.preventDefault();
                insertMention(active.dataset.name);
            } else if (e.key === 'Escape') {
                mentionDropdown.style.display = 'none';
            }
        }
    });
}

function fetchMentions(query) {
    fetch('/api/users/search?q=' + encodeURIComponent(query), {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    })
    .then(function(r) { return r.json(); })
    .then(function(users) {
        if (!users.length) { mentionDropdown.style.display = 'none'; return; }
        var html = '';
        users.forEach(function(u) {
            html += '<div class="mention-option" data-name="' + u.name + (u.last_name ? ' ' + u.last_name : '') + '" onclick="insertMention(this.dataset.name)">' + u.name + (u.last_name ? ' ' + u.last_name : '') + ' <span style="color:var(--text-muted); font-size:0.72rem;">(' + u.role + ')</span></div>';
        });
        mentionDropdown.innerHTML = html;
        mentionDropdown.style.display = 'block';
    })
    .catch(function() { mentionDropdown.style.display = 'none'; });
}

function insertMention(name) {
    var val = noteInput.value;
    var before = val.substring(0, mentionStart);
    var after = val.substring(noteInput.selectionStart);
    noteInput.value = before + '@' + name + ' ' + after;
    noteInput.focus();
    var newPos = mentionStart + name.length + 2;
    noteInput.setSelectionRange(newPos, newPos);
    mentionDropdown.style.display = 'none';
}
</script>
@endsection
