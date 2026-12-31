@extends('layouts.app-sidebar')
@section('title', $operation->client->name ?? 'Operacion #' . $operation->id)

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
/* ===== HERO CARD ===== */
.hero-card {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    overflow: hidden; margin-bottom: 1.25rem;
}
.hero-top {
    display: flex; align-items: center; gap: 1rem;
    padding: 1rem 1.25rem; position: relative;
}
.hero-temp-bar { position: absolute; top: 0; left: 0; right: 0; height: 3px; }
.hero-temp-bar.hot { background: #ef4444; }
.hero-temp-bar.warm { background: #f59e0b; }
.hero-temp-bar.cold { background: #3b82f6; }
.hero-avatar {
    width: 52px; height: 52px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; font-weight: 700; color: #fff; flex-shrink: 0;
}
.hero-info { flex: 1; min-width: 0; }
.hero-name { font-size: 1.15rem; font-weight: 700; color: var(--text); }
.hero-sub {
    font-size: 0.82rem; color: var(--text-muted); margin-top: 0.1rem;
    display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;
}
.hero-badges { display: flex; gap: 0.3rem; flex-shrink: 0; }

/* Action Buttons */
.hero-actions {
    display: flex; gap: 0.35rem; padding: 0 1.25rem 1rem;
}
.action-btn {
    flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.4rem;
    padding: 0.6rem 0.5rem; border-radius: var(--radius);
    font-size: 0.82rem; font-weight: 600; cursor: pointer;
    border: 1.5px solid var(--border); background: var(--card); color: var(--text);
    transition: all 0.15s; text-decoration: none;
}
.action-btn:hover { border-color: var(--primary); color: var(--primary); }
.action-btn.wa { color: #25d366; border-color: #25d366; background: rgba(37,211,102,0.04); }
.action-btn.wa:hover { background: #25d366; color: #fff; }
.action-btn.phone { color: #3b82f6; border-color: #3b82f6; background: rgba(59,130,246,0.04); }
.action-btn.phone:hover { background: #3b82f6; color: #fff; }
.action-btn-icon { font-size: 1.1rem; }

/* ===== STEPPER ===== */
.stepper {
    display: flex; align-items: center; gap: 0;
    padding: 0 1.25rem 1rem; overflow-x: auto;
}
.step {
    display: flex; align-items: center; gap: 0.35rem;
    padding: 0.3rem 0.5rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600;
    white-space: nowrap; transition: all 0.15s;
    color: var(--text-muted); background: transparent;
}
.step.completed { color: var(--success); }
.step.current {
    background: var(--primary); color: #fff;
    padding: 0.3rem 0.7rem;
    box-shadow: 0 2px 8px rgba(102,126,234,0.3);
}
.step.future { opacity: 0.4; }
.step-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.step.completed .step-dot { background: var(--success); }
.step.current .step-dot { background: #fff; }
.step.future .step-dot { background: var(--border); }
.step-arrow { color: var(--border); font-size: 0.65rem; margin: 0 0.1rem; flex-shrink: 0; }

/* ===== ADVANCE BAR ===== */
.advance-bar {
    display: flex; align-items: center; gap: 0.5rem;
    padding: 0.65rem 1.25rem; border-top: 1px solid var(--border);
    background: var(--bg);
}
.advance-bar .progress-text {
    font-size: 0.75rem; color: var(--text-muted); white-space: nowrap;
}
.advance-bar .progress-fill {
    flex: 1; height: 5px; background: var(--border); border-radius: 3px; overflow: hidden;
}
.advance-bar .progress-fill-inner { height: 100%; border-radius: 3px; transition: width 0.3s; }
.advance-btn {
    padding: 0.4rem 1rem; border-radius: var(--radius);
    font-size: 0.8rem; font-weight: 700; color: #fff;
    background: var(--primary); border: none; cursor: pointer;
    transition: all 0.15s; white-space: nowrap;
}
.advance-btn:hover { opacity: 0.9; box-shadow: 0 2px 8px rgba(102,126,234,0.3); }

/* ===== LAYOUT ===== */
.op-layout { display: grid; grid-template-columns: 1fr 320px; gap: 1.25rem; align-items: start; }
@media (max-width: 1024px) { .op-layout { grid-template-columns: 1fr; } }

/* ===== QUICK NOTE ===== */
.quick-note {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 0.85rem 1rem; margin-bottom: 1.25rem;
}
.quick-note-form { display: flex; gap: 0.5rem; align-items: flex-end; }
.quick-note-form textarea {
    flex: 1; width: 100%; box-sizing: border-box; resize: none; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 0.5rem 0.65rem; font-size: 0.85rem; font-family: inherit;
    background: var(--bg); color: var(--text); min-height: 38px; max-height: 100px;
    transition: border-color 0.15s;
}
.quick-note-form textarea:focus { outline: none; border-color: var(--primary); }

/* ===== TABS ===== */
.tab-bar {
    display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 1.25rem;
    overflow-x: auto;
}
.tab-btn {
    padding: 0.55rem 0.85rem; font-size: 0.82rem; font-weight: 500;
    color: var(--text-muted); background: none; border: none; cursor: pointer;
    border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s;
    white-space: nowrap; display: flex; align-items: center; gap: 0.3rem;
}
.tab-btn:hover { color: var(--text); }
.tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
.tab-count {
    font-size: 0.68rem; font-weight: 700; background: var(--bg);
    padding: 0.05rem 0.35rem; border-radius: 8px; color: var(--text-muted);
}
.tab-btn.active .tab-count { background: rgba(102,126,234,0.1); color: var(--primary); }
.tab-content { display: none; }
.tab-content.active { display: block; }

/* ===== TIMELINE ===== */
.timeline { position: relative; padding-left: 24px; }
.timeline::before { content: ''; position: absolute; left: 8px; top: 0; bottom: 0; width: 2px; background: var(--border); }
.timeline-item { position: relative; margin-bottom: 1rem; }
.timeline-dot {
    position: absolute; left: -20px; top: 4px; width: 14px; height: 14px; border-radius: 50%;
    border: 2px solid var(--card); z-index: 1;
}
.timeline-content {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 0.65rem 0.85rem;
}
.timeline-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.2rem; }
.timeline-type { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.timeline-date { font-size: 0.7rem; color: var(--text-muted); }
.timeline-body { font-size: 0.85rem; line-height: 1.5; }
.timeline-meta { font-size: 0.7rem; color: var(--text-muted); margin-top: 0.25rem; }

/* ===== SIDEBAR ===== */
.info-panel { position: sticky; top: 1rem; }
/* Compraventa con el formato del trato de renta (2026-12-30): columna del trato a la IZQUIERDA, pestañas a la derecha */
.op-trato { grid-template-columns: 320px 1fr; }
.op-trato > .info-panel { order: -1; position: static; display: flex; flex-direction: column; }
.op-trato > .info-panel > * { margin-bottom: 0.75rem; }
.tr-etapas { display: flex; gap: 3px; margin-bottom: .45rem; }
.tr-etapas span { flex: 1; height: 6px; border-radius: 3px; background: var(--border); }
.tr-etapas span.hecha { background: var(--primary); }
.tr-etapas span.actual { background: var(--primary); opacity: .6; }
.venta-promo > summary { cursor: pointer; padding: .7rem .85rem; font-size: .82rem; font-weight: 700; }
.venta-promo .card { box-shadow: none; }
@media (max-width: 1024px) { .op-trato { grid-template-columns: 1fr; } }
.info-section {
    padding: 0.75rem 0; border-bottom: 1px solid var(--border);
}
.info-section:last-child { border-bottom: none; }
.info-label {
    font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.04em; color: var(--text-muted); margin-bottom: 0.5rem;
}
.info-row { display: flex; justify-content: space-between; padding: 0.25rem 0; font-size: 0.82rem; }
.info-row .lbl { color: var(--text-muted); }
.info-row .val { font-weight: 500; text-align: right; max-width: 60%; }
.info-row .val a { color: var(--primary); }
.info-stat-grid {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; text-align: center;
}
.info-stat-val { font-size: 1.05rem; font-weight: 700; color: var(--text); }
.info-stat-lbl { font-size: 0.65rem; color: var(--text-muted); }

/* ===== CHECKLIST ===== */
.checklist-item { display: flex; align-items: flex-start; gap: 0.5rem; padding: 0.3rem 0; font-size: 0.82rem; }
.checklist-item label { cursor: pointer; flex: 1; line-height: 1.4; }
.checklist-item input[type="checkbox"] { margin-top: 3px; cursor: pointer; accent-color: var(--primary); }
.checklist-item.completed label { text-decoration: line-through; opacity: 0.5; }
.checklist-meta { font-size: 0.65rem; color: var(--text-muted); margin-left: 1.25rem; }
.stage-checklist-group { margin-bottom: 1rem; }
.stage-checklist-header {
    display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.65rem;
    background: var(--bg); border-radius: var(--radius); margin-bottom: 0.35rem;
}
.stage-checklist-header .stage-label { font-size: 0.82rem; font-weight: 600; flex: 1; display: flex; align-items: center; gap: 0.35rem; }
.stage-checklist-header .stage-count { font-size: 0.7rem; color: var(--text-muted); }
.stage-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.checklist-item.locked { opacity: 0.35; pointer-events: none; }
.checklist-item.past { opacity: 0.5; }

/* ===== DOCUMENTS ===== */
.doc-item {
    display: flex; align-items: center; gap: 0.65rem; padding: 0.65rem 0.85rem;
    border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 0.4rem; background: var(--card);
}
.doc-icon { font-size: 1.3rem; flex-shrink: 0; }
.doc-info { flex: 1; overflow: hidden; }
.doc-name { font-size: 0.82rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.doc-meta { font-size: 0.7rem; color: var(--text-muted); }
.doc-actions { display: flex; gap: 0.2rem; flex-shrink: 0; }

/* ===== MENTION ===== */
.mention-dropdown {
    position: absolute; left: 0; right: 0; top: 100%; background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); box-shadow: 0 6px 20px rgba(0,0,0,0.1); z-index: 100; max-height: 200px; overflow-y: auto;
}
.mention-item { display: flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.65rem; cursor: pointer; font-size: 0.82rem; transition: background 0.1s; }
.mention-item:hover, .mention-item.selected { background: var(--bg); }
.mention-item .m-avatar {
    width: 26px; height: 26px; border-radius: 50%; background: var(--primary); color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 0.65rem; font-weight: 600; flex-shrink: 0; overflow: hidden;
}
.mention-item .m-avatar img { width: 100%; height: 100%; object-fit: cover; }
.mention-item .m-name { font-weight: 500; }
.mention-item .m-title { font-size: 0.7rem; color: var(--text-muted); }

/* ===== STAGE CHANGE ===== */
.stage-change-row {
    display: flex; gap: 0.4rem; align-items: center;
}

@media (max-width: 768px) {
    .hero-actions { flex-wrap: wrap; }
    .action-btn { flex: 0 0 calc(50% - 0.175rem); }
    .stepper { padding: 0 0.75rem 0.75rem; }
    .tab-bar { gap: 0; }
    .tab-btn { padding: 0.45rem 0.6rem; font-size: 0.78rem; }
}
@endsection

@section('content')
@php
    $client = $operation->client;
    $temp = $client->lead_temperature ?? '';
    $phone = $client->whatsapp ?: ($client->phone ?? '');
    $waLink = $phone ? 'https://wa.me/52' . preg_replace('/\D/', '', $phone) : '';
    $telLink = $phone ? 'tel:' . $phone : '';
    $initials = collect(explode(' ', $client->name ?? '?'))->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
    $avatarBg = match($temp) { 'hot' => '#ef4444', 'warm' => '#f59e0b', 'cold' => '#3b82f6', default => 'var(--primary)' };
    $availableStages = $operation->getAvailableStages();
    $stageKeys = array_keys($availableStages);
    $currentIdx = array_search($operation->stage, $stageKeys);
    $nextStage = $operation->getNextStage();
    $currentItems = $operation->checklistItems->where('stage', $operation->stage)->sortBy('id');
    $clCompleted = $currentItems->where('is_completed', true)->count();
    $clTotal = $currentItems->count();
    $clPct = $clTotal > 0 ? round(($clCompleted / $clTotal) * 100) : 0;
    // Compraventa con el MISMO formato que el trato de renta (2026-12-30, docs/funcionalidades/trato-venta-formato-renta.md):
    // encabezado + franja de datos + «Para escriturar te falta» + columna izquierda + pestañas en el orden de renta.
    $esVenta = $operation->type === 'venta';
    $ofertaAceptada = $esVenta ? $operation->purchaseOffers->where('status', 'accepted')->sortByDesc('id')->first() : null;
@endphp

@if($esVenta)
@include('operations._venta_encabezado')
@if(\App\Support\RutaEscritura::aplica($operation))
@include('operations._ruta_escritura')
@endif
@else
{{-- ===== HERO CARD ===== --}}
<div class="hero-card">
    <div class="hero-top">
        <div class="hero-temp-bar {{ $temp ?: 'none' }}"></div>
        <div class="hero-avatar" style="background:{{ $avatarBg }}">
            @if($client?->photo)
                <img src="{{ asset('storage/' . $client->photo) }}" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
            @else
                {{ $initials }}
            @endif
        </div>
        <div class="hero-info">
            <div class="hero-name">{{ $client->name ?? 'Sin cliente' }}</div>
            <div class="hero-sub">
                @if($operation->property)
                    {{ Str::limit($operation->property->title, 35) }}
                @endif
                @if($phone)
                    <span style="color:var(--text-muted);">&middot; {{ $phone }}</span>
                @endif
            </div>
        </div>
        <div class="hero-badges">
            @if($operation->type === 'captacion')
                <span class="badge" style="background:rgba(20,184,166,0.1); color:#14b8a6;">{{ $operation->type_label }}</span>
            @elseif($operation->type === 'venta')
                <span class="badge badge-blue">{{ $operation->type_label }}</span>
            @else
                <span class="badge" style="background:#f3f0ff; color:#6d28d9;">{{ $operation->type_label }}</span>
            @endif
            @if($operation->amount)
                <span class="badge badge-green" style="font-weight:700;">${{ number_format($operation->amount, 0) }}</span>
            @elseif($operation->monthly_rent)
                <span class="badge badge-green" style="font-weight:700;">${{ number_format($operation->monthly_rent, 0) }}/mes</span>
            @endif
        </div>
    </div>

    {{-- Action Buttons --}}
    <div class="hero-actions">
        @if($waLink)
        <a href="{{ $waLink }}" target="_blank" class="action-btn wa">
            <span class="action-btn-icon">&#128172;</span> WhatsApp
        </a>
        @endif
        @if($telLink)
        <a href="{{ $telLink }}" class="action-btn phone">
            <span class="action-btn-icon">&#128222;</span> Llamar
        </a>
        @endif
        @if($client)
        <a href="{{ route('clients.show', $client->id) }}" class="action-btn">
            <span class="action-btn-icon">&#128100;</span> Perfil
        </a>
        @endif
        @if($operation->property)
        <a href="{{ route('properties.show', $operation->property_id) }}" class="action-btn">
            <span class="action-btn-icon">&#127968;</span> Propiedad
        </a>
        @endif
        {{-- Navegación y «Más acciones» dentro de la tarjeta (antes, fila suelta arriba) --}}
        <div class="hero-nav">
            <a href="{{ route('operations.edit', $operation) }}">&#9998; Editar</a>
            <a href="{{ route('operations.index', in_array($operation->type, ['venta', 'comprador', 'inquilino', 'renta']) ? ['type' => $operation->type] : []) }}">&#8592; Tablero</a>
            {{-- Cerrar con motivo (nunca borra) — Vender Fase 2 --}}
            @if($operation->status === 'active' && in_array($operation->type, ['venta', 'comprador']))
            @php $motivosCierre = $operation->type === 'comprador' ? \App\Http\Controllers\OperationController::MOTIVOS_CIERRE_COMPRADOR : \App\Http\Controllers\OperationController::MOTIVOS_CIERRE; @endphp
            <details class="hero-mas">
                <summary>Más acciones ▾</summary>
                <form method="POST" action="{{ route('operations.cerrar', $operation->id) }}" class="hero-mas-menu"
                      onsubmit="return confirm('¿Cerrar? Sale del tablero; no se borra.');">
                    @csrf
                    <label class="form-label" style="font-size:.75rem;">¿Por qué se cierra?</label>
                    <select name="motivo" class="form-select" style="width:100%; margin-bottom:.4rem;">
                        @foreach($motivosCierre as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                    <input type="text" name="nota" class="form-input" maxlength="500" placeholder="Nota (opcional)" style="width:100%; margin-bottom:.5rem;">
                    <button class="btn btn-sm" style="background:#dc2626; color:#fff; width:100%;">Cerrar {{ $operation->type === 'comprador' ? 'búsqueda' : 'operación' }}</button>
                </form>
            </details>
            @endif
        </div>
    </div>

    {{-- Stage Stepper --}}
    <div class="stepper">
        @foreach($stageKeys as $i => $sk)
            @if($i > 0) <span class="step-arrow">&#9656;</span> @endif
            <div class="step {{ $i < $currentIdx ? 'completed' : ($i === $currentIdx ? 'current' : 'future') }}">
                <span class="step-dot"></span>
                {{ $availableStages[$sk] }}
            </div>
        @endforeach
    </div>

    {{-- Advance Bar --}}
    <div class="advance-bar">
        <span class="progress-text">{{ $clCompleted }}/{{ $clTotal }} checklist</span>
        <div class="progress-fill">
            <div class="progress-fill-inner" style="width:{{ $clPct }}%; background:{{ $operation->stage_color }};"></div>
        </div>
        @if($nextStage)
        <form method="POST" action="{{ route('operations.update-stage', $operation->id) }}" style="display:inline;">
            @csrf @method('PATCH')
            <input type="hidden" name="stage" value="{{ $nextStage }}">
            <button type="submit" class="advance-btn">{{ \App\Models\Operation::STAGES[$nextStage] ?? $nextStage }} &#8594;</button>
        </form>
        @else
        <span style="font-size:0.78rem; color:var(--success); font-weight:600;">Ultima etapa</span>
        @endif
    </div>
</div>
@endif

<div class="op-layout {{ $esVenta ? 'op-trato' : '' }}">
    {{-- ===== LEFT: Tabs ===== --}}
    <div>
        {{-- Quick Note --}}
        <div class="quick-note">
            <form method="POST" action="{{ route('operations.comments.store', $operation->id) }}" class="quick-note-form">
                @csrf
                <div style="flex:1; position:relative;">
                    <textarea name="body" class="mention-input" rows="1" required placeholder="Nota rapida... @ para mencionar"
                        oninput="this.style.height=''; this.style.height=Math.min(this.scrollHeight,100)+'px'"></textarea>
                    <div class="mention-dropdown" style="display:none;"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
            </form>
        </div>

        {{-- Tabs --}}
        <div class="tab-bar">
            @if($esVenta)
            {{-- Mismo orden y nombres que el trato de renta: Timeline · Documentos · Oferta (= Investigación) · Contratos · Tareas.
                 Las notas ya salen en el Timeline; el checklist por etapa vive en la columna izquierda. --}}
            <button class="tab-btn active" onclick="switchTab('timeline', this)">Timeline</button>
            <button class="tab-btn" onclick="switchTab('documents', this)">Documentos ({{ $operation->documents->count() }})</button>
            <button class="tab-btn" onclick="switchTab('oferta', this)" style="{{ in_array($operation->stage, ['candidatos', 'oferta_aceptada'], true) ? 'color:var(--primary);font-weight:600;' : '' }}">Oferta ({{ $operation->purchaseOffers->count() }})</button>
            <button class="tab-btn" onclick="switchTab('contracts', this)">Contratos ({{ $operation->contracts->count() }})</button>
            <button class="tab-btn" onclick="switchTab('tasks', this)">Tareas ({{ $operation->tasks->count() }})</button>
            @else
            <button class="tab-btn active" onclick="switchTab('timeline', this)">Historial</button>
            <button class="tab-btn" onclick="switchTab('checklist', this)">Checklist <span class="tab-count">{{ $progress['completed'] ?? 0 }}/{{ $progress['total'] ?? 0 }}</span></button>
            <button class="tab-btn" onclick="switchTab('documents', this)">Docs <span class="tab-count">{{ $operation->documents->count() }}</span></button>
            <button class="tab-btn" onclick="switchTab('contracts', this)">Contratos <span class="tab-count">{{ $operation->contracts->count() }}</span></button>
            @if($operation->type === 'renta')
            <button class="tab-btn" onclick="switchTab('poliza', this)">Poliza</button>
            @endif
            <button class="tab-btn" onclick="switchTab('tasks', this)">Tareas <span class="tab-count">{{ $operation->tasks->count() }}</span></button>
            <button class="tab-btn" onclick="switchTab('notes', this)">Notas <span class="tab-count">{{ $operation->comments->count() }}</span></button>
            @endif
        </div>

        {{-- TAB: Timeline --}}
        <div class="tab-content active" id="tab-timeline">
            @if($timeline->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <p style="font-size:2rem; margin-bottom:0.5rem;">&#128221;</p>
                    <p>Sin actividad registrada.</p>
                </div>
            @else
                <div class="timeline">
                    @foreach($timeline as $event)
                    <div class="timeline-item">
                        <div class="timeline-dot" style="background: {{ $event['color'] }};"></div>
                        <div class="timeline-content">
                            <div class="timeline-header">
                                <span class="timeline-type" style="color: {{ $event['color'] }};">{{ $event['type_label'] }}</span>
                                <span class="timeline-date">{{ $event['date']->format('d/m H:i') }}</span>
                            </div>
                            <div class="timeline-body">{!! $event['body'] !!}</div>
                            @if(!empty($event['meta']))
                            <div class="timeline-meta">{!! $event['meta'] !!}</div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- TAB: Checklist --}}
        <div class="tab-content" id="tab-checklist">
            @php
                $itemsByStage = $operation->checklistItems->groupBy('stage');
            @endphp

            @foreach($availableStages as $stageKey => $stageLabel)
                @php
                    $stageIdx = array_search($stageKey, $stageKeys);
                    $stageItems = $itemsByStage->get($stageKey, collect())->sortBy('id');
                    $stageCompleted = $stageItems->where('is_completed', true)->count();
                    $stageTotal = $stageItems->count();
                    $stageColor = \App\Models\Operation::STAGE_COLORS[$stageKey] ?? '#94a3b8';
                    $isPast = $stageIdx < $currentIdx;
                    $isCurrent = $stageIdx === $currentIdx;
                    $isFuture = $stageIdx > $currentIdx;
                @endphp
                <div class="stage-checklist-group">
                    <div class="stage-checklist-header">
                        <div class="stage-label">
                            <span class="stage-dot" style="background: {{ $stageColor }};"></span>
                            {{ $stageLabel }}
                            @if($isPast) <span style="font-size:0.7rem; color:var(--success);">&#10003;</span> @endif
                        </div>
                        <span class="stage-count">
                            @if($stageTotal > 0) {{ $stageCompleted }}/{{ $stageTotal }} @else — @endif
                        </span>
                    </div>
                    @if($stageTotal > 0)
                    <div style="padding-left:0.5rem;">
                        @foreach($stageItems as $item)
                        <div class="checklist-item {{ $item->is_completed ? 'completed' : '' }} {{ $isPast ? 'past' : '' }} {{ $isFuture ? 'locked' : '' }}">
                            @if($isCurrent)
                                <form method="POST" action="{{ route('operations.checklist.toggle', [$operation->id, $item->id]) }}">
                                    @csrf @method('PATCH')
                                    <input type="checkbox" onchange="this.form.submit()" {{ $item->is_completed ? 'checked' : '' }}>
                                </form>
                            @else
                                <input type="checkbox" {{ $item->is_completed || $isPast ? 'checked' : '' }} disabled>
                            @endif
                            <label>{{ $item->template->title ?? $item->notes ?? 'Item' }}</label>
                        </div>
                        @if($item->is_completed && $item->completedByUser)
                        <div class="checklist-meta">{{ $item->completedByUser->name }} &middot; {{ $item->completed_at->format('d/m H:i') }}</div>
                        @endif
                        @endforeach
                    </div>
                    @endif
                </div>
            @endforeach

            @if($operation->checklistItems->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">Sin checklist configurado.</div>
            @endif
        </div>

        {{-- TAB: Documents --}}
        <div class="tab-content" id="tab-documents">

            {{-- Venta con varias personas por lado (2026-12-14, PartesOperacion) --}}
            @if(in_array($operation->type, ['venta', 'captacion'], true) && $operation->property)
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
                    <div><div style="font-size:0.82rem;font-weight:600;margin-bottom:.35rem;">👥 Vendedores</div>
                        <div style="font-size:.8rem;">{{ \App\Support\PartesOperacion::textoVendedores($operation, false) }}</div>
                        <a href="{{ route('properties.show', $operation->property) }}#duenos" style="font-size:.75rem;">Editar dueños en la ficha del inmueble →</a></div>
                    <div><div style="font-size:0.82rem;font-weight:600;margin-bottom:.35rem;">🤝 Compradores</div>
                        @include('partials._partes-operacion', ['modo' => 'compradores', 'operation' => $operation])</div>
                </div>
            </div>
            @endif

            @if($operation->type === 'renta' || ($operation->type === 'captacion' && $operation->target_type === 'renta'))
            @php
                $arrDocs = $operation->documents->where('category', 'contrato_exclusiva_renta')->sortByDesc('created_at');
                $arrMissing = \App\Services\AcuerdoRepresentacionRentaGeneratorService::missingOwnershipFields($operation->property);
            @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $arrDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Acuerdo de Representación (Renta)</span>
                        <div style="display:flex;gap:.4rem;">
                            <a href="{{ route('admin.documentos.contrato-exclusiva-renta.imprimible') }}" target="_blank" class="btn btn-sm btn-outline" title="Para llenar a mano con el propietario y capturar después">Versión imprimible</a>
                            @if(!$arrMissing)
                            <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('arr-form').style.display = document.getElementById('arr-form').style.display === 'none' ? 'block' : 'none';">
                                + Generar Acuerdo
                            </button>
                            @endif
                        </div>
                    </div>

                    @if($arrMissing)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Completa en la ficha del inmueble los datos de escritura antes de generar el Acuerdo (Declaración de Propiedad): <strong>{{ implode(', ', $arrMissing) }}</strong>.
                        @if($operation->property)<a href="{{ route('properties.edit', $operation->property_id) }}" target="_blank" style="color:var(--danger);text-decoration:underline;">Editar inmueble &rarr;</a>@endif
                    </p>
                    @endif

                    @if($arrDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($arrDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y') }}</span></div>
                                <div style="display:flex;align-items:center;gap:.5rem;">
                                    <a href="{{ route('operations.acuerdo-representacion-renta.pdf', $operation->id) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                                    @if($operation->type === 'renta' && $operation->stage === 'exclusiva')
                                    <form method="POST" action="{{ route('operations.acuerdo-representacion-renta.confirmar-firma', $operation->id) }}" style="display:inline;" onsubmit="return confirm('Marcar como firmado y avanzar a Mejoras?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm" style="background:#16a34a;color:#fff;">&#10003; Marcar firmado</button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @if($operation->type === 'captacion')
                    <p style="font-size:0.76rem;color:var(--text-muted);margin-top:.5rem;">Ya generado — marca "Generar el Acuerdo de Representación en el sistema" y, cuando el propietario lo firme, "Obtener la firma del Acuerdo de Representación" en la pestaña <a href="#" onclick="switchTab('checklist', document.querySelector('.tab-btn[onclick*=\'checklist\']')); return false;" style="color:var(--primary);">Checklist</a> de esta etapa.</p>
                    @endif
                    @endif

                    @if(!$arrMissing)
                    <form id="arr-form" method="POST" action="{{ route('operations.acuerdo-representacion-renta.generar', $operation->id) }}" style="display:none;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);">
                        @csrf
                        <div style="display:flex;gap:.5rem;align-items:flex-end;">
                            <div class="form-group" style="flex:1;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Vigencia (días)</label>
                                <input type="number" name="vigencia_dias" class="form-input" value="90" min="30" max="180">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
            @endif

            @php if ($esVenta) ob_start(); @endphp
            @if($operation->type === 'venta')
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $operation->purchaseOffers->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Carta Oferta de Compra</span>
                        <span style="display:flex;gap:.4rem;flex-wrap:wrap">
                        <button type="button" class="btn btn-sm btn-outline" onclick="var f=document.getElementById('oferta-firmada-form');f.style.display=f.style.display==='none'?'block':'none';" title="La que se firmó fuera del CRM (DocuSign o en papel)">📎 Subir oferta firmada</button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('offer-form').style.display = document.getElementById('offer-form').style.display === 'none' ? 'block' : 'none';">
                            + Generar oferta
                        </button>
                        </span>
                    </div>
                    @include('operations._oferta-firmada')

                    {{-- Oferta desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md) --}}
                    @if($operation->property_id)
                    @php $ofertaPortal = \App\Support\PortalOferta::compradores($operation); @endphp
                    <div style="margin:.6rem 0 .75rem;padding:.6rem .7rem;background:#eff6ff;border-radius:8px;font-size:.76rem;">
                        <div style="font-weight:600;margin-bottom:.3rem;">📱 Compradores que pueden hacer su oferta desde su Portal</div>
                        @forelse($ofertaPortal as $cp)
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.15rem 0;">
                                <span>{{ $cp->name }} @if(! $cp->user_id)<span style="color:#b45309;">· sin acceso al Portal</span>@endif</span>
                                <form method="POST" action="{{ route('operations.oferta-portal.quitar', [$operation->id, $cp->id]) }}" style="margin:0;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline" style="padding:.1rem .45rem;font-size:.7rem;">Quitar</button>
                                </form>
                            </div>
                            {{-- Acompañantes (papá, abogado…): ven su compra en su propio Portal, solo lectura --}}
                            @foreach(\App\Models\CompraAcompanante::with('acompanante')->where('comprador_id', $cp->id)->get() as $ac)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.1rem 0 .1rem 1rem;color:var(--text-muted);">
                                    <span>👀 {{ $ac->acompanante?->name }} · {{ $ac->relacion_label }}
                                        @if(! $ac->acompanante?->user_id)<a href="{{ route('clients.show', $ac->acompanante_id) }}" style="color:#b45309;">· falta darle acceso →</a>@endif</span>
                                    <form method="POST" action="{{ route('operations.acompanante.destroy', [$operation->id, $ac->id]) }}" style="margin:0;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline" style="padding:.1rem .45rem;font-size:.7rem;">Quitar</button>
                                    </form>
                                </div>
                            @endforeach
                        @empty
                            <div style="color:var(--text-muted);">Nadie todavía. Al habilitar a un cliente, ve este inmueble en su Portal con los lineamientos y genera su Carta Oferta; te llega el aviso y tú se la presentas al dueño.</div>
                        @endforelse
                        <form method="POST" action="{{ route('operations.oferta-portal.habilitar', $operation->id) }}" style="display:flex;gap:.4rem;margin-top:.45rem;">
                            @csrf
                            <select name="client_id" class="form-select" style="font-size:.76rem;padding:.25rem .4rem;" required>
                                <option value="">Elige al comprador…</option>
                                @foreach($clients->whereNotIn('id', $ofertaPortal->pluck('id')->push($operation->client_id)) as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary" style="white-space:nowrap;">Habilitar</button>
                        </form>
                        @if($ofertaPortal->isNotEmpty())
                        <details style="margin-top:.45rem;">
                            <summary style="cursor:pointer;font-weight:600;">👀 Agregar acompañante (papá, pareja, abogado): ve la compra en su Portal, sin firmar ni ofertar</summary>
                            <form method="POST" action="{{ route('operations.acompanante.store', $operation->id) }}" style="display:grid;grid-template-columns:1fr 1fr;gap:.35rem;margin-top:.4rem;">
                                @csrf
                                <select name="comprador_id" class="form-select" style="font-size:.76rem;" required>
                                    @foreach($ofertaPortal as $cp)<option value="{{ $cp->id }}">Acompaña a {{ $cp->name }}</option>@endforeach
                                </select>
                                <select name="relacion" class="form-select" style="font-size:.76rem;">
                                    @foreach(\App\Models\CompraAcompanante::RELACIONES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                </select>
                                <input name="name" class="form-input" style="font-size:.76rem;" placeholder="Nombre" required>
                                <input name="email" type="email" class="form-input" style="font-size:.76rem;" placeholder="Correo (para su acceso)" required>
                                <input name="phone" class="form-input" style="font-size:.76rem;" placeholder="WhatsApp (opcional)">
                                <button type="submit" class="btn btn-sm btn-primary">Agregar</button>
                            </form>
                            <div style="margin-top:.25rem;">Después, en su ficha: «💬 WhatsApp» (acceso al Portal). Si ya existe un cliente con ese correo, se usa ese.</div>
                        </details>
                        @endif
                        <div style="margin-top:.35rem;color:var(--text-muted);">¿Alguien no puede entrar? Genérale la oferta tú con <strong>+ Generar oferta</strong> e imprímela con <strong>Ver PDF</strong>, o usa la <a href="{{ route('admin.documentos.oferta-compra.imprimible') }}" target="_blank">versión en blanco para llenar a mano</a>.</div>
                    </div>
                    @endif

                    @if($operation->purchaseOffers->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($operation->purchaseOffers->sortByDesc('offered_at') as $offer)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                            <div>
                                <strong>{{ $offer->client?->name ?? 'Sin candidato vinculado' }}</strong> &middot; <strong>${{ number_format($offer->precio_ofertado) }}</strong>
                                @if($offer->firmada_path)<span class="badge badge-green" title="Firmada el {{ $offer->firmada_at?->format('d/m/Y') }}">✍️ Firmada · {{ \App\Support\OfertaAceptada::VIAS[$offer->firmada_via] ?? 'firma' }}</span>@endif
                                @if(in_array($offer->origen, ['portal', 'familiar'], true))<span class="badge badge-blue" title="Hecha en el Portal{{ $offer->confirmada_at ? ' el ' . $offer->confirmada_at->format('d/m/Y H:i') : '' }}">📱 Portal</span>@endif
                                @if($offer->forma_pago)<span style="color:var(--text-muted);"> &middot; {{ $offer->forma_pago }}</span>@endif
                                @foreach(\App\Support\RequisitosCompradores::alertasOferta($offer, $operation->property) as $rcA)
                                    <div style="margin-top:.25rem;color:#b91c1c;font-size:.72rem;font-weight:600;">⚠ {{ $rcA }}</div>
                                @endforeach
                                @php $resp = \App\Support\PortalOferta::respaldo($offer->client); @endphp
                                @if($offer->client)
                                <div style="margin-top:.2rem;display:flex;flex-wrap:wrap;gap:.3rem;font-size:.7rem;">
                                    <span style="color:{{ $resp['id'] ? '#166534' : '#b45309' }};">{{ $resp['id'] ? '✓ Identificado' . ($resp['id'] === 'revision' ? ' (por revisar)' : '') : '⚠ Sin identificación' }}</span>
                                    <span style="color:{{ $resp['fondos'] ? '#166534' : '#b45309' }};">· {{ $resp['fondos'] ? '✓ Comprobó cómo paga' . ($resp['fondos'] === 'revision' ? ' (por revisar)' : '') : '⚠ Sin comprobar cómo paga' }}</span>
                                    @if($offer->origen !== 'portal' && $offer->status === 'pending')
                                        <span style="color:{{ $offer->confirmada_at ? '#166534' : '#b45309' }};">· {{ $offer->hecha_por ? '👪 La llenó ' . $offer->hecha_por . ' · ' : '' }}{{ $offer->confirmada_at ? '✓ El comprador la confirmó el ' . $offer->confirmada_at->format('d/m H:i') : '⏳ Falta que el comprador la confirme' }}</span>
                                    @endif
                                </div>
                                @endif
                                <span style="color:var(--text-muted);"> &middot; {{ $offer->offered_at->format('d/m/Y') }} &middot; vigente hasta {{ $offer->vigente_hasta->format('d/m/Y') }}</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:.5rem;">
                                <span class="badge badge-{{ match($offer->status) { 'accepted' => 'green', 'rejected' => 'red', 'expired' => 'yellow', default => 'blue' } }}">{{ $offer->status_label }}</span>
                                <a href="{{ route('operations.purchase-offer.show', [$operation->id, $offer->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                                @if($offer->client && $offer->por_confirmar)
                                <a href="{{ route('operations.oferta-portal.whatsapp', [$operation->id, $offer->id, 'confirmar']) }}" target="_blank" class="btn btn-sm btn-outline" title="Le manda por WhatsApp una liga para revisarla y confirmarla, sin contraseña">📲 Mandársela para confirmar</a>
                                @endif
                                @if($offer->client && in_array($offer->status, ['accepted', 'rejected'], true))
                                <a href="{{ route('operations.oferta-portal.whatsapp', [$operation->id, $offer->id, 'respuesta']) }}" target="_blank" class="btn btn-sm btn-outline" title="Mensaje listo para avisarle la respuesta del propietario">💬 Avisarle</a>
                                @endif
                                @if($offer->status === 'pending')
                                <form method="POST" action="{{ route('operations.purchase-offer.accept', [$operation->id, $offer->id]) }}" style="display:inline-flex;align-items:center;gap:.3rem;" onsubmit="return confirm('¿Los vendedores aceptaron esta oferta de ${{ number_format($offer->precio_ofertado) }}? Las demás pendientes quedarán como no aceptadas.')">
                                    @csrf
                                    <label style="font-size:.7rem;color:var(--text-muted);display:flex;gap:.2rem;align-items:center" title="En el sitio se ve con el letrero «Reservado»"><input type="checkbox" name="reservar" value="1" checked> Reservar inmueble</label>
                                    <button type="submit" class="btn btn-sm" style="background:#16a34a;color:#fff;">&#10003; Aceptar</button>
                                </form>
                                <form method="POST" action="{{ route('operations.purchase-offer.reject', [$operation->id, $offer->id]) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline" style="color:#dc2626;border-color:#dc2626;">&#10007; Rechazar</button>
                                </form>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline" onclick="var f=document.getElementById('adendum-form-{{ $offer->id }}');f.style.display=f.style.display==='none'?'block':'none';">
                                    &#128221; Adéndum
                                </button>
                            </div>
                            </div>

                            @include('operations._sala-oferta')

                            {{-- Adéndums ya generados de esta oferta --}}
                            @if($offer->addendums->isNotEmpty())
                            <div style="margin-top:.4rem;padding-top:.4rem;border-top:1px dashed var(--border);display:flex;flex-direction:column;gap:.25rem;">
                                @foreach($offer->addendums as $adendum)
                                <div style="display:flex;justify-content:space-between;align-items:center;font-size:.74rem;color:var(--text-muted);">
                                    <span>Adéndum No. {{ $adendum->numero }} &middot; comisión ${{ number_format($adendum->comision_amount) }} {{ $adendum->comision_esquema === 'proporcional' ? '(proporcional a los pagos)' : '(una exhibición)' }} &middot; {{ $adendum->created_at->format('d/m/Y') }}</span>
                                    <a href="{{ route('operations.purchase-offer.adendum.show', [$operation->id, $offer->id, $adendum->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                                </div>
                                @endforeach
                            </div>
                            @endif

                            {{-- Mini-form del adéndum --}}
                            @php
                                $comisionDefault = $operation->commission_amount
                                    ?: ($operation->commission_percentage ? round($operation->commission_percentage / 100 * $offer->precio_ofertado, 2) : round(0.05 * $offer->precio_ofertado, 2));
                                $anticipoPct = $offer->precio_ofertado > 0 ? ($offer->pago_firma_contrato ?? 0) / $offer->precio_ofertado : 0;
                                $esquemaDefault = $anticipoPct >= 0.20 ? 'proporcional' : 'exhibicion_unica';
                            @endphp
                            <form id="adendum-form-{{ $offer->id }}" method="POST" action="{{ route('operations.purchase-offer.adendum.store', [$operation->id, $offer->id]) }}"
                                  style="display:none;margin-top:.5rem;padding-top:.5rem;border-top:1px dashed var(--border);"
                                  data-precio="{{ $offer->precio_ofertado }}" data-anticipo="{{ $offer->pago_firma_contrato ?? 0 }}">
                                @csrf
                                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem;margin-bottom:.5rem;">
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">No. de adéndum</label>
                                        <input type="number" name="numero" class="form-input" value="{{ $offer->addendums->max('numero') + 1 ?: 1 }}" min="1" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Contrato original</label>
                                        <input type="text" name="contrato_nombre" class="form-input" value="Contrato de Comisión Mercantil" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Fecha del contrato original</label>
                                        <input type="date" name="contrato_fecha" class="form-input" value="{{ $contratoOriginalFecha ?? '' }}" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Comisión total $</label>
                                        <input type="number" step="0.01" name="comision_amount" class="form-input adx-total" value="{{ $comisionDefault }}" required>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Esquema de cobro</label>
                                        <select name="comision_esquema" class="form-select adx-esquema">
                                            <option value="exhibicion_unica" {{ $esquemaDefault === 'exhibicion_unica' ? 'selected' : '' }}>Una exhibición (a escrituras)</option>
                                            <option value="proporcional" {{ $esquemaDefault === 'proporcional' ? 'selected' : '' }}>Proporcional a los pagos</option>
                                        </select>
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Firma por HDV</label>
                                        <select name="representative_user_id" class="form-select" required>
                                            @foreach($users as $u)
                                            <option value="{{ $u->id }}" {{ Auth::id() === $u->id ? 'selected' : '' }}>{{ $u->name }} {{ $u->last_name ?? '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="adx-split" style="display:{{ $esquemaDefault === 'proporcional' ? 'grid' : 'none' }};grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem;">
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Comisión a firma de contrato $</label>
                                        <input type="number" step="0.01" name="comision_firma_contrato" class="form-input adx-contrato">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label class="form-label" style="font-size:0.7rem;">Comisión a firma de escritura $</label>
                                        <input type="number" step="0.01" name="comision_firma_escritura" class="form-input adx-escritura">
                                    </div>
                                </div>
                                <p class="form-hint" style="margin:0 0 .5rem;">Anticipo del comprador: {{ number_format($anticipoPct * 100, 1) }}% del precio{{ $anticipoPct >= 0.20 ? ' — se sugiere cobrar la comisión en la misma proporción.' : '.' }}</p>
                                <button type="submit" class="btn btn-sm btn-primary">Generar Adéndum</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <form id="offer-form" method="POST" action="{{ route('operations.purchase-offer.store', $operation->id) }}" style="display:none;margin-top:.85rem;padding-top:.85rem;border-top:1px solid var(--border);">
                        @csrf
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:.6rem;">
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Candidato / comprador</label>
                                <select name="client_id" class="form-select">
                                    <option value="">-- Sin vincular --</option>
                                    @foreach($clients as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Precio ofertado *</label>
                                <input type="number" step="0.01" name="precio_ofertado" class="form-input" required value="{{ old('precio_ofertado', $operation->amount) }}">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Apartado</label>
                                <input type="number" step="0.01" name="monto_apartado" class="form-input" value="{{ old('monto_apartado', $operation->deposit_amount) }}">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Pago a firma de contrato</label>
                                <input type="number" step="0.01" name="pago_firma_contrato" class="form-input">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Pago a firma de escritura</label>
                                <input type="number" step="0.01" name="pago_firma_escritura" class="form-input">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Forma de pago</label>
                                <input type="text" name="forma_pago" class="form-input" placeholder="Transferencia, crédito hipotecario...">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Vigencia de la oferta (días)</label>
                                <input type="number" name="vigencia_dias" class="form-input" value="8" required min="8" max="90">
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:.6rem;">
                            <label class="form-label" style="font-size:0.72rem;">Comentarios adicionales</label>
                            <textarea name="comentarios" class="form-input" rows="2"></textarea>
                        </div>
                        {{-- Revisión de documentos en digital (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md) --}}
                        @if(\App\Support\SalaDocumentos::clausulasValidadas())
                            <div style="margin-bottom:.6rem;padding:.5rem .6rem;background:#eff6ff;border-radius:8px;font-size:.76rem;">
                                <label style="display:flex;gap:.4rem;align-items:center;font-weight:600;"><input type="checkbox" name="revision_digital" value="1"> El comprador revisará los documentos en digital</label>
                                <div style="color:var(--text-muted);margin:.2rem 0 .3rem 1.4rem;">Agrega a la oferta las cláusulas de confidencialidad y de no meter avisos en el Registro Público. Plazo para revisar:
                                    <input type="number" name="plazo_revision_dias" value="10" min="3" max="30" class="form-input" style="width:4.5rem;display:inline-block;padding:.1rem .3rem;font-size:.76rem;"> días hábiles</div>
                            </div>
                        @else
                            <div style="margin-bottom:.6rem;font-size:.72rem;color:var(--text-muted);">📂 Revisión de documentos en digital: disponible cuando tu notario valide sus cláusulas (<a href="{{ route('admin.documentos.oferta-compra.clausulas') }}">Documentos → Oferta de compra → Cláusulas</a>).</div>
                        @endif
                        <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                    </form>
                </div>
            </div>
            @endif

            @php $htmlOferta = $esVenta ? ob_get_clean() : ''; if ($esVenta) ob_start(); @endphp
            @if($operation->type === 'venta')
            @php $aeDocs = $operation->documents->where('category', 'acta_entrega')->sortByDesc('created_at'); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $aeDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Acta de Entrega</span>
                        @if($operation->secondaryClient)
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('ae-form').style.display = document.getElementById('ae-form').style.display === 'none' ? 'block' : 'none';">
                            + Generar Acta
                        </button>
                        @endif
                    </div>

                    @if(!$operation->secondaryClient)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Esta Operation no tiene un comprador vinculado (secondary_client_id) — no se puede generar el Acta.
                    </p>
                    @endif

                    @if($aeDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($aeDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y') }}</span></div>
                                <a href="{{ route('operations.acta-entrega.pdf', $operation->id) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    @if($operation->secondaryClient)
                    <form id="ae-form" method="POST" action="{{ route('operations.acta-entrega.generar', $operation->id) }}" style="display:none;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);">
                        @csrf
                        <div style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
                            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Fecha de la entrega</label>
                                <input type="date" name="fecha_entrega" class="form-input" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Juegos de llaves entregados</label>
                                <input type="number" name="juegos_llaves" class="form-input" value="2" min="1" max="10">
                            </div>
                            <div class="form-group" style="flex:2;min-width:220px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Co-comprador(a) (opcional — ej. cónyuge, también firma)</label>
                                <input type="text" name="co_comprador_nombre" class="form-input" placeholder="Nombre completo">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                        </div>
                        <p class="form-hint" style="margin:.4rem 0 0;">Genera la entrega física del inmueble ya escriturado — vendedor: {{ $operation->client?->name }}, compradora/comprador: {{ $operation->secondaryClient?->name }}. La entrega la hace Home del Valle por cuenta del vendedor (deslinde explícito), no el vendedor directamente.</p>
                    </form>
                    @endif
                </div>
            </div>
            @endif

            @php $htmlActa = $esVenta ? ob_get_clean() : ''; @endphp
            @if($operation->type === 'venta')
            @php $rppDocs = $operation->documents->where('category', 'recibo_pago_parcial')->sortByDesc('created_at'); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $rppDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Recibos de Pago Parcial</span>
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('rpp-form').style.display = document.getElementById('rpp-form').style.display === 'none' ? 'block' : 'none';">
                            + Generar Recibo
                        </button>
                    </div>

                    @if($rppDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($rppDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y') }}</span></div>
                                <a href="{{ route('operations.recibo-pago-parcial.pdf', [$operation->id, $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <form id="rpp-form" method="POST" action="{{ route('operations.recibo-pago-parcial.generar', $operation->id) }}" style="display:none;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);">
                        @csrf
                        <div style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
                            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Monto recibido</label>
                                <input type="number" step="0.01" min="0.01" name="monto" class="form-input" placeholder="2078558.67" required>
                            </div>
                            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Fecha del recibo</label>
                                <input type="date" name="fecha_recibo" class="form-input" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="form-group" style="flex:2;min-width:260px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Método / origen del pago</label>
                                <input type="text" name="metodo_pago" class="form-input" placeholder="mediante transferencia interbancaria efectuada a través de BANORTE" required>
                            </div>
                            <div class="form-group" style="margin:0;display:flex;align-items:center;gap:.35rem;padding-bottom:.4rem;">
                                <input type="checkbox" id="rpp-finiquito" name="es_finiquito" value="1" style="width:auto;">
                                <label for="rpp-finiquito" class="form-label" style="font-size:0.72rem;margin:0;">Es el pago final (finiquito)</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                        </div>
                        <p class="form-hint" style="margin:.4rem 0 0;">Documenta un pago parcial del precio de venta — genera un recibo por cada pago (anticipo, crédito hipotecario, Infonavit, etc.). Marca "Es el pago final" si con este pago se liquida el precio completo — el texto cambia de "pago parcial" a "finiquito de pago". Vendedor que firma: {{ $operation->client?->name }}.</p>
                    </form>
                </div>
            </div>
            @endif

            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <form method="POST" action="{{ route('operations.documents.store', $operation->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div style="display:flex; gap:0.5rem; align-items:flex-end; flex-wrap:wrap;">
                            @if($operation->client || $operation->secondaryClient)
                            <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">¿De quién es?</label>
                                <select name="client_id" class="form-select">
                                    <option value="">— Del trato / inmueble —</option>
                                    @if($operation->client)<option value="{{ $operation->client->id }}">{{ \App\Support\OperationDocumentChecklist::persona(['client' => 'principal'], $operation)[1] }}</option>@endif
                                    @if($operation->secondaryClient)<option value="{{ $operation->secondaryClient->id }}">Comprador: {{ $operation->secondaryClient->name }}</option>@endif
                                    {{-- Varias personas por lado (2026-12-14, PartesOperacion): dueños, apoderada y compradores adicionales --}}
                                    @foreach(collect($documentChecklist['sections'])->filter(fn ($sec) => str_starts_with($sec['client'], 'c:')) as $sec)
                                        @php [$pid, $pq] = \App\Support\OperationDocumentChecklist::persona($sec, $operation); @endphp
                                        @if($pid && $pid != $operation->client_id && $pid != $operation->secondary_client_id)<option value="{{ $pid }}">{{ $pq }}</option>@endif
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="form-group" style="flex:1; min-width:120px; margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Categoria</label>
                                <select name="category" class="form-select" required>
                                    @if($documentChecklist['sections'])
                                        @foreach($documentChecklist['sections'] as $upSection)
                                            <optgroup label="{{ $upSection['title'] }}">
                                                @foreach($upSection['categories'] as $ck => $cl) <option value="{{ $ck }}">{{ $cl }}</option> @endforeach
                                            </optgroup>
                                        @endforeach
                                    @else
                                        @foreach($documentCategories as $ck => $cl) <option value="{{ $ck }}">{{ $cl }}</option> @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Etiqueta</label>
                                <input type="text" name="label" class="form-input" required placeholder="Nombre">
                            </div>
                            <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Archivo</label>
                                <input type="file" name="files[]" multiple class="form-input" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" title="Puedes elegir varios a la vez">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;">Subir</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Solo lo que aplica a ESTE tipo de operación (App\Support\OperationDocumentChecklist) --}}
            @php
                $opPending = $operation->documents->where('status', 'received')->count();
            @endphp
            @if($opPending > 0)
            <div style="display:flex;align-items:center;gap:.75rem;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:.6rem .9rem;margin-bottom:.9rem;">
                <div style="flex:1;font-size:.82rem;"><strong>{{ $opPending }}</strong> {{ $opPending === 1 ? 'documento por revisar' : 'documentos por revisar' }}</div>
                <button type="button" class="btn btn-sm btn-primary" onclick="hdvDocViewer.openFirstPending()">Revisar pendientes →</button>
            </div>
            @endif

            @foreach($documentChecklist['sections'] as $section)
                @php $sectionPending = collect($section['present'])->flatMap(fn($p) => $p['docs'])->where('status', 'received')->count(); @endphp
                <div class="card" style="margin-bottom:.9rem;"><div class="card-body" style="padding:.85rem;">
                    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;">
                        <span>{{ $section['icon'] }}</span>
                        <h4 style="font-size:.86rem;font-weight:700;margin:0;flex:1;">{{ $section['title'] }}</h4>
                        @php [$secClientId, $secQuien] = \App\Support\OperationDocumentChecklist::persona($section, $operation); @endphp
                        @if($secClientId)<a href="{{ route('clients.show', $secClientId) }}#documentos" style="font-size:.74rem;color:var(--primary);white-space:nowrap;">Ver ficha →</a>@endif
                        @if($sectionPending)<span class="badge badge-blue">{{ $sectionPending }} por revisar</span>@endif
                    </div>
                    @foreach($section['present'] as $p)
                        @include('rentals._doc_category', ['catLabel' => $p['label'], 'catKey' => $p['key'], 'catDocs' => $p['docs']])
                    @endforeach
                    @if($section['missing'])
                    <div style="font-size:.76rem;color:var(--text-muted);border-top:1px dashed var(--border);padding-top:.5rem;margin-top:.3rem;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                        <span style="font-weight:600;">Sin subir:</span>
                        @foreach($section['missing'] as $mKey => $mLabel)
                        <button type="button" class="doc-falta-chip" title="Subir {{ $mLabel }}"
                            onclick="hdvSubir({{ json_encode(["action" => route("operations.documents.store", $operation->id), "category" => $mKey, "label" => $mLabel, "clientId" => $secClientId, "quien" => $secQuien]) }})">+ {{ $mLabel }}</button>
                        @endforeach
                    </div>
                    @endif
                </div></div>
            @endforeach

            @if($documentChecklist['others']->isNotEmpty())
                <div class="card" style="margin-bottom:.9rem;"><div class="card-body" style="padding:.85rem;">
                    <h4 style="font-size:.86rem;font-weight:700;margin:0 0 .6rem;">📂 Otros documentos</h4>
                    @foreach($documentChecklist['others']->groupBy('category') as $catKey => $catDocs)
                        @include('rentals._doc_category', ['catLabel' => $documentCategories[$catKey] ?? $catKey, 'catKey' => $catKey, 'catDocs' => $catDocs])
                    @endforeach
                </div></div>
            @endif

            @include('rentals._doc_viewer')
            @include('documents._quick_upload')
        </div>

        @if($esVenta)
        {{-- TAB: Oferta (venta) — en el lugar que en renta ocupa Investigación --}}
        <div class="tab-content" id="tab-oferta">
            {!! $htmlOferta !!}
        </div>
        @endif

        {{-- TAB: Contracts --}}
        <div class="tab-content" id="tab-contracts">
            @if($operation->type === 'venta')
            @php
                $__fv = new \App\Support\Contratos\FuenteVenta($operation);
                $__gv = $__fv->grupos();
                $__tv = array_sum(array_column($__gv, 'total')); $__lv = array_sum(array_column($__gv, 'listos'));
            @endphp
            <div class="card" style="margin-bottom:1rem;border-left:4px solid #1D4ED8;"><div class="card-body" style="padding:1rem;">
                <h4 style="font-size:.85rem;font-weight:700;margin:0 0 .35rem;">Promesa de compraventa</h4>
                <p style="font-size:.82rem;color:var(--text-muted);margin:0 0 .6rem;">En <strong>Armar promesa</strong> ves el contrato completo mientras llenas lo que le falta (vendedores, compradores, inmueble y operación); el precio y los pagos salen de la oferta aceptada. Lo generas en PDF y en Word para la revisión legal.
                    <br><strong style="color:{{ $__lv >= $__tv ? '#15803d' : '#92400e' }};">{{ $__lv }} de {{ $__tv }} datos listos</strong></p>
                <a href="{{ route('operations.contrato', $operation) }}" class="btn btn-sm btn-primary">📝 Armar promesa de compraventa</a>
                @if($__c = $__fv->contrato())
                <a href="{{ route('contracts.revision-legal', $__c) }}" class="btn btn-sm btn-outline">📝 Word para revisión legal</a>
                @endif
            @if($esVenta){!! $htmlActa !!}@endif
            </div></div>
            @endif
            @if($esVenta)
            {{-- Igual que la pestaña Contratos del trato de renta (2026-12-30): generar desde plantilla, subir externo y la misma tarjeta --}}
            @php $tplVenta = $contractTemplates->where('type', 'sale'); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:1rem;">
                    <h4 style="font-size:0.85rem; font-weight:600; margin-bottom:0.75rem;">Generar Contrato desde Plantilla</h4>
                    @if($tplVenta->isEmpty())
                        <p style="font-size:0.85rem; color:var(--text-muted);">No hay plantillas de compraventa. <a href="{{ route('admin.contract-templates.create') }}" style="color:var(--primary);">Crear plantilla</a></p>
                    @else
                        <form method="POST" action="{{ route('operations.contracts.generate', $operation->id) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Plantilla</label>
                                    <select name="contract_template_id" class="form-select" required>
                                        @foreach($tplVenta as $tpl)<option value="{{ $tpl->id }}">{{ $tpl->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Titulo del Contrato</label>
                                    <input type="text" name="title" class="form-input" required placeholder="Ej: Promesa de compraventa - {{ $operation->property->title ?? '' }}">
                                </div>
                                <div class="form-group" style="display:flex; align-items:flex-end;">
                                    <button type="submit" class="btn btn-primary" style="width:100%;">Generar</button>
                                </div>
                            </div>
                        </form>
                        <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.35rem;">Para la promesa, mejor <strong>Armar promesa</strong>: ahí ves lo que le falta antes de generarla.</div>
                    @endif
                </div>
            </div>

            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:1rem;">
                    <h4 style="font-size:0.85rem; font-weight:600; margin-bottom:0.75rem;">Subir Contrato Externo</h4>
                    <form method="POST" action="{{ route('operations.contracts.upload', $operation->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Titulo</label>
                                <input type="text" name="title" class="form-input" required placeholder="Nombre del contrato">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tipo</label>
                                <select name="type" class="form-select" required>
                                    @foreach(\App\Models\ContractTemplate::TYPES as $tk => $tl)<option value="{{ $tk }}" @selected($tk === 'sale')>{{ $tl }}</option>@endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Archivo</label>
                                <input type="file" name="file" class="form-input" required accept=".pdf,.doc,.docx" data-sin-paginas-clave>
                            </div>
                            <div class="form-group" style="display:flex; align-items:flex-end;">
                                <button type="submit" class="btn btn-outline" style="width:100%;">Subir</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if($operation->contracts->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <p style="font-size:2rem; margin-bottom:0.5rem;">&#128196;</p>
                    <p>Todavía no hay contratos. Genera la promesa en <strong>Armar promesa</strong>.</p>
                </div>
            @else
                @foreach($operation->contracts->sortByDesc('created_at') as $contract)
                @include('contracts._tarjeta', ['contract' => $contract])
                @endforeach
            @endif
            @else
            <div class="card" style="margin-bottom:1rem;"><div class="card-body" style="padding:0.85rem;">
                @if($contractTemplates->isEmpty())
                    <p style="font-size:0.82rem; color:var(--text-muted);">Sin plantillas. <a href="{{ route('admin.contract-templates.create') }}" style="color:var(--primary);">Crear</a></p>
                @else
                <form method="POST" action="{{ route('operations.contracts.generate', $operation->id) }}">@csrf
                    <div style="display:flex; gap:0.5rem; align-items:flex-end; flex-wrap:wrap;">
                        <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                            <label class="form-label" style="font-size:0.72rem;">Plantilla</label>
                            <select name="contract_template_id" class="form-select" required>
                                @foreach($contractTemplates as $tpl) <option value="{{ $tpl->id }}">{{ $tpl->name }}</option> @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                            <label class="form-label" style="font-size:0.72rem;">Titulo</label>
                            <input type="text" name="title" class="form-input" required placeholder="Ej: Contrato {{ $operation->property->title ?? '' }}">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="height:38px;">Generar</button>
                    </div>
                </form>
                @endif
            </div></div>

            @if($operation->contracts->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">Sin contratos.</div>
            @else
                @foreach($operation->contracts->sortByDesc('created_at') as $contract)
                @if($contract->template && $contract->template->uses_clauses)
                {{-- Contrato con cláusulas estructuradas + versiones (venta / renta nuevo formato) --}}
                <div class="card" style="margin-bottom:0.65rem;">
                    <div class="card-body" style="padding:0.85rem;">
                        <div style="display:flex; align-items:flex-start; gap:0.65rem;">
                            <div style="font-size:1.3rem; flex-shrink:0;">
                                @if($contract->is_signed) &#9989; @else &#128196; @endif
                            </div>
                            <div style="flex:1; overflow:hidden;">
                                <div style="font-weight:600; font-size:0.88rem;">{{ $contract->title }}</div>
                                <div style="font-size:0.72rem; color:var(--text-muted); margin-top:0.1rem;">
                                    {{ \App\Models\ContractTemplate::TYPES[$contract->type] ?? ucfirst($contract->type) }} &middot; Folio {{ $contract->folio }} &middot; {{ $contract->versions->count() }} versión(es)
                                </div>
                            </div>
                            <span class="badge badge-{{ $contract->is_signed ? 'green' : 'blue' }}">{{ $contract->is_signed ? 'Firmado' : 'En proceso' }}</span>
                        </div>

                        <div style="margin-top:0.6rem; padding-top:0.6rem; border-top:1px solid var(--border);">
                            <a href="{{ route('contracts.edit-document', $contract->id) }}" class="btn btn-sm btn-outline">📝 Editar documento</a>
                            <form method="POST" action="{{ route('operations.contracts.generate-version', [$operation->id, $contract->id]) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('¿Generar una nueva versión del PDF con las cláusulas actuales?')">Generar nueva versión</button>
                            </form>
                            @if($contract->ai_suggestion_status === 'pending')
                                <span class="badge badge-yellow">✨ Generando sugerencias...</span>
                            @else
                                <form method="POST" action="{{ route('contracts.suggestions.request', $contract->id) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline">✨ Sugerir cláusulas con IA</button>
                                </form>
                            @endif
                        </div>

                        @php $pendingSuggestions = $contract->clauseSuggestions->where('status', 'pending'); @endphp
                        @if($pendingSuggestions->isNotEmpty())
                        <div style="margin-top:0.6rem; padding-top:0.6rem; border-top:1px solid var(--border);">
                            <div class="info-label" style="margin-bottom:0.4rem;">✨ Sugerencias de la IA ({{ $pendingSuggestions->count() }})</div>
                            @foreach($pendingSuggestions as $suggestion)
                            <div style="border:1px solid var(--border); border-radius:8px; padding:0.6rem 0.75rem; margin-bottom:0.5rem; background:rgba(139,92,246,0.04);">
                                <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.3rem;">
                                    <span style="font-size:0.7rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); background:var(--bg); border:1px solid var(--border); border-radius:4px; padding:0.1rem 0.4rem;">{{ $suggestion->type_label }}</span>
                                    <span style="font-weight:600; font-size:0.84rem;">{{ $suggestion->proposed_title ?? $suggestion->clause?->title }}</span>
                                </div>
                                @if($suggestion->rationale)
                                <p style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.4rem;">{{ $suggestion->rationale }}</p>
                                @endif
                                @if($suggestion->suggestion_type !== 'remove' && $suggestion->proposed_body)
                                <div style="font-size:0.78rem; background:var(--bg); border-radius:6px; padding:0.5rem 0.65rem; margin-bottom:0.5rem; max-height:120px; overflow:auto;">{!! $suggestion->proposed_body !!}</div>
                                @endif
                                <div style="display:flex; gap:0.4rem;">
                                    <form method="POST" action="{{ route('contract-suggestions.approve', $suggestion->id) }}">@csrf <button type="submit" class="btn btn-sm btn-primary">Aceptar</button></form>
                                    <form method="POST" action="{{ route('contract-suggestions.reject', $suggestion->id) }}">@csrf <button type="submit" class="btn btn-sm btn-outline">Rechazar</button></form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        @if($contract->versions->isNotEmpty())
                        <div style="margin-top:0.6rem; padding-top:0.6rem; border-top:1px solid var(--border);">
                            <div class="info-label" style="margin-bottom:0.4rem;">Historial de versiones</div>
                            @foreach($contract->versions->sortByDesc('version_number') as $version)
                            <div style="display:flex; align-items:center; gap:0.5rem; padding:0.4rem 0; border-bottom:1px solid var(--border); flex-wrap:wrap;">
                                <span style="font-weight:600; font-size:0.82rem; width:64px;">v{{ $version->version_number }}</span>
                                <span style="font-size:0.72rem; color:var(--text-muted); flex:1;">{{ $version->created_at->format('d/m/Y H:i') }} @if($version->generation_note) &middot; {{ $version->generation_note }} @endif</span>
                                <span class="badge badge-{{ match($version->signature_status) { 'signed' => 'green', 'pending_signature' => 'yellow', default => 'blue' } }}" style="font-size:0.68rem;">{{ $version->signature_status_label }}</span>
                                <a href="{{ route('contracts.versions.pdf', [$contract->id, $version->id]) }}" class="btn btn-sm btn-outline" target="_blank">📄 Ver PDF{{ $version->es_borrador ? ' (borrador)' : '' }}</a>
                                <a href="{{ route('contracts.versions.download', [$contract->id, $version->id]) }}" class="btn btn-sm btn-outline">&#8615; PDF</a>
                                <button type="button" class="btn btn-sm btn-outline" onclick="var w=this.nextElementSibling; w.style.display = w.style.display==='none' ? 'inline-flex' : 'none';">Enviar</button>
                                <form method="POST" action="{{ route('contracts.versions.send', [$contract->id, $version->id]) }}" style="display:none; gap:0.3rem; align-items:center;">
                                    @csrf
                                    <input type="email" name="to_email" class="form-input" style="width:180px;" placeholder="correo@ejemplo.com" required value="{{ $version->version_number === $contract->versions->max('version_number') ? ($operation->secondaryClient->email ?? '') : '' }}">
                                    <button type="submit" class="btn btn-sm btn-primary">Enviar</button>
                                </form>
                                @if(!$version->is_signed && !$contract->is_signed)
                                <button type="button" class="btn btn-sm btn-primary" onclick="var w=this.nextElementSibling; w.style.display = w.style.display==='none' ? 'inline-flex' : 'none';">Firmar</button>
                                <form method="POST" action="{{ route('contracts.versions.sign', [$contract->id, $version->id]) }}" style="display:none; gap:0.3rem; align-items:center;">
                                    @csrf
                                    <input type="text" name="signer_name" class="form-input" style="width:130px;" placeholder="Nombre firmante" required>
                                    <input type="email" name="signer_email" class="form-input" style="width:150px;" placeholder="Email firmante" required>
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Registrar firma digital?')">Confirmar</button>
                                </form>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <div style="margin-top:0.6rem; text-align:right;">
                            <form method="POST" action="{{ route('contracts.destroy', $contract->id) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar este contrato y todo su historial de versiones?')">@csrf @method('DELETE') <button type="submit" class="btn btn-sm btn-danger">Eliminar contrato</button></form>
                        </div>
                    </div>
                </div>
                @else
                {{-- Contrato legacy (renta, sin cláusulas estructuradas) --}}
                <div class="card" style="margin-bottom:0.65rem;">
                    <div class="card-body" style="padding:0.85rem;">
                        <div style="display:flex; align-items:flex-start; gap:0.65rem;">
                            <div style="font-size:1.3rem; flex-shrink:0;">
                                @if($contract->is_signed) &#9989; @elseif($contract->signature_status === 'pending_signature') &#9997; @else &#128196; @endif
                            </div>
                            <div style="flex:1; overflow:hidden;">
                                <div style="font-weight:600; font-size:0.88rem;">{{ $contract->title }}</div>
                                <div style="font-size:0.72rem; color:var(--text-muted); margin-top:0.1rem;">
                                    {{ \App\Models\ContractTemplate::TYPES[$contract->type] ?? ucfirst($contract->type) }} &middot; {{ $contract->created_at->format('d/m/Y') }}
                                </div>
                                @if($contract->is_signed)
                                <div style="font-size:0.72rem; margin-top:0.25rem; padding:0.2rem 0.4rem; background:rgba(16,185,129,0.08); border-radius:4px; display:inline-block;">
                                    Firmado: {{ $contract->signature_data['signer_name'] ?? '' }} &middot; {{ $contract->signed_at->format('d/m/Y H:i') }}
                                </div>
                                @endif
                            </div>
                            <span class="badge badge-{{ match($contract->signature_status) { 'signed' => 'green', 'pending_signature' => 'yellow', default => 'blue' } }}">{{ $contract->signature_status_label }}</span>
                        </div>
                        <div style="display:flex; gap:0.35rem; margin-top:0.6rem; padding-top:0.6rem; border-top:1px solid var(--border); flex-wrap:wrap;">
                            @if($contract->generated_html) <a href="{{ route('contracts.preview', $contract->id) }}" class="btn btn-sm btn-outline" target="_blank">Vista Previa</a> @endif
                            @if($contract->pdf_path) <a href="{{ route('contracts.download', $contract->id) }}" class="btn btn-sm btn-outline">&#8615; PDF</a> @endif
                            @if(!$contract->is_signed)
                                @if($contract->signature_status !== 'pending_signature')
                                <form method="POST" action="{{ route('contracts.send-signature', $contract->id) }}" style="display:inline;">@csrf <button type="submit" class="btn btn-sm btn-outline">Enviar a Firma</button></form>
                                @endif
                                <button type="button" class="btn btn-sm btn-primary" onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='none'?'flex':'none'">Firmar Ahora</button>
                                <div style="display:none; gap:0.4rem; align-items:flex-end; width:100%; margin-top:0.5rem;">
                                    <form method="POST" action="{{ route('contracts.sign', $contract->id) }}" style="display:flex; gap:0.4rem; width:100%; align-items:flex-end;">@csrf
                                        <div class="form-group" style="flex:1; margin:0;"><input type="text" name="signer_name" class="form-input" required placeholder="Nombre firmante"></div>
                                        <div class="form-group" style="flex:1; margin:0;"><input type="email" name="signer_email" class="form-input" required placeholder="Email firmante"></div>
                                        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Registrar firma digital?')">Confirmar</button>
                                    </form>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('contracts.destroy', $contract->id) }}" style="display:inline; margin-left:auto;" onsubmit="return confirm('Eliminar?')">@csrf @method('DELETE') <button type="submit" class="btn btn-sm btn-danger">Eliminar</button></form>
                        </div>
                    </div>
                </div>
                @endif
                @endforeach
            @endif
            @endif
        </div>

        {{-- TAB: Poliza --}}
        @if($operation->type === 'renta')
        <div class="tab-content" id="tab-poliza">
            @php $poliza = $operation->poliza; @endphp
            @if(!$poliza)
                <div class="card"><div class="card-body" style="text-align:center; padding:2rem;">
                    <p style="font-size:1.5rem; margin-bottom:0.5rem;">&#128203;</p>
                    <p style="color:var(--text-muted); margin-bottom:1rem;">Sin poliza juridica.</p>
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('polizaForm').style.display='block'; this.style.display='none';">+ Crear Poliza</button>
                    <div id="polizaForm" style="display:none; text-align:left; margin-top:1rem;">
                        <form method="POST" action="{{ route('operations.poliza.store', $operation->id) }}">@csrf
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Proveedor (opcional)</label>
                                    <select name="provider_company_id" class="form-select">
                                        <option value="">-- Sin catálogo, usar texto libre --</option>
                                        @foreach($providerCompanies->where('type', 'poliza_juridica') as $pc)
                                        <option value="{{ $pc->id }}">{{ $pc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label class="form-label">Compania</label><input type="text" name="insurance_company" class="form-input" placeholder="Ej: Juridica Integral"></div>
                                <div class="form-group"><label class="form-label">No. Poliza</label><input type="text" name="policy_number" class="form-input"></div>
                                <div class="form-group"><label class="form-label">Costo</label><input type="number" name="cost" class="form-input" step="0.01" min="0"></div>
                                <div class="form-group"><label class="form-label">Moneda</label><select name="currency" class="form-select"><option value="MXN">MXN</option><option value="USD">USD</option></select></div>
                                <div class="form-group full-width"><label class="form-label">Notas</label><textarea name="notes" class="form-textarea" rows="2"></textarea></div>
                            </div>
                            <div style="display:flex; gap:0.5rem; justify-content:flex-end; margin-top:0.5rem;">
                                <button type="button" class="btn btn-outline" onclick="document.getElementById('polizaForm').style.display='none';">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Crear</button>
                            </div>
                        </form>
                    </div>
                </div></div>
            @else
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-header"><h3>Poliza Juridica</h3><span class="badge" style="background:{{ $poliza->status_color }}20; color:{{ $poliza->status_color }};">{{ $poliza->status_label }}</span></div>
                    <div class="card-body">
                        @php $polizaStatuses = array_keys(\App\Models\PolizaJuridica::STATUSES); $cpIdx = array_search($poliza->status, $polizaStatuses); @endphp
                        <div style="display:flex; gap:3px; margin-bottom:1rem;">
                            @foreach($polizaStatuses as $pi => $ps)
                                @if(!in_array($ps, ['rejected','expired']))
                                <div style="flex:1; height:5px; border-radius:3px; background:{{ $pi <= $cpIdx && !in_array($poliza->status, ['rejected','expired']) ? $poliza->status_color : 'var(--border)' }};"></div>
                                @endif
                            @endforeach
                        </div>
                        <div class="form-grid" style="font-size:0.82rem;">
                            @if($poliza->providerCompany) <div class="info-row"><span class="lbl">Proveedor</span><span class="val">{{ $poliza->providerCompany->name }}</span></div> @endif
                            @if($poliza->insurance_company) <div class="info-row"><span class="lbl">Compania</span><span class="val">{{ $poliza->insurance_company }}</span></div> @endif
                            @if($poliza->policy_number) <div class="info-row"><span class="lbl">No. Poliza</span><span class="val">{{ $poliza->policy_number }}</span></div> @endif
                            @if($poliza->cost) <div class="info-row"><span class="lbl">Costo</span><span class="val">{{ $poliza->currency }} ${{ number_format($poliza->cost, 0) }}</span></div> @endif
                            @if($poliza->coverage_start) <div class="info-row"><span class="lbl">Cobertura</span><span class="val">{{ $poliza->coverage_start->format('d/m/Y') }} — {{ $poliza->coverage_end?->format('d/m/Y') ?? '—' }}</span></div> @endif
                        </div>
                        <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-top:0.75rem; padding-top:0.65rem; border-top:1px solid var(--border);">
                            @php $transitions = match($poliza->status) { 'pending' => ['documents_submitted'], 'documents_submitted' => ['in_review','rejected'], 'in_review' => ['approved','rejected'], 'rejected' => ['pending'], 'approved' => ['expired'], default => [] }; @endphp
                            @foreach($transitions as $ns)
                            <form method="POST" action="{{ route('polizas.update-status', $poliza->id) }}" style="display:inline;">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $ns }}">
                                @if($ns === 'rejected') <input type="hidden" name="rejection_reason" value="" id="rr-{{ $ns }}"> @endif
                                <button type="submit" class="btn btn-sm {{ $ns === 'approved' ? 'btn-primary' : ($ns === 'rejected' ? 'btn-danger' : 'btn-outline') }}"
                                    @if($ns === 'rejected') onclick="var r=prompt('Razon?'); if(!r){event.preventDefault();return;} document.getElementById('rr-{{ $ns }}').value=r;" @endif>{{ \App\Models\PolizaJuridica::STATUSES[$ns] }}</button>
                            </form>
                            @endforeach
                        </div>
                    </div>
                </div>
                {{-- Poliza Events --}}
                <div class="card"><div class="card-header"><h3>Historial</h3></div><div class="card-body">
                    <form method="POST" action="{{ route('polizas.events.store', $poliza->id) }}" style="display:flex; gap:0.4rem; margin-bottom:1rem;">@csrf
                        <input type="text" name="description" class="form-input" placeholder="Nota..." required style="flex:1;">
                        <button type="submit" class="btn btn-primary btn-sm">Agregar</button>
                    </form>
                    @if($poliza->events->isEmpty())
                        <p style="text-align:center; color:var(--text-muted); font-size:0.82rem; padding:1rem;">Sin eventos.</p>
                    @else
                        <div class="timeline">
                            @foreach($poliza->events as $evt)
                            <div class="timeline-item">
                                <div class="timeline-dot" style="background:{{ match($evt->event_type) { 'status_change' => '#8b5cf6', 'note' => '#3b82f6', default => '#10b981' } }};"></div>
                                <div class="timeline-content">
                                    <div class="timeline-header">
                                        <span class="timeline-type" style="color:{{ match($evt->event_type) { 'status_change' => '#8b5cf6', 'note' => '#3b82f6', default => '#10b981' } }};">{{ match($evt->event_type) { 'status_change' => 'Cambio', 'note' => 'Nota', default => ucfirst($evt->event_type) } }}</span>
                                        <span class="timeline-date">{{ $evt->created_at->format('d/m H:i') }}</span>
                                    </div>
                                    <div class="timeline-body">{{ $evt->description }}</div>
                                    <div class="timeline-meta">{{ $evt->user->name ?? '' }}</div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div></div>
            @endif
        </div>
        @endif

        {{-- TAB: Tasks --}}
        <div class="tab-content" id="tab-tasks">
            <div class="card" style="margin-bottom:1rem;"><div class="card-body" style="padding:0.85rem;">
                <form method="POST" action="{{ route('tasks.store') }}">@csrf
                    <input type="hidden" name="operation_id" value="{{ $operation->id }}">
                    <input type="hidden" name="status" value="pending">
                    <div style="display:flex; gap:0.4rem; align-items:flex-end; flex-wrap:wrap;">
                        <div class="form-group" style="flex:2; min-width:180px; margin:0;">
                            <label class="form-label" style="font-size:0.72rem;">Tarea</label>
                            <input type="text" name="title" class="form-input" required placeholder="Nombre de la tarea">
                        </div>
                        <div class="form-group" style="flex:0; min-width:100px; margin:0;">
                            <label class="form-label" style="font-size:0.72rem;">Prioridad</label>
                            <select name="priority" class="form-select"><option value="low">Baja</option><option value="medium" selected>Media</option><option value="high">Alta</option><option value="urgent">Urgente</option></select>
                        </div>
                        <div class="form-group" style="flex:0; min-width:130px; margin:0;">
                            <label class="form-label" style="font-size:0.72rem;">Vence</label>
                            <input type="date" name="due_date" class="form-input">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="height:38px;">Agregar</button>
                    </div>
                </form>
            </div></div>

            @if($operation->tasks->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">Sin tareas.</div>
            @else
                @foreach($operation->tasks->sortByDesc('created_at') as $task)
                <div class="card" style="margin-bottom:0.4rem;">
                    <div class="card-body" style="padding:0.6rem 0.85rem; display:flex; align-items:center; gap:0.6rem;">
                        <form method="POST" action="{{ route('tasks.toggleComplete', $task->id) }}" style="display:flex;">@csrf @method('PATCH')
                            <input type="checkbox" onchange="this.form.submit()" {{ $task->status === 'completed' ? 'checked' : '' }} style="width:16px; height:16px; accent-color:var(--primary); cursor:pointer;">
                        </form>
                        <div style="flex:1;">
                            <div style="font-size:0.85rem; font-weight:500; {{ $task->status === 'completed' ? 'text-decoration:line-through; opacity:0.5;' : '' }}">{{ $task->title }}</div>
                            <div style="font-size:0.68rem; color:var(--text-muted);">
                                @if($task->due_date)
                                    Vence: {{ $task->due_date->format('d/m/Y') }}
                                    @if($task->status !== 'completed' && $task->due_date->isPast()) <span class="badge badge-red" style="font-size:0.6rem;">Vencida</span> @endif
                                @endif
                            </div>
                        </div>
                        <span class="badge badge-{{ match($task->priority) { 'urgent' => 'red', 'high' => 'yellow', 'low' => 'green', default => 'blue' } }}" style="font-size:0.62rem;">{{ match($task->priority) { 'urgent' => 'Urgente', 'high' => 'Alta', 'low' => 'Baja', default => 'Media' } }}</span>
                    </div>
                </div>
                @endforeach
            @endif
        </div>

        {{-- TAB: Notes --}}
        <div class="tab-content" id="tab-notes">
            <div class="card" style="margin-bottom:1rem;"><div class="card-body" style="padding:0.85rem;">
                <form method="POST" action="{{ route('operations.comments.store', $operation->id) }}">@csrf
                    <div class="form-group" style="margin-bottom:0.4rem; position:relative;">
                        <textarea name="body" class="form-textarea mention-input" rows="3" required placeholder="Escribe una nota... @ para mencionar"></textarea>
                        <div class="mention-dropdown" style="display:none;"></div>
                    </div>
                    <div style="display:flex; justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary btn-sm">Agregar Nota</button>
                    </div>
                </form>
            </div></div>

            @if($operation->comments->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">Sin notas.</div>
            @else
                @foreach($operation->comments as $comment)
                <div class="card" style="margin-bottom:0.4rem;">
                    <div class="card-body" style="padding:0.6rem 0.85rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.2rem;">
                            <span style="font-size:0.8rem; font-weight:600;">{{ $comment->user->name ?? 'Usuario' }}</span>
                            <span style="font-size:0.68rem; color:var(--text-muted);">{{ $comment->created_at->format('d/m H:i') }}</span>
                        </div>
                        <div style="font-size:0.85rem; line-height:1.5; white-space:pre-line;">{!! \App\Helpers\MentionHelper::render($comment->body) !!}</div>
                    </div>
                </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- ===== RIGHT: Info Panel ===== --}}
    <div class="info-panel" id="panel-trato">
        {{-- 💬 Grupo de WhatsApp de la compraventa: folio y estado del ícono (docs/funcionalidades/grupos-whatsapp.md) --}}
        @if($operation->type === 'venta')
        <div style="order:4">@include('partials._grupo_whatsapp', ['para' => $operation])</div>
        @endif
        {{-- Vender Fase 3: "Para vender te falta" — lo que hace falta para escriturar, sin importar la etapa.
             Solo lee datos que ya existen (App\Support\VentaPendientes). docs/funcionalidades/vender-fase3.md --}}
        @if(!empty($paraVender) && ! $esVenta)
        @php $pvFaltan = \App\Support\VentaPendientes::faltan($paraVender); $pvTotal = \App\Support\VentaPendientes::total($paraVender); @endphp
        <div class="card" id="para-vender" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                    <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.04em;">{{ $pvFaltan ? 'Para escriturar te falta' : 'Listo para escriturar' }}</span>
                    <span style="font-size:0.72rem; font-weight:700; color:{{ $pvFaltan ? '#b45309' : 'var(--success)' }};">{{ $pvFaltan ? $pvFaltan . ' de ' . $pvTotal : '✓ ' . $pvTotal . '/' . $pvTotal }}</span>
                </div>
                @foreach($paraVender as $g)
                @php $gFaltan = collect($g['items'])->where('ok', false)->count(); @endphp
                <details {{ $gFaltan ? 'open' : '' }} style="margin-bottom:0.35rem;">
                    <summary style="cursor:pointer; font-size:0.8rem; font-weight:700; padding:0.2rem 0;">
                        {{ $g['titulo'] }}
                        <span style="font-weight:600; font-size:0.72rem; color:{{ $gFaltan ? '#b45309' : 'var(--success)' }};">{{ $gFaltan ? '· faltan ' . $gFaltan : '· ✓' }}</span>
                    </summary>
                    @foreach($g['items'] as $it)
                    <div style="display:flex; gap:0.45rem; align-items:flex-start; font-size:0.8rem; padding:0.18rem 0 0.18rem 0.2rem;">
                        <span style="flex:none; width:1rem; color:{{ $it['ok'] ? 'var(--success)' : '#cbd5e1' }};">{{ $it['ok'] ? '✓' : '○' }}</span>
                        <div style="flex:1; min-width:0;">
                            @if(! $it['ok'] && $it['tab'])
                                <a href="#" onclick="switchTab('{{ $it['tab'] }}', document.querySelector('.tab-btn[onclick*=\'{{ $it['tab'] }}\']')); return false;" style="color:var(--text);">{{ $it['label'] }}</a>
                            @else
                                <span style="{{ $it['ok'] ? 'color:var(--text-muted);' : '' }}">{{ $it['label'] }}</span>
                            @endif
                            @if($it['detalle'])<div style="font-size:0.7rem; color:var(--text-muted);">{{ $it['detalle'] }}</div>@endif
                        </div>
                    </div>
                    @endforeach
                </details>
                @endforeach
                <div style="height:4px; background:var(--border); border-radius:2px; margin-top:0.4rem; overflow:hidden;">
                    <div style="height:100%; width:{{ $pvTotal ? round(($pvTotal - $pvFaltan) / $pvTotal * 100) : 0 }}%; background:var(--success); border-radius:2px;"></div>
                </div>
            </div>
        </div>
        @endif

        <div style="order:2">
        {{-- Proceso completado: reemplaza el checklist activo — completar la
             captación vía "Confirmar firma manual" (u otro cierre automático)
             no marca uno por uno los checkboxes restantes, y mostrarlos
             congelados a medio llenar hacía parecer que el proceso seguía
             atorado en vez de terminado. --}}
        @if($operation->status === 'completed')
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div style="font-size:0.85rem; font-weight:700; color:var(--success); margin-bottom:0.3rem;">✓ Proceso completado</div>
                @if($operation->spawnedOperations->isNotEmpty())
                    <div style="font-size:0.8rem; color:var(--text-muted); margin-bottom:0.5rem;">Se generó automáticamente el siguiente paso:</div>
                    @foreach($operation->spawnedOperations as $sp)
                    <a href="{{ route('operations.show', $sp->id) }}" class="btn btn-sm btn-primary" style="display:inline-block; margin-bottom:0.3rem;">Ver {{ ucfirst($sp->type) }} #{{ $sp->id }} →</a>
                    @endforeach
                @else
                    <div style="font-size:0.8rem; color:var(--text-muted);">Este proceso ya terminó.</div>
                @endif
            </div>
        </div>
        @elseif($clTotal > 0)
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.4rem;">
                    {{-- "En qué va y qué sigue" (2026-11-29): lo que falta para la siguiente etapa, pendientes primero --}}
                    @php $faltan = $clTotal - $clCompleted; @endphp
                    <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.04em;">
                        @if($nextStage){{ $faltan ? 'Para pasar a ' . (\App\Models\Operation::STAGES[$nextStage] ?? $nextStage) . ' te falta' : 'Listo para pasar a ' . (\App\Models\Operation::STAGES[$nextStage] ?? $nextStage) }}@else{{ 'Pendientes de ' . $operation->stage_label }}@endif
                    </span>
                    <span style="font-size:0.72rem; font-weight:700; color:{{ $faltan ? '#b45309' : 'var(--success)' }};">{{ $faltan ? $faltan . ' de ' . $clTotal : '✓ ' . $clTotal . '/' . $clTotal }}</span>
                </div>
                @foreach($currentItems->sortBy(fn ($i) => $i->is_completed ? 1 : 0) as $item)
                <div class="checklist-item {{ $item->is_completed ? 'completed' : '' }}">
                    <form method="POST" action="{{ route('operations.checklist.toggle', [$operation->id, $item->id]) }}">@csrf @method('PATCH')
                        <input type="checkbox" onchange="this.form.submit()" {{ $item->is_completed ? 'checked' : '' }}>
                    </form>
                    <label>{{ $item->template->title ?? $item->notes ?? 'Item' }}</label>
                </div>
                @endforeach
                <div style="height:4px; background:var(--border); border-radius:2px; margin-top:0.5rem; overflow:hidden;">
                    <div style="height:100%; width:{{ $clPct }}%; background:var(--success); border-radius:2px;"></div>
                </div>
            </div>
        </div>
        @endif

        </div>

        {{-- Historial del comprador — su actividad real vive adjunta a la
             Operation del vendedor sobre la que ofertó, se consolida aquí
             por client_id para tener "todo el registro" en un solo lugar. --}}
        @if($operation->type === 'comprador')
        {{-- Vender Fase 2: inmuebles en venta que le cuadran (docs/funcionalidades/vender-fase2.md) --}}
        <div class="card" id="inmuebles" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.2rem;">Inmuebles que le cuadran ({{ collect($inmueblesQueCuadran)->whereNull('excluido')->count() }})</div>
                <div style="font-size:.74rem; color:var(--text-muted); margin-bottom:.5rem;">
                    Busca: {{ $rangoComprador ?? 'sin presupuesto ni inmueble consultado — captúralo en su ficha (Editar → Finanzas)' }}
                </div>
                @forelse($inmueblesQueCuadran as $m)
                @php $p = $m['property']; @endphp
                <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:0.45rem 0; border-bottom:1px solid var(--border); font-size:0.8rem;">
                    <div style="min-width:0;">
                        <a href="{{ route('properties.show', $p) }}" style="font-weight:600;">{{ Str::limit($p->title, 45) }}</a>
                        <div style="color:var(--text-muted); font-size:0.72rem;">{{ \App\Services\InteresadosService::dinero(\App\Services\InteresadosService::precio($p)) }} · {{ implode(' · ', $m['motivos']) }}</div>
                    </div>
                    @if($m['excluido'])
                        <span style="font-size:.72rem; color:var(--text-muted); white-space:nowrap;">{{ $m['excluido'] }}</span>
                    @else
                    <div style="display:flex; gap:.3rem; flex-shrink:0;">
                        @if($m['puede_wa'])
                        <form method="POST" action="{{ route('interesados.enviar-uno', [$p, $operation->client_id]) }}" target="_blank" onsubmit="setTimeout(() => location.reload(), 1500)">
                            @csrf <input type="hidden" name="canal" value="wa">
                            <button class="btn btn-sm" style="background:#25d366; color:#fff;">WhatsApp</button>
                        </form>
                        @endif
                        @if($m['puede_email'])
                        <form method="POST" action="{{ route('interesados.enviar-uno', [$p, $operation->client_id]) }}">
                            @csrf <input type="hidden" name="canal" value="mail">
                            <button class="btn btn-sm btn-outline">Correo</button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>
                @empty
                <p style="font-size:0.78rem; color:var(--text-muted);">Ningún inmueble en venta le cuadra hoy. Cuando entre uno, aparecerá aquí (y él en "Enviar a interesados" del inmueble).</p>
                @endforelse
            </div>
        </div>

        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">Ofertas realizadas</div>
                @forelse($clientOffers as $offer)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.4rem 0; border-bottom:1px solid var(--border); font-size:0.8rem;">
                    <div>
                        <div style="font-weight:600;">{{ $offer->operation->property->title ?? $offer->operation->property->address ?? 'Inmueble #' . $offer->operation->property_id }}</div>
                        <div style="color:var(--text-muted); font-size:0.72rem;">${{ number_format($offer->precio_ofertado, 0) }} &middot; {{ $offer->offered_at->format('d/m/Y') }}</div>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.4rem;">
                        <span class="badge badge-{{ match($offer->status) { 'accepted' => 'green', 'rejected' => 'red', 'expired' => 'yellow', default => 'blue' } }}">{{ $offer->status_label }}</span>
                        <a href="{{ route('operations.show', $offer->operation_id) }}" class="btn btn-sm btn-outline">Ver Operación →</a>
                    </div>
                </div>
                @empty
                <p style="font-size:0.78rem; color:var(--text-muted);">Sin ofertas registradas todavía.</p>
                @endforelse
            </div>
        </div>

        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">Documentos del comprador</div>
                @forelse($clientDocuments as $doc)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.4rem 0; border-bottom:1px solid var(--border); font-size:0.8rem;">
                    <div>
                        <div style="font-weight:600;">{{ $doc->label ?? \App\Models\Document::CATEGORIES[$doc->category] ?? $doc->category }}</div>
                        <div style="color:var(--text-muted); font-size:0.72rem;">{{ $doc->created_at->format('d/m/Y') }} &middot; Operation #{{ $doc->operation_id }}</div>
                    </div>
                    <a href="{{ route('documents.preview', $doc->id) }}" target="_blank" class="btn btn-sm btn-outline">Ver</a>
                </div>
                @empty
                <p style="font-size:0.78rem; color:var(--text-muted);">Sin documentos registrados todavía.</p>
                @endforelse
            </div>
        </div>
        @endif

        {{-- Colocaciones del inquilino — su actividad real (una vez matcheado
             con un inmueble) vive como Operation aparte type=renta, se
             consolida aquí por client_id para tener "todo el registro" en un
             solo lugar. --}}
        @if($operation->type === 'inquilino')
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">Colocaciones</div>
                @forelse($clientRentaOperations as $rentaOp)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.4rem 0; border-bottom:1px solid var(--border); font-size:0.8rem;">
                    <div>
                        <div style="font-weight:600;">{{ $rentaOp->property->title ?? $rentaOp->property->address ?? 'Sin propiedad' }}</div>
                        <div style="color:var(--text-muted); font-size:0.72rem;">{{ $rentaOp->stage_label }} &middot; {{ $rentaOp->created_at->format('d/m/Y') }}</div>
                    </div>
                    <a href="{{ route('operations.show', $rentaOp->id) }}" class="btn btn-sm btn-outline">Ver Operación →</a>
                </div>
                @empty
                <p style="font-size:0.78rem; color:var(--text-muted);">Todavía no se le ha asignado ningún inmueble.</p>
                @endforelse
            </div>
        </div>
        @endif

        {{-- Proveedores del proceso --}}
        @if(in_array($operation->type, ['venta','renta']))
        <div style="order:5">
        @include('providers._charges-card', [
            'charges' => $operation->providerCharges()->with(['providerCompany', 'providerContact'])->latest()->get(),
            'providerCompanies' => $providerCompanies,
            'storeRoute' => route('operations.provider-charges.store', $operation->id),
        ])
        </div>
        @endif

        {{-- Venta: lo de promoción (gastos, fotos, estrategia) en una sección plegable; abierta solo antes de la oferta aceptada --}}
        @if($esVenta)
        <details class="card venta-promo" style="order:6; margin-bottom:0.75rem;" {{ array_search($operation->stage, \App\Models\Operation::VENTA_STAGES, true) < array_search('oferta_aceptada', \App\Models\Operation::VENTA_STAGES, true) ? 'open' : '' }}>
            <summary>📣 Promoción</summary>
            <div style="padding:0 .6rem .1rem;">
        @endif
        {{-- Gastos de promocion --}}
        @if(in_array($operation->type, ['venta','renta']))
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                    <span class="info-label" style="margin:0;">Gastos de Promoción</span>
                    <span style="font-size:0.9rem; font-weight:700; color:var(--text);">${{ number_format($operation->expenses->sum('amount'), 0) }}</span>
                </div>
                @foreach($operation->expenses->sortByDesc('created_at') as $expense)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.3rem 0; border-bottom:1px solid var(--border); font-size:0.8rem;">
                    <div>
                        <div style="font-weight:600;">{{ $expense->category_label }}</div>
                        @if($expense->description)<div style="color:var(--text-muted); font-size:0.72rem;">{{ $expense->description }}</div>@endif
                    </div>
                    <div style="display:flex; align-items:center; gap:0.4rem;">
                        <span>${{ number_format($expense->amount, 0) }}</span>
                        <form method="POST" action="{{ route('operations.expenses.destroy', [$operation->id, $expense->id]) }}" onsubmit="return confirm('¿Eliminar este gasto?');">
                            @csrf @method('DELETE')
                            <button type="submit" style="background:none; border:none; color:#ef4444; cursor:pointer; font-size:0.9rem;">&times;</button>
                        </form>
                    </div>
                </div>
                @endforeach
                <form method="POST" action="{{ route('operations.expenses.store', $operation->id) }}" style="display:flex; gap:0.4rem; margin-top:0.6rem; flex-wrap:wrap;">
                    @csrf
                    <select name="category" class="form-select" style="font-size:0.78rem; flex:1; min-width:110px;">
                        @foreach(\App\Models\OperationExpense::CATEGORIES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="description" class="form-input" placeholder="Descripción (opcional)" style="font-size:0.78rem; flex:1; min-width:100px;">
                    <input type="number" name="amount" class="form-input" placeholder="Monto" step="0.01" min="0" required style="font-size:0.78rem; width:90px;">
                    <button type="submit" class="btn btn-sm btn-outline">Agregar</button>
                </form>
            </div>
        </div>
        @endif


        {{-- Fotos y video del inmueble --}}
        @if(in_array($operation->type, ['venta','renta']) && in_array($operation->stage, ['fotos_video','carpeta_lista']) && $operation->property)
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">Fotos y Video</div>
                <div class="info-row"><span class="lbl">Fotos subidas</span><span class="val">{{ $operation->property->photos->count() }}</span></div>
                <div class="info-row"><span class="lbl">Recorrido en video</span><span class="val">{{ $operation->property->youtube_url ? '✓ Listo' : 'Pendiente' }}</span></div>
                <a href="{{ route('properties.edit', $operation->property_id) }}" class="btn btn-sm btn-outline" style="margin-top:0.5rem; display:inline-block;">Gestionar fotos/video →</a>
            </div>
        </div>
        @endif

        {{-- Trato con inquilino (camino único de renta, TratoRentaService, 2026-11-29): nace cuando el
             inquilino quiere apartar; hasta entonces, el botón para iniciarlo. --}}
        @if($operation->type === 'renta' && $operation->rentalProcess)
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">Trato con inquilino</div>
                <p style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.6rem;">Apartado, investigación, póliza, contrato y entrega; después, pagos y renovación.</p>
                <a href="{{ route('rentals.show', $operation->rentalProcess->id) }}" class="btn btn-sm btn-primary">Ver el trato →</a>
                @if(in_array($operation->rentalProcess->stage, ['activo', 'renovacion'], true))
                <a href="{{ route('admin.rentas.gestion.show', $operation->rentalProcess->id) }}" class="btn btn-sm btn-outline" style="margin-top:.4rem">Pagos y renovación →</a>
                @endif
            </div>
        </div>
        @elseif($operation->type === 'renta' && $operation->status === 'active')
        <div class="card" style="margin-bottom:0.75rem;border-left:3px solid #7c3aed">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-label" style="margin-bottom:0.5rem;">¿Ya hay inquilino?</div>
                <p style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.6rem;">Cuando el inquilino quiere formalizar o apartar, inicia el trato: ahí se lleva el apartado, la investigación, la póliza y el contrato.</p>
                <a href="{{ route('rentals.create', array_filter(['property' => $operation->property_id, 'owner' => $operation->client_id, 'tenant' => $operation->secondary_client_id])) }}" class="btn btn-sm btn-primary" style="background:#7c3aed;border-color:#7c3aed">✍️ Iniciar trato con inquilino</a>
            </div>
        </div>
        @endif

        {{-- Estrategia de Promocion --}}
        @if(in_array($operation->type, ['venta','renta']) && in_array($operation->stage, ['fotos_video','carpeta_lista']))
        <div class="card" style="margin-bottom:0.75rem;">
            <div class="card-body" style="padding:0.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                    <span class="info-label" style="margin:0;">Estrategia de Promoción</span>
                    @if($operation->marketingStrategy?->isApproved())
                        <span class="badge badge-green" style="font-size:0.68rem;">Aprobada</span>
                    @elseif($operation->marketingStrategy)
                        <span class="badge" style="font-size:0.68rem; background:#fef3c7; color:#b45309;">Sin aprobar</span>
                    @endif
                </div>

                @if(!$operation->marketingStrategy)
                    <p style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.6rem;">Define el público objetivo y los canales recomendados para promover este inmueble.</p>
                    <form method="POST" action="{{ route('operations.marketing-strategy.generate', $operation->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">Generar con IA</button>
                    </form>
                @else
                    @php $ms = $operation->marketingStrategy; @endphp
                    <form method="POST" action="{{ route('operations.marketing-strategy.update', [$operation->id, $ms->id]) }}" style="display:flex; flex-direction:column; gap:0.5rem;">
                        @csrf @method('PATCH')
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Perfil del comprador/inquilino</label>
                            <textarea name="perfil" class="form-input" rows="2" style="font-size:0.8rem;">{{ $ms->target_audience['perfil'] ?? '' }}</textarea>
                        </div>
                        <div style="display:flex; gap:0.5rem;">
                            <div style="flex:1;">
                                <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Rango de edad</label>
                                <input type="text" name="edad_rango" class="form-input" style="font-size:0.8rem;" value="{{ $ms->target_audience['edad_rango'] ?? '' }}">
                            </div>
                            <div style="flex:1;">
                                <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Ingresos estimados</label>
                                <input type="text" name="ingresos_estimado" class="form-input" style="font-size:0.8rem;" value="{{ $ms->target_audience['ingresos_estimado'] ?? '' }}">
                            </div>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Intereses (uno por línea)</label>
                            <textarea name="intereses" class="form-input" rows="3" style="font-size:0.8rem;">{{ implode("\n", $ms->target_audience['intereses'] ?? []) }}</textarea>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Posicionamiento</label>
                            <textarea name="positioning_summary" class="form-input" rows="3" style="font-size:0.8rem;">{{ $ms->positioning_summary }}</textarea>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Canales recomendados (uno por línea)</label>
                            <textarea name="recommended_channels" class="form-input" rows="3" style="font-size:0.8rem;">{{ implode("\n", $ms->recommended_channels ?? []) }}</textarea>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:0.2rem;">Puntos fuertes (uno por línea)</label>
                            <textarea name="key_selling_points" class="form-input" rows="3" style="font-size:0.8rem;">{{ implode("\n", $ms->key_selling_points ?? []) }}</textarea>
                        </div>
                        <div style="margin-top:0.25rem;">
                            <button type="submit" class="btn btn-sm btn-outline">Guardar cambios</button>
                        </div>
                    </form>
                    <div style="display:flex; gap:0.5rem; align-items:center; margin-top:0.5rem;">
                        <form method="POST" action="{{ route('operations.marketing-strategy.generate', $operation->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline">Regenerar con IA</button>
                        </form>
                        @unless($ms->isApproved())
                        <form method="POST" action="{{ route('operations.marketing-strategy.approve', [$operation->id, $ms->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">Aprobar</button>
                        </form>
                        @else
                        <span style="font-size:0.7rem; color:var(--text-muted);">Aprobada {{ $ms->approved_at->format('d/m/Y') }} por {{ $ms->approver->name ?? '—' }}</span>
                        @endunless
                    </div>
                @endif
            </div>
        </div>
        @endif

        @if($esVenta)
            </div>
        </details>
        @endif

        {{-- Stage Change --}}
        <div class="card" style="margin-bottom:0.75rem; order:1;">
            <div class="card-body" style="padding:0.85rem;">
                @if($esVenta)
                {{-- Igual que la columna del trato de renta: barra de etapas + etapa actual --}}
                <div class="tr-etapas">
                    @foreach($stageKeys as $i => $sk)<span class="{{ $i < $currentIdx ? 'hecha' : ($i === $currentIdx ? 'actual' : '') }}" title="{{ $availableStages[$sk] }}"></span>@endforeach
                </div>
                <div style="font-size:.82rem; font-weight:600; margin-bottom:.6rem; display:flex; align-items:center; gap:.4rem;">
                    <span class="stage-dot" style="background:{{ $operation->stage_color }};"></span>
                    {{ $availableStages[$operation->stage] ?? $operation->stage }}
                    <span style="color:var(--text-muted); font-weight:500;">· {{ $currentIdx + 1 }} de {{ count($stageKeys) }}</span>
                </div>
                @endif
                <div class="info-label">Cambiar Etapa</div>
                <form method="POST" action="{{ route('operations.update-stage', $operation->id) }}" class="stage-change-row">
                    @csrf @method('PATCH')
                    <select name="stage" class="form-select" style="font-size:0.8rem; flex:1;">
                        @foreach($availableStages as $sk => $sl) <option value="{{ $sk }}" {{ $operation->stage === $sk ? 'selected' : '' }}>{{ $sl }}</option> @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">Ir</button>
                </form>
            </div>
        </div>

        {{-- Operation Details --}}
        <div class="card" style="margin-bottom:0.75rem; order:3;">
            <div class="card-body" style="padding:0.85rem;">
                <div class="info-section" style="padding-top:0;">
                    <div class="info-label">Detalles</div>
                    @if($esVenta)
                    {{-- Lo que antes estaba en la tarjeta del cliente: vendedor(es) con su contacto, el inmueble y la oferta --}}
                    @foreach(\App\Support\PartesOperacion::vendedores($operation) as $vend)
                    @php $vTel = $vend->whatsapp ?: $vend->phone; @endphp
                    <div class="info-row"><span class="lbl">{{ $loop->first ? 'Vendedor' : '' }}</span><span class="val">
                        <a href="{{ route('clients.show', $vend->id) }}">{{ $vend->name }}</a>
                        @if($vTel) · <a href="https://wa.me/52{{ substr(preg_replace('/\D/', '', $vTel), -10) }}" target="_blank" title="WhatsApp">💬</a> <a href="tel:{{ $vTel }}" title="Llamar">📞</a>@endif
                    </span></div>
                    @endforeach
                    @if($operation->property)
                    <div class="info-row"><span class="lbl">Inmueble</span><span class="val"><a href="{{ route('properties.show', $operation->property_id) }}">{{ \Illuminate\Support\Str::limit($operation->property->title, 30) }}</a></span></div>
                    @endif
                    @if($ofertaAceptada)
                    <div class="info-row"><span class="lbl">Oferta</span><span class="val"><a href="javascript:void(0)" onclick="switchTab('oferta')">{{ $ofertaAceptada->folio }} aceptada</a></span></div>
                    @if($ofertaAceptada->forma_pago)
                    <div class="info-row"><span class="lbl">Pago</span><span class="val">{{ \Illuminate\Support\Str::limit($ofertaAceptada->forma_pago, 40) }}</span></div>
                    @endif
                    @endif
                    @endif
                    @if($operation->type === 'captacion' && $operation->target_type)
                    <div class="info-row"><span class="lbl">Destino</span><span class="val"><span class="badge badge-{{ $operation->target_type === 'venta' ? 'blue' : '' }}" style="{{ $operation->target_type === 'renta' ? 'background:#f3f0ff;color:#6d28d9;' : '' }}">{{ ucfirst($operation->target_type) }}</span></span></div>
                    @endif
                    @if($operation->sourceOperation)
                    <div class="info-row"><span class="lbl">Origen</span><span class="val"><a href="{{ route('operations.show', $operation->source_operation_id) }}">Captacion #{{ $operation->source_operation_id }}</a></span></div>
                    @endif
                    @php $spawned = $operation->spawnedOperations ?? collect(); @endphp
                    @if($spawned->count() > 0)
                    <div class="info-row"><span class="lbl">Generada</span><span class="val">@foreach($spawned as $sp)<a href="{{ route('operations.show', $sp->id) }}">{{ ucfirst($sp->type) }} #{{ $sp->id }}</a>{{ !$loop->last ? ', ' : '' }}@endforeach</span></div>
                    @endif
                    @if($operation->broker)
                    <div class="info-row"><span class="lbl">Broker</span><span class="val">{{ $operation->broker->name }}</span></div>
                    @endif
                    @if($operation->user)
                    <div class="info-row"><span class="lbl">Asignado</span><span class="val">{{ $operation->user->name }}</span></div>
                    @endif
                    @if($operation->amount)
                    <div class="info-row"><span class="lbl">Monto</span><span class="val" style="font-weight:700;">{{ $operation->currency ?? 'MXN' }} ${{ number_format($operation->amount, 0) }}</span></div>
                    @endif
                    @if($operation->monthly_rent)
                    <div class="info-row"><span class="lbl">Renta</span><span class="val" style="font-weight:700;">{{ $operation->currency ?? 'MXN' }} ${{ number_format($operation->monthly_rent, 0) }}/mes</span></div>
                    @endif
                    @if($operation->deposit_amount)
                    <div class="info-row"><span class="lbl">Deposito</span><span class="val">${{ number_format($operation->deposit_amount, 0) }}</span></div>
                    @endif
                    @if($operation->commission_percentage || $operation->commission_amount)
                    <div class="info-row"><span class="lbl">Comision</span><span class="val">@if($operation->commission_percentage){{ $operation->commission_percentage }}%@endif @if($operation->commission_amount) ${{ number_format($operation->commission_amount, 0) }}@endif</span></div>
                    @endif
                    @if($operation->guarantee_type)
                    <div class="info-row"><span class="lbl">Garantia</span><span class="val">{{ $operation->guarantee_type_label }}</span></div>
                    @endif
                    @if($operation->expected_close_date)
                    <div class="info-row"><span class="lbl">Cierre</span><span class="val">{{ $operation->expected_close_date->format('d/m/Y') }}</span></div>
                    @endif
                    @if($operation->lease_end_date)
                    <div class="info-row"><span class="lbl">Fin Contrato</span><span class="val">{{ $operation->lease_end_date->format('d/m/Y') }}
                        @if($operation->is_expired) <span class="badge badge-red" style="font-size:0.6rem;">Vencido</span>
                        @elseif($operation->days_until_expiration !== null && $operation->days_until_expiration <= 30) <span class="badge badge-yellow" style="font-size:0.6rem;">{{ $operation->days_until_expiration }}d</span>
                        @endif</span></div>
                    @endif
                    <div class="info-row"><span class="lbl">Creado</span><span class="val">{{ $operation->created_at->format('d/m/Y') }}</span></div>
                </div>

                @if($operation->notes)
                <div class="info-section">
                    <div class="info-label">Notas</div>
                    <div style="font-size:0.82rem; line-height:1.5;">{!! \App\Helpers\MentionHelper::render($operation->notes) !!}</div>
                </div>
                @endif

                <div class="info-section">
                    <div class="info-stat-grid">
                        <div><div class="info-stat-val">{{ $operation->documents->count() }}</div><div class="info-stat-lbl">Docs</div></div>
                        <div><div class="info-stat-val">{{ $operation->tasks->count() }}</div><div class="info-stat-lbl">Tareas</div></div>
                        <div><div class="info-stat-val">{{ $operation->contracts->count() }}</div><div class="info-stat-lbl">Contratos</div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Delete --}}
        <div class="card" style="order:9;">
            <div class="card-body" style="padding:0.85rem;">
                <form method="POST" action="{{ route('operations.destroy', $operation) }}" onsubmit="return confirm('Eliminar esta operacion?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" style="width:100%; justify-content:center;">Eliminar Operacion</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// La pestaña activa se recuerda por trato (2026-12-29): al guardar o generar algo se regresa a la misma, no a Historial
var HDV_TAB_KEY = 'hdv-tab:' + location.pathname;
function switchTab(name, btn) {
    if (!document.getElementById('tab-' + name)) return;
    try { sessionStorage.setItem(HDV_TAB_KEY, name); } catch (e) {}
    document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
    document.querySelectorAll('.tab-content').forEach(function(c) { c.classList.remove('active'); });
    document.getElementById('tab-' + name).classList.add('active');
    btn = btn || document.querySelector('.tab-btn[onclick*="switchTab(\'' + name + '\'"]');
    if (btn) btn.classList.add('active');
}
(function () {
    var h = (location.hash || '').replace(/^#(tab-)?/, '');
    var guardada = null;
    try { guardada = sessionStorage.getItem(HDV_TAB_KEY); } catch (e) {}
    var t = (h && document.getElementById('tab-' + h)) ? h : guardada;
    if (t && t !== 'timeline' && document.getElementById('tab-' + t)) switchTab(t);
})();

// ===== @MENTION AUTOCOMPLETE =====
(function() {
    var searchUrl = '{{ route("api.users.search") }}';
    var debounceTimer = null;

    document.querySelectorAll('.mention-input').forEach(function(textarea) {
        var dropdown = textarea.parentElement.querySelector('.mention-dropdown');
        if (!dropdown) return;
        var selectedIndex = -1;
        var items = [];

        textarea.addEventListener('input', function() {
            var mention = getMentionQuery(textarea);
            if (mention !== null && mention.length >= 1) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() { searchUsers(mention, dropdown, textarea); }, 200);
            } else { hideDropdown(dropdown); }
        });

        textarea.addEventListener('keydown', function(e) {
            if (dropdown.style.display === 'none') return;
            if (e.key === 'ArrowDown') { e.preventDefault(); selectedIndex = Math.min(selectedIndex + 1, items.length - 1); highlightItem(dropdown, selectedIndex); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); selectedIndex = Math.max(selectedIndex - 1, 0); highlightItem(dropdown, selectedIndex); }
            else if (e.key === 'Enter' && selectedIndex >= 0) { e.preventDefault(); insertMention(textarea, items[selectedIndex], dropdown); }
            else if (e.key === 'Escape') { hideDropdown(dropdown); }
        });

        textarea.addEventListener('blur', function() { setTimeout(function() { hideDropdown(dropdown); }, 200); });

        function searchUsers(query, dd, ta) {
            fetch(searchUrl + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(users) {
                items = users; selectedIndex = -1;
                if (!users.length) { hideDropdown(dd); return; }
                var html = '';
                users.forEach(function(u, i) {
                    var av = u.avatar ? '<img src="'+u.avatar+'">' : u.initial;
                    html += '<div class="mention-item" data-index="'+i+'" onmousedown="event.preventDefault();">'
                        + '<div class="m-avatar">'+av+'</div>'
                        + '<div><div class="m-name">'+escHtml(u.name)+'</div>'
                        + (u.title ? '<div class="m-title">'+escHtml(u.title)+'</div>' : '')
                        + '</div></div>';
                });
                dd.innerHTML = html; dd.style.display = 'block';
                dd.querySelectorAll('.mention-item').forEach(function(el) {
                    el.addEventListener('mousedown', function(ev) { ev.preventDefault(); insertMention(ta, items[parseInt(el.dataset.index)], dd); });
                });
            });
        }
    });

    function getMentionQuery(ta) {
        var before = ta.value.substring(0, ta.selectionStart);
        var m = before.match(/@([A-Za-z\u00C0-\u00FF\s]*)$/);
        return m ? m[1].trim() : null;
    }
    function insertMention(ta, user, dd) {
        var before = ta.value.substring(0, ta.selectionStart);
        var after = ta.value.substring(ta.selectionStart);
        var at = before.lastIndexOf('@');
        ta.value = before.substring(0, at) + '@' + user.name + ' ' + after;
        var np = at + user.name.length + 2;
        ta.setSelectionRange(np, np); ta.focus(); hideDropdown(dd);
    }
    function hideDropdown(dd) { dd.style.display = 'none'; }
    function highlightItem(dd, idx) { dd.querySelectorAll('.mention-item').forEach(function(el, i) { el.classList.toggle('selected', i === idx); }); }
    function escHtml(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
})();

// ── Adéndum de Comisión: esquema proporcional a los pagos ──────────────
// Regla de negocio: si el anticipo del comprador rebasa ~20% del precio,
// la comisión se cobra en la misma proporción a la firma del contrato y
// el resto a escrituras. Auto-calcula al cambiar esquema o comisión total;
// los montos siguen siendo editables a mano.
document.querySelectorAll('form[id^="adendum-form-"]').forEach(function(form) {
    var total    = form.querySelector('.adx-total');
    var esquema  = form.querySelector('.adx-esquema');
    var split    = form.querySelector('.adx-split');
    var contrato = form.querySelector('.adx-contrato');
    var escritura= form.querySelector('.adx-escritura');
    var precio   = parseFloat(form.dataset.precio) || 0;
    var anticipo = parseFloat(form.dataset.anticipo) || 0;

    function recalc() {
        var proporcional = esquema.value === 'proporcional';
        split.style.display = proporcional ? 'grid' : 'none';
        if (proporcional && precio > 0) {
            var t = parseFloat(total.value) || 0;
            var parte = Math.round(t * (anticipo / precio) * 100) / 100;
            contrato.value  = parte.toFixed(2);
            escritura.value = (t - parte).toFixed(2);
        }
    }

    esquema.addEventListener('change', recalc);
    total.addEventListener('input', function() { if (esquema.value === 'proporcional') recalc(); });
    if (esquema.value === 'proporcional') recalc();
});
</script>
@endsection
