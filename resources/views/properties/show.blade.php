@extends('layouts.app-sidebar')
@section('title', $property->title)

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una; anidarla descartaba la
     primera regla (.prop-layout, las dos columnas). docs/funcionalidades/ficha-propiedad-resumen.md --}}
.prop-layout { display: grid; grid-template-columns: 1fr 360px; gap: 1.25rem; align-items: start; }
@media (max-width: 1024px) { .prop-layout { grid-template-columns: 1fr; } }

/* Hero gallery */
.prop-hero {
    background: var(--card); border: 1px solid var(--border); border-radius: 12px;
    overflow: hidden; margin-bottom: 1.25rem;
}
.prop-gallery { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 200px 200px; gap: 3px; position: relative; }
.prop-gallery.single { grid-template-columns: 1fr; grid-template-rows: 380px; }
.prop-gallery.two { grid-template-columns: 1fr 1fr; grid-template-rows: 380px; }
.prop-gallery.three-plus .gal-main { grid-row: 1 / 3; }
.prop-gallery-item { overflow: hidden; cursor: pointer; position: relative; }
.prop-gallery-item img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.3s; }
.prop-gallery-item:hover img { transform: scale(1.03); }
.gal-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #172b4d, #1e3a8a); color: rgba(255,255,255,0.35); font-size: 4rem; }
.gal-more {
    position: absolute; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center;
    justify-content: center; color: #fff; font-size: 1.2rem; font-weight: 600;
}

/* Lightbox */
.lb-overlay {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.92); z-index: 1000;
    align-items: center; justify-content: center; flex-direction: column;
}
.lb-overlay.show { display: flex; }
.lb-img { max-width: 90vw; max-height: 80vh; object-fit: contain; border-radius: 8px; }
.lb-nav {
    position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,0.15);
    border: none; color: #fff; font-size: 1.5rem; width: 44px; height: 44px; border-radius: 50%;
    cursor: pointer; display: flex; align-items: center; justify-content: center; transition: background 0.15s;
}
.lb-nav:hover { background: rgba(255,255,255,0.3); }
.lb-prev { left: 16px; }
.lb-next { right: 16px; }
.lb-close {
    position: absolute; top: 16px; right: 16px; background: rgba(255,255,255,0.15);
    border: none; color: #fff; font-size: 1.3rem; width: 40px; height: 40px; border-radius: 50%;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
}
.lb-counter { color: rgba(255,255,255,0.6); font-size: 0.82rem; margin-top: 0.75rem; }
.lb-desc { color: rgba(255,255,255,0.8); font-size: 0.78rem; margin-top: 0.4rem; max-width: 600px; text-align: center; }

/* Property header */
.prop-header { padding: 1.25rem; }
.prop-header-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 0.5rem; }
.prop-price { font-size: 1.5rem; font-weight: 700; color: var(--text); line-height: 1; }
.prop-currency { font-size: 0.85rem; font-weight: 500; color: var(--text-muted); margin-left: 0.25rem; }
.prop-title { font-size: 1.05rem; font-weight: 600; color: var(--text); margin-bottom: 0.2rem; }
.prop-loc { font-size: 0.82rem; color: var(--text-muted); }

/* Badges row */
.prop-badges-row { display: flex; gap: 0.4rem; flex-wrap: wrap; padding: 0 1.25rem 0.75rem; }
.badge-purple { background: #f3f0ff; color: #6d28d9; }

/* Quick specs bar */
.prop-specs-bar {
    display: flex; gap: 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);
}
.prop-spec-item {
    flex: 1; text-align: center; padding: 0.65rem 0.5rem; border-right: 1px solid var(--border);
    font-size: 0.78rem;
}
.prop-spec-item:last-child { border-right: none; }
.prop-spec-val { font-weight: 700; font-size: 1rem; color: var(--text); }
.prop-spec-lbl { font-size: 0.68rem; color: var(--text-muted); }

/* Action bar */
.prop-actions {
    display: flex; gap: 0.5rem; padding: 0.75rem 1.25rem;
}
.prop-actions .btn { flex: 1; justify-content: center; }

/* Detail grid */
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem 1.25rem; }
.detail-item { padding: 0.4rem 0; }
.detail-label { font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 0.1rem; }
.detail-value { font-size: 0.88rem; font-weight: 500; }

/* Feature cards */
.feature-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; }
.feature-card {
    background: var(--bg); border-radius: var(--radius); padding: 0.75rem; text-align: center;
}
.feature-card-val { font-size: 1.2rem; font-weight: 700; color: var(--text); }
.feature-card-lbl { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; }

/* Side card */
.side-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; margin-bottom: 1rem; overflow: hidden; }
.side-card-header {
    padding: 0.8rem 1rem; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 0.85rem;
    display: flex; justify-content: space-between; align-items: center;
}
.side-card-body { padding: 1rem; }
.side-card-count {
    font-size: 0.7rem; background: var(--primary); color: #fff; padding: 0.1rem 0.5rem;
    border-radius: 10px; font-weight: 600;
}

/* Video */
.video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: var(--radius); }
.video-container iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; }

/* CRM Section cards */
.crm-section { background: var(--card); border: 1px solid var(--border); border-radius: 10px; margin-bottom: 1.25rem; overflow: hidden; }
.crm-section-header {
    padding: 0.8rem 1.25rem; border-bottom: 1px solid var(--border);
    display: flex; justify-content: space-between; align-items: center;
}
.crm-section-header h4 { font-size: 0.88rem; font-weight: 600; margin: 0; }
.crm-section-body { padding: 1rem 1.25rem; }
.crm-empty { font-size: 0.82rem; color: var(--text-muted); text-align: center; padding: 1.5rem 0; }

/* Tab pills for CRM */
.crm-tabs { display: flex; gap: 0.35rem; padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); overflow-x: auto; }
.crm-tab {
    padding: 0.35rem 0.75rem; border-radius: 16px; font-size: 0.75rem; font-weight: 500;
    border: 1px solid var(--border); background: var(--card); color: var(--text-muted);
    cursor: pointer; white-space: nowrap; transition: all 0.15s;
}
.crm-tab:hover { border-color: var(--primary); color: var(--text); }
.crm-tab.active { background: var(--primary); color: #fff; border-color: var(--primary); }

/* Client row */
.client-row {
    display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0;
    border-bottom: 1px solid var(--border);
}
.client-row:last-child { border-bottom: none; }
.client-avatar {
    width: 36px; height: 36px; border-radius: 50%; background: var(--primary); color: #fff;
    display: flex; align-items: center; justify-content: center; font-weight: 600;
    font-size: 0.78rem; flex-shrink: 0;
}
.client-info { flex: 1; min-width: 0; }
.client-name { font-size: 0.85rem; font-weight: 500; }
.client-meta { font-size: 0.72rem; color: var(--text-muted); }
.client-tags { display: flex; gap: 0.3rem; flex-shrink: 0; }

/* Deal row */
.deal-row {
    display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 0;
    border-bottom: 1px solid var(--border);
}
.deal-row:last-child { border-bottom: none; }
.deal-stage {
    font-size: 0.7rem; font-weight: 600; padding: 0.2rem 0.55rem; border-radius: 12px;
    color: #fff; flex-shrink: 0;
}
.deal-info { flex: 1; min-width: 0; }
.deal-client { font-size: 0.85rem; font-weight: 500; }
.deal-meta { font-size: 0.72rem; color: var(--text-muted); }
.deal-amount { font-size: 0.85rem; font-weight: 600; color: var(--primary); flex-shrink: 0; }

/* Operation row */
.op-row {
    display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.65rem 0;
    border-bottom: 1px solid var(--border);
}
.op-row:last-child { border-bottom: none; }
.op-type-badge {
    font-size: 0.68rem; font-weight: 600; padding: 0.15rem 0.5rem; border-radius: 4px;
    text-transform: uppercase; letter-spacing: 0.3px; flex-shrink: 0;
}
.op-type-venta { background: #dbeafe; color: #1d4ed8; }
.op-type-renta { background: #fef3c7; color: #92400e; }
.op-type-captacion { background: #f3e8ff; color: #7c3aed; }

/* Timeline */
.timeline-item {
    display: flex; gap: 0.75rem; padding: 0.55rem 0; border-bottom: 1px solid var(--border);
}
.timeline-item:last-child { border-bottom: none; }
.timeline-icon {
    width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center;
    justify-content: center; font-size: 0.8rem; flex-shrink: 0;
}
.timeline-icon-call { background: #dbeafe; color: #2563eb; }
.timeline-icon-email { background: #fce7f3; color: #db2777; }
.timeline-icon-visit { background: #d1fae5; color: #059669; }
.timeline-icon-meeting { background: #fef3c7; color: #d97706; }
.timeline-icon-whatsapp { background: #dcfce7; color: #16a34a; }
.timeline-icon-note { background: #f1f5f9; color: #64748b; }
.timeline-body { flex: 1; min-width: 0; }
.timeline-text { font-size: 0.82rem; }
.timeline-meta { font-size: 0.7rem; color: var(--text-muted); margin-top: 0.15rem; }

/* Email row */
.email-row {
    display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0;
    border-bottom: 1px solid var(--border);
}
.email-row:last-child { border-bottom: none; }
.email-status { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.email-status-sent { background: var(--success); }
.email-status-failed { background: var(--danger); }
.email-status-pending { background: #f59e0b; }
.email-info { flex: 1; min-width: 0; }
.email-subject { font-size: 0.82rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.email-to { font-size: 0.72rem; color: var(--text-muted); }
.email-stats { flex-shrink: 0; text-align: right; }
.email-opens { font-size: 0.7rem; color: var(--text-muted); }
.email-date { font-size: 0.7rem; color: var(--text-muted); }

@media (max-width: 768px) {
    .prop-gallery { grid-template-rows: 180px 180px; }
    .prop-gallery.single { grid-template-rows: 240px; }
    .prop-gallery.two { grid-template-rows: 240px; }
    .feature-cards { grid-template-columns: repeat(2, 1fr); }
    .deal-row, .op-row { flex-wrap: wrap; }
    .prop-header-top { flex-direction: column; }
    .prop-specs-bar { flex-wrap: wrap; }
    .prop-spec-item { flex: 1 1 auto; min-width: 25%; }
}
.pr-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border: 1px solid var(--border); border-radius: 10px; background: var(--card); margin: .9rem 1.25rem; }
.pr-strip > div { padding: .65rem .9rem; border-right: 1px solid var(--border); min-width: 0; }
.pr-strip > div:last-child { border-right: none; }
.pr-lbl { font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); margin-bottom: .15rem; }
.pr-val { font-size: .84rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pr-val a { color: inherit; }
.pr-sub { font-size: .74rem; color: var(--text-muted); font-weight: 400; }
.pr-falta { display: flex; gap: .35rem; flex-wrap: wrap; align-items: center; margin: -.3rem 1.25rem .9rem; font-size: .76rem; }
.pr-falta a { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 2px 9px; border-radius: 12px; text-decoration: none; }
.pr-falta a:hover { border-color: #f59e0b; }
@media (max-width: 900px) { .pr-strip { grid-template-columns: 1fr 1fr; } .pr-strip > div { border-bottom: 1px solid var(--border); } }

/* ── Ficha en claro (piloto versión 2 de colores, 2026-12-15) ── */
.pf { margin-bottom: 1.1rem; }
.pf-volver { display: inline-block; font-size: .8rem; color: var(--ui-tenue-2, #64748b); text-decoration: none; margin-bottom: .6rem; font-weight: 600; }
.pf-volver:hover { color: var(--ui-acento, #2563eb); }
.pf-galeria { position: relative; border: 0; border-radius: 18px; background: #e2e8f0; margin-bottom: 1.1rem; box-shadow: 0 1px 2px rgba(15,23,42,.05); }
.pf-galeria .prop-gallery { grid-template-rows: 230px 230px; }
.pf-galeria .prop-gallery.single, .pf-galeria .prop-gallery.two { grid-template-rows: 420px; }
.pf-estado { position: absolute; top: 14px; right: 14px; background: #fff; border-radius: 99px; padding: .35rem .85rem; font-size: .8rem; font-weight: 700; display: inline-flex; align-items: center; gap: .4rem; box-shadow: 0 2px 8px rgba(15,23,42,.12); }
.pf-estado i { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.pf-info { display: flex; gap: 1.5rem; align-items: stretch; justify-content: space-between; flex-wrap: wrap; padding: 0 .3rem 1rem; border-bottom: 1px solid #e8ecf2; }
.pf-principal { min-width: 0; flex: 1; }
.pf-precio { font-size: 2.6rem; font-weight: 800; color: #0f172a; letter-spacing: -.03em; line-height: 1.05; font-variant-numeric: tabular-nums; }
.pf-precio span { font-size: .95rem; font-weight: 600; color: #64748b; letter-spacing: 0; }
.pf-titulo { font-size: 1.2rem; font-weight: 700; color: #1e293b; margin: .35rem 0 .2rem; line-height: 1.3; }
.pf-dir { font-size: .9rem; color: #64748b; }
.pf-chips { display: flex; gap: .45rem; flex-wrap: wrap; align-items: center; margin-top: .75rem; }
.pf-chip { font-size: .8rem; font-weight: 700; padding: .35rem .85rem; border-radius: 99px; }
.pf-chip.azul { background: #eef2ff; color: #1d4ed8; } .pf-chip.verde { background: #e8f5ee; color: #15803d; } .pf-chip.gris { background: #f1f5f9; color: #475569; }
.pf-compartir { display: inline-flex; gap: .3rem; margin-left: .3rem; }
.pf-compartir button { border: 1px solid #e2e8f0; background: #fff; border-radius: 99px; width: 32px; height: 32px; cursor: pointer; font-size: .85rem; }
.pf-compartir button:hover { border-color: #2563eb; }
.pf-specs { display: flex; align-items: stretch; }
.pf-specs > div { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: .2rem 1.4rem; border-left: 1px solid #e8ecf2; min-width: 92px; }
.pf-specs svg { width: 28px; height: 28px; fill: none; stroke: #1e293b; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; margin-bottom: .3rem; }
.pf-specs b { font-size: 1.35rem; color: #0f172a; line-height: 1.1; }
.pf-specs span { font-size: .8rem; color: #64748b; }
.pf-barra { display: flex; align-items: center; gap: 1.6rem; flex-wrap: wrap; padding: 1rem .3rem; border-bottom: 1px solid #e8ecf2; }
.pf-dato { display: flex; gap: .6rem; align-items: center; }
.pf-dato .ic { width: 36px; height: 36px; border-radius: 10px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
.pf-dato small { display: block; font-size: .74rem; color: #64748b; }
.pf-dato b, .pf-dato a { font-size: .95rem; font-weight: 700; color: #0f172a; text-decoration: none; }
.pf-dato a:hover { color: #2563eb; }
.pf-dato b.tenue { color: #94a3b8; font-weight: 600; }
.pf-dato em { display: block; font-style: normal; font-size: .74rem; color: #64748b; }
.pf-acciones { margin-left: auto; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
.pf-btn { display: inline-flex; align-items: center; gap: .35rem; padding: .55rem 1rem; border-radius: 12px; border: 1px solid #dbe1ea; background: #fff; color: #1e293b; font-size: .86rem; font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; list-style: none; }
.pf-btn::-webkit-details-marker { display: none; }
.pf-btn:hover { border-color: #2563eb; color: #1d4ed8; }
.pf-btn-primario { background: #2563eb; border-color: #2563eb; color: #fff; }
.pf-btn-primario:hover { background: #1d4ed8; color: #fff; }
.pf-mas { position: relative; }
.pf-mas-menu { position: absolute; right: 0; top: calc(100% + 6px); z-index: 30; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 18px 40px -12px rgba(15,23,42,.25); padding: .35rem; min-width: 260px; display: flex; flex-direction: column; }
.pf-mas-item { display: block; width: 100%; text-align: left; padding: .55rem .75rem; border: 0; background: none; border-radius: 9px; font-size: .86rem; color: #1e293b; text-decoration: none; cursor: pointer; font-family: inherit; }
.pf-mas-item:hover { background: #f1f5f9; color: #1d4ed8; }
.pf-mas-menu form { display: block !important; margin: 0; }
@media (max-width: 900px) { .pf-specs { width: 100%; } .pf-specs > div:first-child { border-left: 0; } .pf-acciones { margin-left: 0; } .pf-precio { font-size: 2rem; } }
@endsection

@section('content')
@php
    $types = ['House'=>'Casa','CondoHouse'=>'Casa en condominio','Apartment'=>'Depto','Land'=>'Terreno','Office'=>'Oficina','Commercial'=>'Comercial','Warehouse'=>'Bodega','Building'=>'Edificio'];
    $opLabels = ['sale'=>'Venta','rental'=>'Renta','temporary_rental'=>'Renta Temporal'];
    $photos = $property->photos->sortBy(fn($p) => $p->is_primary ? 0 : 1)->values();
    $primary = $property->primaryPhoto();
    $mainSrc = $primary ? asset('storage/' . $primary->path) : ($property->photo ? asset('storage/' . $property->photo) : null);

    $dealStages = [
        'lead' => ['Lead', '#94a3b8'], 'contact' => ['Contacto', '#60a5fa'], 'visit' => ['Visita', '#818cf8'],
        'negotiation' => ['Negociacion', '#a78bfa'], 'offer' => ['Oferta', '#f59e0b'],
        'closing' => ['Cierre', '#f97316'], 'won' => ['Ganado', '#10b981'], 'lost' => ['Perdido', '#ef4444'],
    ];
    $interactionIcons = [
        'call' => ['&#128222;', 'timeline-icon-call'], 'email' => ['&#9993;', 'timeline-icon-email'],
        'visit' => ['&#127968;', 'timeline-icon-visit'], 'meeting' => ['&#128197;', 'timeline-icon-meeting'],
        'whatsapp' => ['&#128172;', 'timeline-icon-whatsapp'], 'note' => ['&#128221;', 'timeline-icon-note'],
    ];
@endphp

{{-- Ficha de la propiedad en CLARO (piloto «versión 2 de colores», 2026-12-15, docs/funcionalidades/sistema-diseno.md):
     las fotos y los datos mandan; el azul marino queda solo en el menú. Un botón principal (Editar), tres secundarios y el
     resto en «Más acciones». Mismos datos, formularios y ligas que antes. --}}
<div class="pf">
    <a href="{{ route('properties.index') }}" class="pf-volver">← Propiedades</a>
    <div class="prop-hero pf-galeria">
    {{-- Gallery Grid --}}
    @php
        $photoCount = $photos->count();
        $galClass = $photoCount === 0 ? 'single' : ($photoCount === 1 ? 'single' : ($photoCount === 2 ? 'two' : 'three-plus'));
    @endphp
    <div class="prop-gallery {{ $galClass }}">
        @if($photoCount === 0)
            <div class="prop-gallery-item" style="position:relative;">
                <div class="gal-placeholder">&#8962;</div>
                @if(config('services.google_maps.key') && ($property->address || $property->colony))
                <form method="POST" action="{{ route('properties.fetch-street-view', $property) }}" style="position:absolute;bottom:10px;left:50%;transform:translateX(-50%);">
                    @csrf
                    <button type="submit" class="btn btn-outline" style="background:rgba(255,255,255,.92);font-size:.75rem;padding:.35rem .85rem;white-space:nowrap;backdrop-filter:blur(4px);">
                        📍 Generar foto de fachada
                    </button>
                </form>
                @endif
            </div>
        @elseif($photoCount === 1)
            <div class="prop-gallery-item" onclick="openLightbox(0)">
                <img src="{{ asset('storage/' . $photos[0]->path) }}" alt="{{ $property->title }}">
            </div>
        @elseif($photoCount === 2)
            @foreach($photos->take(2) as $i => $photo)
            <div class="prop-gallery-item" onclick="openLightbox({{ $i }})">
                <img src="{{ asset('storage/' . $photo->path) }}" alt="">
            </div>
            @endforeach
        @else
            <div class="prop-gallery-item gal-main" onclick="openLightbox(0)">
                <img src="{{ asset('storage/' . $photos[0]->path) }}" alt="{{ $property->title }}">
            </div>
            @foreach($photos->slice(1, 2) as $i => $photo)
            <div class="prop-gallery-item" onclick="openLightbox({{ $loop->index + 1 }})" style="position:relative;">
                <img src="{{ asset('storage/' . $photo->path) }}" alt="">
                @if($loop->last && $photoCount > 3)
                <div class="gal-more">+{{ $photoCount - 3 }} mas</div>
                @endif
            </div>
            @endforeach
        @endif
    </div>

        <span class="pf-estado" style="color:{{ $resumen['estado_color'] }}"><i style="background:{{ $resumen['estado_color'] }}"></i>{{ $resumen['estado'] }}</span>
    </div>

    <div class="pf-info">
        <div class="pf-principal">
            <div class="pf-precio">${{ number_format($property->price, 0) }} <span>{{ $property->currency ?? 'MXN' }}{{ in_array($property->operation_type, ['rental', 'temporary_rental']) ? ' / mes' : '' }}</span></div>
            <h1 class="pf-titulo">{{ $property->title }}</h1>
            <div class="pf-dir">📍 {{ implode(', ', array_filter([$property->address, $property->colony, $property->city])) ?: 'Sin ubicación' }}@if($property->zipcode) · C.P. {{ $property->zipcode }}@endif</div>
            <div class="pf-chips">
                <span class="pf-chip azul">{{ $types[$property->property_type] ?? $property->property_type }}</span>
                @if($property->operation_type)<span class="pf-chip verde">{{ $opLabels[$property->operation_type] ?? $property->operation_type }}</span>@endif
                @if($property->furnished)<span class="pf-chip gris">Amueblado</span>@endif
                @if($property->isPublishedToEasyBroker())<span class="pf-chip gris">EasyBroker</span>@endif
                <span class="pf-compartir">
                    <button type="button" onclick="shareWhatsApp()" title="Compartir por WhatsApp">💬</button>
                    <button type="button" onclick="shareEmail()" title="Compartir por correo">✉</button>
                    <button type="button" onclick="copyPropertyLink(this)" title="Copiar enlace">🔗</button>
                </span>
            </div>
        </div>
        <div class="pf-specs">
            @if($property->bedrooms !== null)<div><svg viewBox="0 0 24 24"><path d="M3 18V8m0 6h18v4M21 14v-3a3 3 0 0 0-3-3h-7v6M7 11a1.5 1.5 0 1 0 0-.01"/></svg><b>{{ $property->bedrooms }}</b><span>Recámaras</span></div>@endif
            @if($property->bathrooms !== null)<div><svg viewBox="0 0 24 24"><path d="M4 12h16v3a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5v-3zM6 12V6a2 2 0 0 1 4 0M7 20l-1 2m11-2 1 2"/></svg><b>{{ $property->bathrooms }}</b><span>Baños</span></div>@endif
            @if($property->area)<div><svg viewBox="0 0 24 24"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg><b>{{ number_format($property->area, 0) }}</b><span>m²</span></div>@endif
            @if($property->parking !== null)<div><svg viewBox="0 0 24 24"><path d="M5 16V11l2-5h10l2 5v5M5 16h14M5 16v2m14-2v2M7.5 13h.01M16.5 13h.01"/></svg><b>{{ $property->parking }}</b><span>Cajones</span></div>@endif
        </div>
    </div>

    <div class="pf-barra">
        <div class="pf-dato"><span class="ic">👤</span><div><small>Propietario</small>@if($property->owner)<a href="{{ route('clients.show', $property->owner) }}">{{ $property->owner->name }}</a>@if($property->owner_relation === 'representante')<em> · representante</em>@endif @else<b class="tenue">Sin ligar</b>@endif</div></div>
        <div class="pf-dato"><span class="ic">🤝</span><div><small>Operación activa</small>@if($resumen['operacion'])<a href="{{ $resumen['operacion']['url'] }}">{{ $resumen['operacion']['texto'] }}</a>@if($resumen['operacion']['mas'])<em> +{{ $resumen['operacion']['mas'] }}</em>@endif @else<b class="tenue">Ninguna</b>@endif</div></div>
        <div class="pf-dato"><span class="ic">👁</span><div><small>Visitas</small><b>{{ $resumen['visitas'] }} {{ $resumen['visitas'] === 1 ? 'registrada' : 'registradas' }}</b>@if($resumen['proxima_visita'])<em>próxima {{ $resumen['proxima_visita']->translatedFormat('D d M') }}</em>@elseif($resumen['ultima_opinion'])<em>{{ $resumen['ultima_opinion']['reaccion'] }}</em>@endif</div></div>
        <div class="pf-acciones">
            <a href="{{ route('properties.edit', $property) }}" class="pf-btn pf-btn-primario">&#9998; Editar</a>
            <a href="{{ route('properties.pdf', $property) }}" target="_blank" class="pf-btn">&#128196; Ficha PDF</a>
            <button type="button" onclick="document.getElementById('fichaModal').style.display='flex'" class="pf-btn">&#9993; Enviar ficha</button>
            <button type="button" onclick="document.getElementById('visitModal').style.display='flex'" class="pf-btn">&#128197; Agendar visita</button>
            <details class="pf-mas">
                <summary class="pf-btn">Más acciones ▾</summary>
                <div class="pf-mas-menu">
        
        
        
        {{-- Leads y clientes que cuadran (docs/funcionalidades/enviar-a-interesados.md) --}}
        <a href="{{ route('properties.interesados', $property) }}" class="pf-mas-item">&#128227; Enviar a interesados</a>
        {{-- Publicar en redes (docs/funcionalidades/redes-publicar.md): post con sus fotos; si está reservada/vendida lleva letrero --}}
        @if(Route::has('admin.facebook.desde-propiedad') && $property->photos->isNotEmpty())
        <form method="POST" action="{{ route('admin.facebook.desde-propiedad', $property) }}" style="display:contents;">@csrf
            <button type="submit" class="pf-mas-item" title="Crea el post para Facebook e Instagram con la galería del inmueble">&#128241; Publicar en redes</button>
        </form>
        @endif
        {{-- Toggle Destacada --}}
        <form method="POST" action="{{ route('properties.toggle-featured', $property) }}" style="display:contents;">
            @csrf @method('PATCH')
            <button type="submit" class="pf-mas-item" style="{{ $property->is_featured ? 'color:#f59e0b; border-color:#f59e0b; background:#fef3c7;' : '' }}"
                title="{{ $property->is_featured ? 'Quitar de destacadas' : 'Marcar como destacada en el home' }}">
                &#9733; {{ $property->is_featured ? 'Destacada' : 'Destacar' }}
            </button>
        </form>
        @if(in_array($property->operation_type, ['rental', 'temporary_rental']))
            {{-- El trato nace cuando el inquilino quiere apartar (docs/funcionalidades/trato-de-renta.md) --}}
            <a href="{{ route('rentals.create', array_filter(['property' => $property->id, 'owner' => $property->client_id])) }}" class="pf-mas-item" title="Cuando el inquilino quiere formalizar o apartar">&#9997;&#65039; Iniciar trato con inquilino</a>
        @endif
        @if(in_array($property->property_type, ['Land', 'House']) && $property->operation_type === 'sale')
            <a href="{{ route('properties.development-profile.edit', $property) }}" class="pf-mas-item">&#127959; Perfil técnico</a>
            <a href="{{ route('properties.ficha-tecnica.send-form', $property) }}" class="pf-mas-item">&#127981; Ficha técnica a constructoras</a>
        @endif
        {{-- Para el DUEÑO, se entrega impreso en la visita 2 (docs/funcionalidades/paquete-entrega.md). También casa en
             condominio (2026-12-09, Sánchez Azcona): el valor por terreno sale como su parte, con el aviso de condóminos. --}}
        {{-- Departamentos y demás (2026-12-09): versión depto (valor, posición en su colonia, 3 precios, vender o rentar, neto) --}}
        @if($property->operation_type === 'sale')
            <a href="{{ route('properties.paquete-entrega.pdf', $property) }}" target="_blank" class="pf-mas-item" title="{{ \App\Support\PaqueteEntrega::tipo($property) === 'predio' ? 'Lo que permite su predio, valor como casa vs. terreno, sus 3 opciones y lo que le quedaría. Requiere Opinión de Valor finalizada y SEDUVI.' : 'Valor, dónde queda en su colonia, 3 precios de salida, vender o rentar y lo que le quedaría. Requiere Opinión de Valor finalizada.' }}">&#128209; Paquete de entrega al dueño</a>
        @endif
        @if($property->assignedUser?->phone)
            <a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($property->assignedUser->phone) }}" target="_blank" class="pf-mas-item">&#128172; Responsable</a>
        @endif
        {{-- Inmueble en venta sin operación (nunca pasó por captación): crearla para habilitar compradores y ofertas (2026-12-07) --}}
        @if($property->operation_type === 'sale' && $property->client_id && ! \App\Models\Operation::where('type', 'venta')->where('property_id', $property->id)->where('status', 'active')->exists())
            <form method="POST" action="{{ route('properties.operacion-venta.store', $property) }}" style="display:inline;">@csrf
                <button type="submit" class="pf-mas-item" title="Para generar Cartas Oferta y habilitar compradores en el Portal">&#10133; Crear operación de venta</button>
            </form>
        @endif
        
</div>
            </details>
        </div>
    </div>
</div>

@if($resumen['falta'])
<x-ui.aviso color="ambar"><strong>Le falta:</strong>
    @foreach($resumen['falta'] as [$txt, $url])<a href="{{ $url }}">{{ $txt }}</a>@if(! $loop->last) · @endif @endforeach
</x-ui.aviso>
@endif

{{-- Flash message --}}
@if(session('success'))
<div style="position:fixed;top:1.25rem;right:1.25rem;z-index:9999;background:#d1fae5;border:1px solid #6ee7b7;color:#047857;padding:.85rem 1.25rem;border-radius:8px;font-size:.9rem;max-width:380px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
    {{ session('success') }}
</div>
<script>setTimeout(function(){ var el = document.querySelector('[style*="d1fae5"]'); if(el) el.remove(); }, 5000);</script>
@endif

{{-- Lightbox --}}
<div class="lb-overlay" id="lightbox" onclick="if(event.target===this) closeLightbox()">
    <button class="lb-close" onclick="closeLightbox()">&times;</button>
    <button class="lb-nav lb-prev" onclick="lbNav(-1)">&#8249;</button>
    <img class="lb-img" id="lbImg" src="" alt="">
    <button class="lb-nav lb-next" onclick="lbNav(1)">&#8250;</button>
    <div class="lb-counter" id="lbCounter"></div>
    <div class="lb-desc" id="lbDesc"></div>
</div>

<div class="prop-layout ui-ficha">
    {{-- LEFT: Details + CRM --}}
    <div>
        {{-- Features --}}
        @if($property->bedrooms !== null || $property->bathrooms !== null || $property->area || $property->parking !== null || $property->floors || $property->half_bathrooms || $property->floor_number || $property->condition || $property->monthly_rent_price)
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-body">
                <div style="font-weight:600; font-size:0.9rem; margin-bottom:0.75rem;">Caracteristicas</div>
                <div class="feature-cards">
                    @if($property->bedrooms !== null)
                    <div class="feature-card"><div class="feature-card-val">{{ $property->bedrooms }}</div><div class="feature-card-lbl">Recámaras</div></div>
                    @endif
                    @if($property->bathrooms !== null)
                    <div class="feature-card"><div class="feature-card-val">{{ $property->bathrooms }}</div><div class="feature-card-lbl">Baños</div></div>
                    @endif
                    @if($property->half_bathrooms)
                    <div class="feature-card"><div class="feature-card-val">{{ $property->half_bathrooms }}</div><div class="feature-card-lbl">Medios banos</div></div>
                    @endif
                    @if($property->parking !== null)
                    <div class="feature-card"><div class="feature-card-val">{{ $property->parking }}</div><div class="feature-card-lbl">Estacionamiento</div></div>
                    @endif
                    @if($property->floors)
                    <div class="feature-card"><div class="feature-card-val">{{ $property->floors }}</div><div class="feature-card-lbl">Pisos</div></div>
                    @endif
                </div>
                @if($property->lot_area || $property->construction_area || $property->area)
                <div class="feature-cards" style="margin-top:0.5rem;">
                    @if($property->lot_area)
                    <div class="feature-card"><div class="feature-card-val">{{ number_format($property->lot_area, 0) }}</div><div class="feature-card-lbl">m&sup2; Terreno</div></div>
                    @endif
                    @if($property->construction_area)
                    <div class="feature-card"><div class="feature-card-val">{{ number_format($property->construction_area, 0) }}</div><div class="feature-card-lbl">m&sup2; Construccion</div></div>
                    @endif
                    @if($property->area)
                    <div class="feature-card"><div class="feature-card-val">{{ number_format($property->area, 0) }}</div><div class="feature-card-lbl">m&sup2; Total</div></div>
                    @endif
                </div>
                @endif
                @if($property->year_built || $property->maintenance_fee || $property->furnished)
                <div style="display:flex; gap:1.5rem; flex-wrap:wrap; margin-top:0.75rem; font-size:0.85rem; color:var(--text-muted);">
                    @if($property->year_built)
                    <span>Ano: <strong style="color:var(--text);">{{ $property->year_built }}</strong></span>
                    @endif
                    @if($property->maintenance_fee)
                    <span>Mantenimiento: <strong style="color:var(--text);">${{ number_format($property->maintenance_fee, 0) }}/mes</strong></span>
                    @endif
                    @if($property->furnished)
                    <span>{{ match($property->furnished) { 'amueblado' => 'Amueblado', 'semi_amueblado' => 'Semi amueblado', default => 'Sin amueblar' } }}</span>
                    @endif
                </div>
                @endif
                {{-- 2026-12-03 "capturar una vez": lo que pasa solo a la Opinión de Valor --}}
                @php
                    $pv = array_filter([
                        'Piso' => $property->floor_number ? ($property->floor_number == 1 ? 'Planta baja' : $property->floor_number) : null,
                        'Elevador' => $property->has_elevator === null ? null : ($property->has_elevator ? 'Sí' : 'No'),
                        'Terraza/roof/jardín' => $property->exterior_area ? number_format($property->exterior_area, 0) . ' m²' : null,
                        'Bodega' => $property->has_storage === null ? null : ($property->has_storage ? 'Sí' : 'No'),
                        'Conservación' => \App\Models\Property::CONDITIONS[$property->condition] ?? null,
                        'Posición' => \App\Models\Property::UNIT_POSITIONS[$property->unit_position] ?? null,
                        'Vista' => \App\Models\Property::VIEWS[$property->views] ?? null,
                        'Situación legal' => \App\Models\Property::LEGAL_STATUSES[$property->legal_status] ?? null,
                        'Interior' => $property->interior_number,
                    ], fn ($x) => $x !== null && $x !== '');
                    $esRentaP = in_array($property->operation_type, ['rental', 'temporary_rental'], true);
                    $rentaP = $esRentaP ? array_filter([
                        'Renta mensual' => $property->monthly_rent_price ? '$' . number_format($property->monthly_rent_price) : null,
                        'Plazo mínimo' => $property->minimum_lease_months ? $property->minimum_lease_months . ' meses' : null,
                        'Mascotas' => $property->allows_pets === null ? null : ($property->allows_pets ? 'Se aceptan' : 'No'),
                        'Disponible desde' => $property->available_from?->format('d/m/Y'),
                        'Incluye' => $property->included_services ? collect($property->included_services)->map(fn ($k) => \App\Models\Property::SERVICIOS_RENTA[$k] ?? $k)->implode(', ') : null,
                    ]) : [];
                @endphp
                @if($pv || $rentaP)
                <div style="display:flex; gap:.4rem 1.25rem; flex-wrap:wrap; margin-top:0.75rem; font-size:0.83rem; color:var(--text-muted);">
                    @foreach($pv + $rentaP as $k => $v)<span>{{ $k }}: <strong style="color:var(--text);">{{ $v }}</strong></span>@endforeach
                </div>
                @endif
                @if($property->amenities && count($property->amenities))
                <div style="margin-top:0.75rem;">
                    <div style="font-size:0.8rem; color:var(--text-muted); margin-bottom:0.35rem;">Amenidades</div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.3rem;">
                        @foreach($property->amenities as $amenity)
                        <span class="badge badge-blue" style="font-size:0.72rem;">{{ str_replace('_', ' ', ucfirst($amenity)) }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Description --}}
        @if($property->description)
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-body">
                <div style="font-weight:600; font-size:0.9rem; margin-bottom:0.5rem;">Descripcion</div>
                <div style="font-size:0.88rem; line-height:1.65; white-space:pre-line; color:var(--text);">{{ $property->description }}</div>
            </div>
        </div>
        @endif

        {{-- YouTube --}}
        @if($property->youtube_url)
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-body">
                <div style="font-weight:600; font-size:0.9rem; margin-bottom:0.5rem;">Video</div>
                @php
                    $ytId = null;
                    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{11})/', $property->youtube_url, $m)) $ytId = $m[1];
                @endphp
                @if($ytId)
                    <div class="video-container"><iframe src="https://www.youtube.com/embed/{{ $ytId }}" allowfullscreen></iframe></div>
                @else
                    <a href="{{ $property->youtube_url }}" target="_blank" class="btn btn-outline btn-sm">Ver video &rarr;</a>
                @endif
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- CRM SECTION: Pipeline / Deals                         --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        @include('properties._opiniones-visitas')
        @include('properties._rechazos')

        <div class="crm-section">
            <div class="crm-section-header">
                <h4>&#128200; Clientes interesados</h4>
                @if($deals->count())
                <span class="side-card-count">{{ $deals->count() }}</span>
                @endif
            </div>
            <div class="crm-section-body">
                @forelse($deals as $deal)
                <div class="deal-row">
                    @php $ds = $dealStages[$deal->stage] ?? [$deal->stage, '#94a3b8']; @endphp
                    <span class="deal-stage" style="background:{{ $ds[1] }}">{{ $ds[0] }}</span>
                    <div class="deal-info">
                        <div class="deal-client">
                            @if($deal->client)
                                <a href="{{ route('clients.show', $deal->client) }}" style="color:var(--text); text-decoration:none;">{{ $deal->client->name }}</a>
                            @else
                                Sin cliente
                            @endif
                        </div>
                        <div class="deal-meta">
                            {{ $deal->created_at->format('d/m/Y') }}
                            @if($deal->expected_close_date) &middot; Cierre est: {{ $deal->expected_close_date->format('d/m/Y') }} @endif
                            @if($deal->broker) &middot; {{ $deal->broker->name }} @endif
                        </div>
                    </div>
                    @if($deal->amount > 0)
                    <div class="deal-amount">${{ number_format($deal->amount, 0) }}</div>
                    @endif
                </div>
                @empty
                <div class="crm-empty">No hay deals asociados a esta propiedad</div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- CRM SECTION: Operaciones                               --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <div class="crm-section">
            <div class="crm-section-header">
                <h4>&#128204; Operaciones</h4>
                @if($operations->count())
                <span class="side-card-count">{{ $operations->count() }}</span>
                @endif
            </div>
            <div class="crm-section-body">
                @forelse($operations as $op)
                <div class="op-row">
                    <span class="op-type-badge op-type-{{ $op->type }}">{{ $op->type }}</span>
                    <div style="flex:1; min-width:0;">
                        <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <span style="font-size:0.85rem; font-weight:500;">
                                @if($op->client)
                                    <a href="{{ route('clients.show', $op->client) }}" style="color:var(--text); text-decoration:none;">{{ $op->client->name }}</a>
                                @endif
                            </span>
                            @if($op->secondaryClient)
                            <span style="font-size:0.72rem; color:var(--text-muted);">
                                + {{ $op->secondaryClient->name }}
                            </span>
                            @endif
                            <span class="badge" style="background:{{ \App\Models\Operation::STAGE_COLORS[$op->stage] ?? '#94a3b8' }}; color:#fff; font-size:0.65rem;">
                                {{ \App\Models\Operation::STAGES[$op->stage] ?? $op->stage }}
                            </span>
                        </div>
                        <div style="font-size:0.72rem; color:var(--text-muted); margin-top:0.2rem;">
                            {{ $op->created_at->format('d/m/Y') }}
                            @if($op->status === 'cancelled') &middot; <span style="color:var(--danger)">Cancelada</span> @endif
                            @if($op->status === 'completed') &middot; <span style="color:var(--success)">Completada</span> @endif
                            @if($op->amount > 0) &middot; ${{ number_format($op->amount, 0) }} @endif
                            @if($op->monthly_rent > 0) &middot; ${{ number_format($op->monthly_rent, 0) }}/mes @endif
                            @if($op->user) &middot; {{ $op->user->name }} @endif
                        </div>
                    </div>
                </div>
                @empty
                <div class="crm-empty">No hay operaciones asociadas</div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- CRM SECTION: Correos enviados                          --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <div class="crm-section">
            <div class="crm-section-header">
                <h4>&#9993; Correos Enviados</h4>
                @if($emails->count())
                <span class="side-card-count">{{ $emails->count() }}</span>
                @endif
            </div>
            <div class="crm-section-body">
                @forelse($emails as $email)
                <div class="email-row">
                    <span class="email-status email-status-{{ $email->status }}"></span>
                    <div class="email-info">
                        <div class="email-subject">{{ $email->subject }}</div>
                        <div class="email-to">
                            Para: {{ $email->client->name ?? '—' }} &lt;{{ $email->client->email ?? '' }}&gt;
                            &middot; Por: {{ $email->user->name ?? '—' }}
                        </div>
                    </div>
                    <div class="email-stats">
                        @if($email->open_count > 0)
                        <div class="email-opens" style="color:var(--success);">&#128065; {{ $email->open_count }}x abierto</div>
                        @else
                        <div class="email-opens">Sin abrir</div>
                        @endif
                        <div class="email-date">{{ $email->created_at->format('d/m/y H:i') }}</div>
                    </div>
                </div>
                @empty
                <div class="crm-empty">Esta propiedad no se ha enviado por correo</div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- CRM SECTION: Historial de Interacciones                --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <div class="crm-section">
            <div class="crm-section-header">
                <h4>&#128337; Historial de Actividad</h4>
                @if($interactions->count())
                <span class="side-card-count">{{ $interactions->count() }}</span>
                @endif
            </div>
            @if($interactions->count())
            <div class="crm-tabs">
                <button class="crm-tab active" onclick="filterTimeline('all', this)">Todos</button>
                <button class="crm-tab" onclick="filterTimeline('call', this)">Llamadas</button>
                <button class="crm-tab" onclick="filterTimeline('email', this)">Correos</button>
                <button class="crm-tab" onclick="filterTimeline('visit', this)">Visitas</button>
                <button class="crm-tab" onclick="filterTimeline('whatsapp', this)">WhatsApp</button>
                <button class="crm-tab" onclick="filterTimeline('note', this)">Notas</button>
            </div>
            @endif
            <div class="crm-section-body" id="timelineBody">
                @forelse($interactions as $int)
                @php $ic = $interactionIcons[$int->type] ?? ['&#128221;', 'timeline-icon-note']; @endphp
                <div class="timeline-item" data-type="{{ $int->type }}">
                    <div class="timeline-icon {{ $ic[1] }}">{!! $ic[0] !!}</div>
                    <div class="timeline-body">
                        <div class="timeline-text">{{ $int->description }}</div>
                        <div class="timeline-meta">
                            @if($int->client)
                                <a href="{{ route('clients.show', $int->client) }}" style="color:var(--primary); text-decoration:none;">{{ $int->client->name }}</a> &middot;
                            @endif
                            {{ $int->user->name ?? '' }} &middot;
                            {{ $int->completed_at ? $int->completed_at->format('d/m/y H:i') : $int->created_at->format('d/m/y H:i') }}
                        </div>
                    </div>
                </div>
                @empty
                <div class="crm-empty">No hay interacciones registradas para esta propiedad</div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- CRM SECTION: Opiniones de Valor                        --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <div class="crm-section">
            <div class="crm-section-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h4>&#128200; Opiniones de Valor</h4>
                <div style="display:flex;gap:.5rem;align-items:center;">
                    @if($valuations->count())
                    <span class="side-card-count">{{ $valuations->count() }}</span>
                    @endif
                    <a href="{{ route('admin.valuations.create', ['property' => $property->id]) }}"
                       class="btn btn-sm btn-primary" style="font-size:.75rem;padding:3px 10px;">+ Nueva</a>
                </div>
            </div>
            <div class="crm-section-body">
                @forelse($valuations as $val)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.6rem 0;border-bottom:1px solid var(--border);">
                    <div style="min-width:0;flex:1;">
                        <div style="font-size:.82rem;font-weight:600;color:var(--text);">
                            @if($val->suggested_list_price)
                                ${{ number_format($val->suggested_list_price) }}
                                <span style="font-weight:400;color:var(--text-muted);font-size:.75rem;">MXN</span>
                            @else
                                <span style="color:var(--text-muted);">Sin precio aún</span>
                            @endif
                        </div>
                        <div style="font-size:.75rem;color:var(--text-muted);margin-top:2px;">
                            {{ $val->created_at->format('d/m/Y') }}
                            &middot; {{ $val->creator->name ?? '—' }}
                            &middot;
                            <span style="color:{{ ['draft'=>'#92400e','final'=>'#1e3a8a','delivered'=>'#14532d'][$val->status] ?? '#374151' }};font-weight:600;">
                                {{ $val->status_label }}
                            </span>
                        </div>
                    </div>
                    <a href="{{ route('admin.valuations.show', $val) }}"
                       style="flex-shrink:0;font-size:.75rem;color:var(--primary);margin-left:.75rem;">Ver →</a>
                </div>
                @empty
                <div class="crm-empty">Sin opiniones de valor.
                    <a href="{{ route('admin.valuations.create', ['property' => $property->id]) }}">Crear una</a>
                </div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- RIGHT: Sidebar --}}
    <div>
        {{-- Analítica de Vistas (sitio público) --}}
        <div class="side-card">
            <div class="side-card-header">
                <span>&#128200; Analítica de Vistas</span>
                <a href="{{ route('properties.analytics', ['property' => $property->id]) }}" style="font-size:.72rem;font-weight:500;">Ver reporte completo →</a>
            </div>
            <div class="side-card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:.8rem;">
                    <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                        <div style="font-size:1.3rem;font-weight:700;color:var(--text);">{{ number_format($viewsTotal) }}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);">Vistas totales</div>
                    </div>
                    <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                        <div style="font-size:1.3rem;font-weight:700;color:var(--text);">{{ number_format($viewsUnique) }}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);">Visitantes únicos</div>
                    </div>
                    <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                        <div style="font-size:1.1rem;font-weight:700;color:var(--text);">{{ number_format($views7d) }}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);">Últimos 7 días</div>
                    </div>
                    <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                        <div style="font-size:1.1rem;font-weight:700;color:var(--text);">{{ number_format($views30d) }}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);">Últimos 30 días</div>
                    </div>
                </div>
                @if($viewsTotal > 0)
                <div style="position:relative;width:100%;height:90px;">
                    <canvas id="propertyViewsChart"></canvas>
                </div>
                @else
                <div style="font-size:.78rem;color:var(--text-muted);text-align:center;padding:.5rem 0;">Aún sin vistas registradas.</div>
                @endif
                {{-- Contactos desde la ficha del sitio, últimos 30 días (docs/funcionalidades/contacto-desde-ficha-inmueble.md) --}}
                @php
                    $ccR = rescue(fn () => \App\Models\ContactoClic::resumen($property->id), ['whatsapp' => 0, 'telefono' => 0], false);
                    $ccF = \App\Models\FormSubmission::where('form_type', 'interes_inmueble')->where('source_page', '/propiedades/' . $property->id)
                        ->where('created_at', '>=', now()->subDays(30))->count();
                @endphp
                <div style="margin-top:.7rem;border-top:1px solid var(--border);padding-top:.6rem;font-size:.78rem;">
                    <div style="font-weight:600;margin-bottom:.25rem;">Contactos desde el sitio (30 días)</div>
                    <span title="Clics en «Escríbenos por WhatsApp»">💬 {{ $ccR['whatsapp'] }} WhatsApp</span> ·
                    <span title="Clics en «Llamar»">📞 {{ $ccR['telefono'] }} llamadas</span> ·
                    <span title="Formularios «¿Te interesa esta propiedad?»">📝 {{ $ccF }} formularios</span>
                    @if($views30d > 0)<div style="color:var(--text-muted);margin-top:.15rem;">{{ round(($ccR['whatsapp'] + $ccR['telefono'] + $ccF) * 100 / $views30d, 1) }}% de las vistas terminan en contacto</div>@endif
                </div>
            </div>
        </div>

        {{-- Rendimiento en Portales Externos (Inmuebles24, sin API — carga manual) --}}
        <div class="side-card">
            <div class="side-card-header">
                <span>&#127760; Rendimiento en Portales Externos</span>
            </div>
            <div class="side-card-body">
                @foreach($portalReports as $portalKey => $reports)
                    @php
                        $latest = $reports->last();
                        $chartData = $reports->map(fn($r) => [
                            'label' => \Carbon\Carbon::parse($r->week_start)->format('d/m'),
                            'visualizaciones' => $r->visualizaciones,
                        ])->values();
                    @endphp
                    <div style="font-size:.78rem;font-weight:600;color:var(--text);margin-bottom:.5rem;">{{ \App\Models\PropertyPortalReport::PORTALS[$portalKey] ?? ucfirst($portalKey) }}</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.6rem;margin-bottom:.8rem;">
                        <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                            <div style="font-size:1.1rem;font-weight:700;color:var(--text);">{{ number_format($latest->exposicion) }}</div>
                            <div style="font-size:.68rem;color:var(--text-muted);">Exposición (última sem.)</div>
                        </div>
                        <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                            <div style="font-size:1.1rem;font-weight:700;color:var(--text);">{{ number_format($latest->visualizaciones) }}</div>
                            <div style="font-size:.68rem;color:var(--text-muted);">Visualizaciones</div>
                        </div>
                        <div style="background:var(--bg,#f8fafc);border-radius:8px;padding:.6rem .7rem;">
                            <div style="font-size:1.1rem;font-weight:700;color:var(--text);">{{ number_format($latest->consultas_recibidas) }}</div>
                            <div style="font-size:.68rem;color:var(--text-muted);">Consultas</div>
                        </div>
                    </div>
                    <div style="position:relative;width:100%;height:90px;margin-bottom:.8rem;">
                        <canvas id="portalReportChart-{{ $portalKey }}" data-chart="{{ json_encode($chartData) }}"></canvas>
                    </div>
                    <div style="overflow-x:auto;margin-bottom:.9rem;">
                        <table style="width:100%;font-size:.72rem;border-collapse:collapse;">
                            <thead>
                                <tr style="color:var(--text-muted);text-align:left;">
                                    <th style="padding:.25rem .4rem;">Semana</th>
                                    <th style="padding:.25rem .4rem;">Vis.</th>
                                    <th style="padding:.25rem .4rem;">Consultas</th>
                                    <th style="padding:.25rem .4rem;">WhatsApp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reports->reverse()->take(6) as $r)
                                <tr style="border-top:1px solid var(--border);">
                                    <td style="padding:.25rem .4rem;">{{ \Carbon\Carbon::parse($r->week_start)->format('d/m') }}-{{ \Carbon\Carbon::parse($r->week_end)->format('d/m') }}</td>
                                    <td style="padding:.25rem .4rem;">{{ $r->visualizaciones }}</td>
                                    <td style="padding:.25rem .4rem;">{{ $r->consultas_recibidas }}</td>
                                    <td style="padding:.25rem .4rem;">{{ $r->contactaron_whatsapp }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
                @if($portalReports->isEmpty())
                <div style="font-size:.78rem;color:var(--text-muted);text-align:center;padding:.5rem 0 .8rem;">Aún no hay reportes de portales externos cargados.</div>
                @endif
                <form method="POST" action="{{ route('properties.portal-reports.store', $property) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:.4rem;border-top:1px solid var(--border);padding-top:.7rem;">
                    @csrf
                    <label style="font-size:.72rem;color:var(--text-muted);">Cargar Excel de rendimiento (Inmuebles24)</label>
                    <select name="portal" class="form-select" style="font-size:.78rem;padding:.3rem .5rem;">
                        @foreach(\App\Models\PropertyPortalReport::PORTALS as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="file" name="file" accept=".xlsx" required style="font-size:.75rem;">
                    <button class="btn btn-sm btn-primary" style="align-self:flex-start;">Importar</button>
                </form>
            </div>
        </div>

        {{-- Expediente Legal del Vendedor — checklist real de la notaría
             (2026-07-07). Solo lectura: la carga real pasa por Captación,
             la Operación de venta, o el Portal del cliente. --}}
        @if($property->owner)
        <div class="side-card" id="expediente">
            <div class="side-card-header">
                <span>&#128193; Expediente legal del vendedor</span>
                @if($sellerCaptacion)
                <a href="{{ route('admin.captaciones.show', $sellerCaptacion) }}" style="font-size:.72rem;font-weight:500;">Ver Captación →</a>
                @endif
            </div>
            <div class="side-card-body">
                @php
                    $sellerGroups = [
                        'Personal' => \App\Support\SellerDocumentChecklist::PERSONAL + \App\Support\SellerDocumentChecklist::estadoCivilDocs($property->owner->marital_status),
                        'Inmueble' => \App\Support\SellerDocumentChecklist::INMUEBLE,
                        'Notarial (la tramita la notaría)' => \App\Support\SellerDocumentChecklist::NOTARIAL,
                    ];
                    $sellerTotal = count($sellerChecklist);
                    $sellerFilled = collect(array_keys($sellerChecklist))->filter(fn($k) => $sellerDocuments->has($k))->count();
                @endphp
                <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.6rem;">{{ $sellerFilled }}/{{ $sellerTotal }} documentos recibidos</div>
                @foreach($sellerGroups as $groupLabel => $groupDocs)
                <div style="font-size:.7rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin:.7rem 0 .3rem;">{{ $groupLabel }}</div>
                @foreach($groupDocs as $cat => $label)
                <div style="display:flex;align-items:center;gap:.4rem;padding:.25rem 0;font-size:.8rem;">
                    @if($sellerDocuments->has($cat))
                    <span style="color:#166534;">✅</span>
                    @else
                    <span style="color:var(--text-muted);">○</span>
                    @endif
                    {{ $label }}
                </div>
                @endforeach
                @endforeach
            </div>
        </div>
        @endif

        {{-- Owner (Propietario) --}}
        <div class="side-card">
            <div class="side-card-header">Propietario</div>
            <div class="side-card-body">
                @if($property->owner)
                <div style="display:flex; align-items:center; gap:0.75rem;">
                    <div class="client-avatar">{{ strtoupper(substr($property->owner->name, 0, 1)) }}{{ strtoupper(substr($property->owner->last_name ?? '', 0, 1)) }}</div>
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:500; font-size:0.88rem;">
                            <a href="{{ route('clients.show', $property->owner) }}" style="color:var(--text); text-decoration:none;">{{ $property->owner->name }}</a>
                        </div>
                        @if($property->owner->email)<div style="font-size:0.78rem; color:var(--text-muted);">{{ $property->owner->email }}</div>@endif
                        @if($property->owner->phone)<div style="font-size:0.78rem; color:var(--text-muted);">{{ $property->owner->phone }}</div>@endif
                    </div>
                </div>
                @if($property->owner->phone)
                <div style="display:flex; gap:0.4rem; margin-top:0.75rem;">
                    <a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($property->owner->phone) }}" target="_blank" class="btn btn-sm btn-outline" style="flex:1; justify-content:center; color:#25d366; border-color:#25d366;">WhatsApp</a>
                    <a href="tel:{{ $property->owner->phone }}" class="btn btn-sm btn-outline" style="flex:1; justify-content:center;">Llamar</a>
                </div>
                @endif
                @else
                <div class="crm-empty" style="padding:0.5rem 0;">Sin propietario asignado</div>
                @endif
            </div>
        </div>

        {{-- Interested Clients --}}
        <div class="side-card">
            <div class="side-card-header">
                <span>Clientes Vinculados</span>
                @if($interestedClients->count())
                <span class="side-card-count">{{ $interestedClients->count() }}</span>
                @endif
            </div>
            <div class="side-card-body">
                @forelse($interestedClients as $client)
                <div class="client-row">
                    <div class="client-avatar">{{ strtoupper(substr($client->name, 0, 1)) }}{{ strtoupper(substr($client->last_name ?? '', 0, 1)) }}</div>
                    <div class="client-info">
                        <div class="client-name">
                            <a href="{{ route('clients.show', $client) }}" style="color:var(--text); text-decoration:none;">{{ $client->name }}</a>
                        </div>
                        <div class="client-meta">
                            {{ $client->email ?? '' }}
                            @if($client->phone) &middot; {{ $client->phone }} @endif
                        </div>
                    </div>
                    <div class="client-tags">
                        @php
                            $clientDeals = $deals->where('client_id', $client->id);
                            $clientOps = $operations->where('client_id', $client->id);
                            $clientEmails = $emails->where('client_id', $client->id);
                        @endphp
                        @if($clientDeals->count())
                            <span class="badge badge-blue" style="font-size:0.6rem;">Deal</span>
                        @endif
                        @if($clientOps->count())
                            <span class="badge badge-purple" style="font-size:0.6rem;">Op</span>
                        @endif
                        @if($clientEmails->count())
                            <span class="badge" style="background:#fce7f3; color:#db2777; font-size:0.6rem;">Email</span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="crm-empty" style="padding:1rem 0;">Sin clientes vinculados</div>
                @endforelse
            </div>
        </div>

        {{-- Responsable del equipo (2026-12-03: antes "Broker asignado" de la tabla vieja brokers) --}}
        <div class="side-card">
            <div class="side-card-header">Responsable</div>
            <div class="side-card-body">
                @if($property->assignedUser)
                    <div style="display:flex; align-items:center; gap:0.75rem;">
                        <div style="width:36px; height:36px; border-radius:50%; background:var(--primary); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:600;">{{ mb_strtoupper(mb_substr($property->assignedUser->name, 0, 1)) }}</div>
                        <div>
                            <div style="font-weight:500; font-size:0.88rem;">{{ $property->assignedUser->name }}</div>
                            @if($property->assignedUser->phone)<div style="font-size:0.78rem; color:var(--text-muted);">{{ $property->assignedUser->phone }}</div>@endif
                        </div>
                    </div>
                @else
                    <div style="font-size:.85rem; color:var(--text-muted);">Sin responsable. <a href="{{ route('properties.edit', $property) }}">Asignar →</a></div>
                @endif
            </div>
        </div>

        {{-- Dueños del inmueble (2026-12-14, PartesOperacion): copropietarios y su apoderado(a) --}}
        <div class="side-card" id="duenos" style="margin-bottom:1rem;">
            <div class="side-card-header">👥 Dueños del inmueble</div>
            <div style="padding:.6rem .9rem;">@include('partials._partes-operacion', ['modo' => 'duenos', 'property' => $property])</div>
        </div>

        {{-- Compradores que acepta (2026-12-11, docs/funcionalidades/compradores-que-acepta.md) --}}
        @if($property->operation_type === 'sale')
        @php
            $rcAcepta = \App\Support\RequisitosCompradores::aceptadas($property);
            $rcChk = \App\Support\RequisitosCompradores::checklist($property);
        @endphp
        <div class="side-card" id="compradores">
            <div class="side-card-header">Compradores que acepta</div>
            <div class="side-card-body" style="font-size:.82rem;">
                @if($rcAcepta === null)
                    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.5rem .6rem;margin-bottom:.5rem;color:#92400e;">Aún no se le ha preguntado al dueño. Pregúntaselo en la presentación: si llega un comprador con crédito y no tiene los papeles, se cae la venta.</div>
                @endif
                @if($rcChk['faltan_cuenta_mx'])
                    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .6rem;margin-bottom:.5rem;color:#b91c1c;">⚠ Acepta Infonavit/Fovissste y {{ $property->vendedor_extranjero ? 'vive fuera de México' : 'no tenemos su carátula bancaria' }}: necesita una <strong>cuenta bancaria mexicana a su nombre</strong> o no se puede vender así.</div>
                @endif
                <form method="POST" action="{{ route('properties.compradores.guardar', $property) }}">
                    @csrf
                    @foreach(\App\Support\RequisitosCompradores::FORMAS as $k => $f)
                        <label style="display:flex;gap:.4rem;align-items:center;margin:.15rem 0;"><input type="checkbox" name="formas[]" value="{{ $k }}" @checked($rcAcepta !== null && in_array($k, $rcAcepta, true))> {{ $f['nombre'] }}</label>
                    @endforeach
                    <label style="display:flex;gap:.4rem;align-items:center;margin:.4rem 0 .2rem;">Dueño vive fuera de México:
                        <select name="extranjero" style="font-size:.8rem;padding:.1rem .3rem;"><option value="" @selected($property->vendedor_extranjero === null)>No sé</option><option value="0" @selected($property->vendedor_extranjero === false)>No</option><option value="1" @selected($property->vendedor_extranjero === true)>Sí</option></select></label>
                    <button class="btn btn-outline btn-sm" style="margin-top:.3rem;">Guardar</button>
                    @if($property->formas_pago_at)<span style="color:var(--text-muted);font-size:.72rem;"> · {{ $property->formas_pago_por === 'portal' ? 'lo eligió el dueño en su Portal' : 'capturado' }} {{ $property->formas_pago_at->locale('es')->diffForHumans() }}</span>@endif
                </form>
                <div style="margin-top:.6rem;border-top:1px solid var(--border);padding-top:.5rem;">
                    <div style="font-weight:600;margin-bottom:.2rem;">Lo que necesita tener listo</div>
                    @foreach(collect($rcChk['comunes'])->merge(collect($rcChk['formas'])->flatMap(fn ($f) => $f['items']))->unique('texto') as $it)
                        <div style="display:flex;gap:.35rem;"><span>{!! $it['ok'] === null ? '•' : ($it['ok'] ? '<span style="color:#15803d">✓</span>' : '<span style="color:#b45309">○</span>') !!}</span><span>{{ $it['texto'] }}</span></div>
                    @endforeach
                </div>
                <a href="{{ route('properties.compradores.pdf', $property) }}" target="_blank" class="btn btn-outline btn-sm" style="margin-top:.6rem;">&#128209; Hoja para el dueño (PDF)</a>
            </div>
        </div>
        @endif

        {{-- SEDUVI y catastro (2026-11-27) — base para valuar y proponer precio. Ver docs/funcionalidades/seduvi-en-propiedad.md --}}
        @php
            $pfS = $property->developmentProfile;
            $sdS = ($pfS?->seduvi_data['encontrado'] ?? false) ? $pfS->seduvi_data : null;
            $fS = $sdS['ficha'] ?? null;
            $uS = $sdS['unidad'] ?? null;
            $docS = $pfS?->seduviDocument ?? \App\Models\Document::where('property_id', $property->id)->where('category', 'ficha_seduvi')->latest()->first();
            $dirS = \App\Services\PredioLookupService::parsearDireccion($property->address);
        @endphp
        <div class="side-card" id="seduvi">
            <div class="side-card-header">SEDUVI y catastro</div>
            <div class="side-card-body" style="font-size:.82rem;">
                @if($fS)
                    <div style="font-weight:600;">{{ $fS['direccion'] }} · {{ $fS['colonia'] }}</div>
                    <div class="detail-grid" style="margin-top:.5rem;">
                        <div class="detail-item"><div class="detail-label">Uso de suelo</div><div class="detail-value">{{ $fS['uso'] ?? '—' }} {{ $fS['niveles'] !== null ? $fS['niveles'].' niv / '.$fS['area_libre'].'% libre' : '' }}</div></div>
                        <div class="detail-item"><div class="detail-label">Terreno</div><div class="detail-value">{{ $fS['terreno'] ? number_format((float) $fS['terreno'], 2).' m²' : '—' }}</div></div>
                        @if($uS && ($fS['es_condominio'] ?? false))
                        <div class="detail-item"><div class="detail-label">Construcción (su cuenta)</div><div class="detail-value">{{ $uS['construccion'] ? number_format((float) $uS['construccion'], 0).' m²' : '—' }}</div></div>
                        <div class="detail-item"><div class="detail-label">Indiviso terreno</div><div class="detail-value">{{ $uS['terreno'] ? number_format((float) $uS['terreno'], 0).' m²' : '—' }}</div></div>
                        @elseif($fS['construccion_total'] ?? null)
                        <div class="detail-item"><div class="detail-label">Construcción (catastro)</div><div class="detail-value">{{ number_format((float) $fS['construccion_total'], 0) }} m²</div></div>
                        @endif
                        @if($fS['anio'] ?? null)<div class="detail-item"><div class="detail-label">Año (catastro)</div><div class="detail-value">{{ $uS['anio'] ?? $fS['anio'] }}</div></div>@endif
                        <div class="detail-item"><div class="detail-label">Construcción máx.</div><div class="detail-value">{{ $fS['construible'] ? number_format((float) $fS['construible'], 0).' m²' : '—' }}</div></div>
                        <div class="detail-item"><div class="detail-label">Viviendas permitidas</div><div class="detail-value">{{ $fS['viviendas'] ?? '—' }}</div></div>
                        @if($fS['valor_unitario_suelo'] ?? null)<div class="detail-item"><div class="detail-label">Valor catastral suelo</div><div class="detail-value">${{ number_format((float) $fS['valor_unitario_suelo'], 0) }}/m²</div></div>@endif
                        @if($fS['cuentas'] > 1)<div class="detail-item"><div class="detail-label">Cuentas en el predio</div><div class="detail-value">{{ $fS['cuentas'] }} (condominio)</div></div>@endif
                    </div>
                    @if(($fS['es_condominio'] ?? false) && !empty($sdS['unidades']))
                    @php $unidadesS = $sdS['unidades']; @endphp
                    <details style="margin-top:.6rem; {{ $uS ? '' : 'border:1px solid #fcd34d; background:#fffbeb; border-radius:8px; padding:.5rem .6rem;' }}" {{ $uS ? '' : 'open' }}>
                        <summary style="cursor:pointer; font-weight:600; font-size:.78rem;">
                            @if($uS) Unidad: {{ $uS['interior'] }} · cambiar @else ⚠ Es un condominio: ¿cuál es este inmueble? @endif
                        </summary>
                        @unless($uS)<div style="font-size:.72rem; color:#92400e; margin:.3rem 0;">Mientras no elijas, los m² son de todo el predio, no de esta unidad.</div>@endunless
                        <div style="max-height:260px; overflow-y:auto; margin-top:.3rem;">
                        @foreach($unidadesS as $un)
                            <form method="POST" action="{{ route('properties.seduvi', $property) }}" style="display:flex; align-items:center; gap:.4rem; padding:.25rem 0; border-top:1px solid var(--border);">
                                @csrf
                                <input type="hidden" name="modo" value="unidad">
                                <input type="hidden" name="seduvi_interior" value="{{ $un['interior'] }}">
                                <div style="flex:1; font-size:.75rem;"><strong>{{ $un['interior'] }}</strong> · {{ number_format((float) $un['construccion'], 0) }} m² constr. · {{ number_format((float) $un['terreno'], 0) }} m² indiviso</div>
                                @if(($uS['interior'] ?? null) === $un['interior'])
                                    <span style="font-size:.7rem; color:#065f46; font-weight:600;">✓ Esta</span>
                                @else
                                    <button type="submit" class="btn btn-outline" style="font-size:.7rem; padding:.15rem .5rem;">Es esta</button>
                                @endif
                            </form>
                        @endforeach
                        </div>
                    </details>
                    @elseif(($fS['es_condominio'] ?? false) && !$uS)
                    <div style="margin-top:.5rem; font-size:.75rem; color:#92400e;">⚠ Es un condominio: vuelve a consultar escribiendo el interior (ej. Depto 1) para usar los m² de esta unidad y no los de todo el predio.</div>
                    @endif
                    <div style="color:var(--text-muted); font-size:.72rem; margin-top:.4rem;">
                        Consultado {{ \Carbon\Carbon::parse($sdS['consultado_at'])->format('d/m/Y') }}{{ !empty($sdS['consulta']['cuenta']) ? ' · cuenta '.$sdS['consulta']['cuenta'] : '' }}{{ ($sdS['fuente'] ?? null) === 'seduvi_en_linea' ? ' · ficha en línea (sin datos de catastro)' : '' }}
                    </div>
                @else
                    <p style="color:var(--text-muted); margin:0 0 .5rem;">Sin datos oficiales todavía. Tráelos para tener terreno, construcción y uso de suelo reales antes de valuar.</p>
                @endif

                <div style="display:flex; gap:.4rem; flex-wrap:wrap; margin-top:.6rem;">
                    @if($docS)
                        <a href="{{ route('documents.download', $docS->id) }}" target="_blank" class="btn btn-outline" style="font-size:.75rem; padding:.3rem .6rem;">📄 Ficha SEDUVI (PDF)</a>
                    @endif
                    <a href="{{ route('admin.valuations.create', ['property' => $property->id]) }}" class="btn btn-primary" style="font-size:.75rem; padding:.3rem .6rem;">Hacer Opinión de Valor</a>
                </div>

                @if(session('seduvi_cercanos'))
                <div style="margin-top:.6rem; border:1px solid #bfdbfe; background:#eff6ff; border-radius:8px; padding:.5rem .6rem;">
                    <div style="font-weight:600; font-size:.78rem; margin-bottom:.3rem;">Predios de SEDUVI más cercanos — elige el que corresponde:</div>
                    @foreach(session('seduvi_cercanos') as $c)
                    <form method="POST" action="{{ route('properties.seduvi', $property) }}" style="display:flex; align-items:center; gap:.4rem; padding:.3rem 0; border-top:1px solid #dbeafe;" onsubmit="this.querySelector('button').textContent='Consultando…'; this.querySelector('button').disabled=true;">
                        @csrf
                        <input type="hidden" name="seduvi_cuenta" value="{{ $c['cuenta'] }}">
                        <div style="flex:1; font-size:.75rem; line-height:1.35;">
                            <strong>{{ $c['direccion'] }}</strong> · a {{ $c['distancia'] }} m<br>
                            <span style="color:var(--text-muted);">{{ $c['terreno'] ? number_format($c['terreno'], 0).' m²' : '—' }} · {{ $c['uso'] }} · cuenta {{ $c['cuenta'] }}</span>
                        </div>
                        <button type="submit" class="btn btn-outline" style="font-size:.7rem; padding:.2rem .5rem;">Usar este</button>
                    </form>
                    @endforeach
                    <div style="font-size:.7rem; color:var(--text-muted); margin-top:.3rem;">La distancia es al centro de cada lote. Confírmalo con el dueño (boleta predial o escritura).</div>
                </div>
                @endif

                <details style="margin-top:.6rem;" {{ $fS ? '' : 'open' }}>
                    <summary style="cursor:pointer; font-weight:600; font-size:.78rem;">{{ $fS ? 'Volver a consultar' : 'Traer ficha de SEDUVI' }}</summary>
                    <form method="POST" action="{{ route('properties.seduvi', $property) }}" style="margin-top:.5rem;" onsubmit="this.querySelector('button').textContent='Consultando SEDUVI… (~20 s)'; this.querySelector('button').disabled=true;">
                        @csrf
                        <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:.4rem;">
                            <input type="text" name="seduvi_calle" class="form-input" placeholder="Calle" value="{{ $pfS->seduvi_calle ?? ($dirS[0] ?? '') }}">
                            <input type="text" name="seduvi_numero" class="form-input" placeholder="Núm." value="{{ $pfS->seduvi_numero ?? ($dirS[1] ?? '') }}">
                            <input type="text" name="seduvi_interior" class="form-input" placeholder="Int." title="Interior: Casa uno, Depto 2… (si es condominio)" value="{{ $sdS['consulta']['interior'] ?? ($dirS[2] ?? '') }}">
                        </div>
                        <input type="text" name="seduvi_cuenta" class="form-input" style="margin-top:.4rem;" placeholder="o cuenta catastral (boleta predial), ej. 040-272-25" value="{{ $sdS['consulta']['cuenta'] ?? '' }}">
                        <p class="form-hint" style="margin:.3rem 0;">Si el número lleva letra (ej. 1450 A) o no aparece, usa la <strong>cuenta catastral</strong> de la boleta predial: es la clave exacta del predio.</p>
                        <button type="submit" class="btn btn-outline" style="font-size:.75rem; width:100%;">Traer datos y guardar la ficha en PDF</button>
                    </form>
                    <form method="POST" action="{{ route('properties.seduvi', $property) }}" style="margin-top:.6rem; border-top:1px dashed var(--border); padding-top:.5rem;">
                        @csrf
                        <input type="hidden" name="modo" value="ubicacion">
                        <label class="form-label" style="font-size:.75rem;">¿No aparece y no tienes la boleta? Búscalo por ubicación</label>
                        <input type="url" name="maps_url" class="form-input" style="font-size:.75rem;" placeholder="{{ $property->latitude ? 'Se usa la ubicación guardada (o pega otra liga)' : 'Liga de Google Maps del inmueble' }}">
                        <button type="submit" class="btn btn-outline" style="font-size:.75rem; width:100%; margin-top:.3rem;">Ver predios de SEDUVI en ese punto</button>
                    </form>
                    <form method="POST" action="{{ route('properties.seduvi.upload', $property) }}" enctype="multipart/form-data" style="margin-top:.6rem; border-top:1px dashed var(--border); padding-top:.5rem;">
                        @csrf
                        <label class="form-label" style="font-size:.75rem;">¿Ya tienes la ficha o el certificado en PDF?</label>
                        <input type="file" name="ficha_pdf" accept="application/pdf" class="form-input" style="font-size:.75rem;" required>
                        <button type="submit" class="btn btn-outline" style="font-size:.75rem; width:100%; margin-top:.3rem;">Subir PDF</button>
                    </form>
                </details>
            </div>
        </div>

        {{-- Ubicacion --}}
        <div class="side-card">
            <div class="side-card-header">Ubicación</div>
            <div class="side-card-body">
                <div class="detail-grid">
                    @if($property->address)<div class="detail-item"><div class="detail-label">Direccion</div><div class="detail-value">{{ $property->address }}</div></div>@endif
                    @if($property->colony)<div class="detail-item"><div class="detail-label">Colonia</div><div class="detail-value">{{ $property->colony }}</div></div>@endif
                    @if($property->city)<div class="detail-item"><div class="detail-label">Ciudad</div><div class="detail-value">{{ $property->city }}</div></div>@endif
                    @if($property->zipcode)<div class="detail-item"><div class="detail-label">C.P.</div><div class="detail-value">{{ $property->zipcode }}</div></div>@endif
                </div>
                @if($property->latitude && $property->longitude)
                <div style="margin-top:.75rem; border:1px solid var(--border); border-radius:var(--radius); overflow:hidden;">
                    <iframe src="{{ \App\Services\GoogleMapsLinkService::embed((float) $property->latitude, (float) $property->longitude) }}" style="width:100%; height:220px; border:0; display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
                @endif
                @if($property->google_maps_url)
                <a href="{{ $property->google_maps_url }}" target="_blank" rel="noopener" style="display:inline-block; margin-top:.5rem; font-size:.8rem;">Abrir en Google Maps ↗</a>
                @endif
            </div>
        </div>

        {{-- Resumen rapido --}}
        <div class="side-card">
            <div class="side-card-header">Resumen</div>
            <div class="side-card-body">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                    <div style="text-align:center; padding:0.5rem; background:var(--bg); border-radius:var(--radius);">
                        <div style="font-size:1.1rem; font-weight:700; color:var(--primary);">{{ $deals->count() }}</div>
                        <div style="font-size:0.68rem; color:var(--text-muted);">Deals</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem; background:var(--bg); border-radius:var(--radius);">
                        <div style="font-size:1.1rem; font-weight:700; color:var(--primary);">{{ $operations->count() }}</div>
                        <div style="font-size:0.68rem; color:var(--text-muted);">Operaciones</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem; background:var(--bg); border-radius:var(--radius);">
                        <div style="font-size:1.1rem; font-weight:700; color:var(--primary);">{{ $emails->count() }}</div>
                        <div style="font-size:0.68rem; color:var(--text-muted);">Correos</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem; background:var(--bg); border-radius:var(--radius);">
                        <div style="font-size:1.1rem; font-weight:700; color:var(--primary);">{{ $interactions->count() }}</div>
                        <div style="font-size:0.68rem; color:var(--text-muted);">Actividades</div>
                    </div>
                    <div style="text-align:center; padding:0.5rem; background:var(--bg); border-radius:var(--radius);">
                        <div style="font-size:1.1rem; font-weight:700; color:#f59e0b;">{{ $interactions->where('type', 'visit')->count() }}</div>
                        <div style="font-size:0.68rem; color:var(--text-muted);">Visitas</div>
                    </div>
                </div>
                @php
                    $activeDeals = $deals->whereNotIn('stage', ['won', 'lost'])->count();
                    $wonDeals = $deals->where('stage', 'won')->count();
                @endphp
                @if($activeDeals > 0 || $wonDeals > 0)
                <div style="margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border); font-size:0.78rem;">
                    @if($activeDeals > 0)<div style="margin-bottom:0.25rem;">&#9989; {{ $activeDeals }} deal{{ $activeDeals > 1 ? 's' : '' }} activo{{ $activeDeals > 1 ? 's' : '' }}</div>@endif
                    @if($wonDeals > 0)<div style="color:var(--success);">&#127942; {{ $wonDeals }} deal{{ $wonDeals > 1 ? 's' : '' }} ganado{{ $wonDeals > 1 ? 's' : '' }}</div>@endif
                </div>
                @endif
            </div>
        </div>

        {{-- EasyBroker toggle --}}
        <div class="side-card" id="eb-card">
            <div class="side-card-body">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem;">
                    <span style="font-size:0.85rem; font-weight:600;">EasyBroker</span>
                    <span id="eb-badge" style="font-size:0.75rem; padding:2px 8px; border-radius:20px; font-weight:500;
                        {{ $property->isPublishedToEasyBroker() ? 'background:#dcfce7; color:#166534;' : 'background:#f3f4f6; color:#6b7280;' }}">
                        {{ $property->isPublishedToEasyBroker() ? 'Publicada' : 'No publicada' }}
                    </span>
                </div>

                <div id="eb-url-wrap" style="{{ $property->easybroker_public_url ? '' : 'display:none;' }} margin-bottom:0.5rem;">
                    <a id="eb-url" href="{{ $property->easybroker_public_url }}" target="_blank"
                       style="font-size:0.8rem; color:var(--primary);">Ver en EasyBroker &rarr;</a>
                </div>

                @if($property->isPublishedToEasyBroker())
                <button id="eb-btn" class="btn btn-sm btn-outline" style="width:100%; color:#dc2626; border-color:#dc2626;"
                    onclick="ebAction('unpublish')">
                    &#9744; Despublicar
                </button>
                @else
                <button id="eb-btn" class="btn btn-sm btn-primary" style="width:100%;"
                    onclick="ebAction('publish')">
                    &#9745; Publicar en EasyBroker
                </button>
                @endif
            </div>
        </div>

        {{-- QR Code --}}
        @include('admin.properties.partials.qr-card', ['property' => $property])

        {{-- Danger zone --}}
        <div class="side-card" style="border-color: rgba(239,68,68,0.2);">
            <div class="side-card-body" style="text-align:center;">
                <form method="POST" action="{{ route('properties.destroy', $property) }}" onsubmit="return confirm('Eliminar esta propiedad permanentemente?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" style="width:100%;">Eliminar propiedad</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Send Ficha Modal --}}
<div id="fichaModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:24px; width:400px; max-width:90vw; box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0; font-size:1rem;">Enviar ficha por email</h3>
            <button type="button" onclick="document.getElementById('fichaModal').style.display='none'" style="background:none; border:none; font-size:1.2rem; cursor:pointer; color:#9ca3af;">&times;</button>
        </div>
        <form id="fichaForm" onsubmit="sendFicha(event)">
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Nombre (opcional)</label>
                <input type="text" name="name" class="form-input" placeholder="Nombre del destinatario">
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Email *</label>
                <input type="email" name="email" class="form-input" placeholder="correo@ejemplo.com" required>
            </div>
            <div style="display:flex; gap:8px; justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('fichaModal').style.display='none'" class="btn btn-outline btn-sm">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" id="fichaSubmitBtn">Enviar</button>
            </div>
        </form>
        <p id="fichaMsg" style="margin:12px 0 0; font-size:0.82rem; display:none;"></p>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Gallery photos data
@php
    $lbPhotosData = $photos->map(function($p) { return ['src' => asset('storage/' . $p->path), 'desc' => $p->description ?? '']; })->values();
@endphp
var lbPhotos = @json($lbPhotosData);
var lbIndex = 0;

function openLightbox(i) {
    lbIndex = i;
    updateLightbox();
    document.getElementById('lightbox').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('show');
    document.body.style.overflow = '';
}

function lbNav(dir) {
    lbIndex = (lbIndex + dir + lbPhotos.length) % lbPhotos.length;
    updateLightbox();
}

function updateLightbox() {
    if (!lbPhotos.length) return;
    document.getElementById('lbImg').src = lbPhotos[lbIndex].src;
    document.getElementById('lbCounter').textContent = (lbIndex + 1) + ' / ' + lbPhotos.length;
    document.getElementById('lbDesc').textContent = lbPhotos[lbIndex].desc || '';
}

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    if (!document.getElementById('lightbox').classList.contains('show')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') lbNav(-1);
    if (e.key === 'ArrowRight') lbNav(1);
});

// Share functions
var propUrl = '{{ route("propiedades.show", [$property->id, $property->slug]) }}';
var propTitle = @json($property->title);
var propPrice = '${{ number_format($property->price, 0) }} {{ $property->currency ?? "MXN" }}';

function shareWhatsApp() {
    var msg = propTitle + '\n' + propPrice + '\n' + propUrl;
    window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
}

function shareEmail() {
    var subject = encodeURIComponent(propTitle + ' - ' + propPrice);
    var body = encodeURIComponent(propTitle + '\nPrecio: ' + propPrice + '\n\nVer propiedad: ' + propUrl);
    window.location.href = 'mailto:?subject=' + subject + '&body=' + body;
}

function copyPropertyLink(btn) {
    navigator.clipboard.writeText(propUrl).then(function() {
        var orig = btn.innerHTML;
        btn.innerHTML = '&#10003;';
        setTimeout(function() { btn.innerHTML = orig; }, 2000);
    });
}

function filterTimeline(type, btn) {
    document.querySelectorAll('.crm-tab').forEach(function(t) { t.classList.remove('active'); });
    btn.classList.add('active');
    document.querySelectorAll('#timelineBody .timeline-item').forEach(function(item) {
        item.style.display = (type === 'all' || item.dataset.type === type) ? '' : 'none';
    });
}

function sendFicha(e) {
    e.preventDefault();
    var form = document.getElementById('fichaForm');
    var btn = document.getElementById('fichaSubmitBtn');
    var msg = document.getElementById('fichaMsg');
    btn.disabled = true;
    btn.textContent = 'Enviando...';
    msg.style.display = 'none';

    fetch('{{ route("properties.send-ficha", $property) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            email: form.email.value,
            name: form.name.value
        })
    }).then(function(r) { return r.json(); })
      .then(function(data) {
          msg.style.display = 'block';
          msg.style.color = data.success ? '#16a34a' : '#dc2626';
          msg.textContent = data.message;
          if (data.success) {
              setTimeout(function() { document.getElementById('fichaModal').style.display = 'none'; msg.style.display = 'none'; form.reset(); }, 2000);
          }
      }).catch(function() {
          msg.style.display = 'block';
          msg.style.color = '#dc2626';
          msg.textContent = 'Error de conexion.';
      }).finally(function() {
          btn.disabled = false;
          btn.textContent = 'Enviar';
      });
}

// ─── EasyBroker AJAX ───────────────────────────────────────────────
function ebAction(action) {
    var btn   = document.getElementById('eb-btn');
    var badge = document.getElementById('eb-badge');
    var urlWrap = document.getElementById('eb-url-wrap');
    var urlLink = document.getElementById('eb-url');
    var isPublish = action === 'publish';

    if (!isPublish && !confirm('¿Despublicar esta propiedad de EasyBroker?')) return;

    var originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span style="display:inline-flex;align-items:center;gap:.4rem;">'
        + '<svg style="animation:spin 1s linear infinite;width:14px;height:14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>'
        + (isPublish ? ' Publicando...' : ' Despublicando...')
        + '</span>';

    var url = isPublish
        ? '{{ route('properties.publish-easybroker', $property) }}'
        : '{{ route('properties.unpublish-easybroker', $property) }}';

    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        window.toast(data.message, data.success ? 'success' : 'error');

        if (data.success) {
            if (isPublish) {
                badge.textContent = 'Publicada';
                badge.style.background = '#dcfce7';
                badge.style.color = '#166534';
                btn.innerHTML = '&#9744; Despublicar';
                btn.style.color = '#dc2626';
                btn.style.borderColor = '#dc2626';
                btn.className = 'btn btn-sm btn-outline';
                btn.onclick = function() { ebAction('unpublish'); };
                if (data.public_url) {
                    urlLink.href = data.public_url;
                    urlWrap.style.display = '';
                }
            } else {
                badge.textContent = 'No publicada';
                badge.style.background = '#f3f4f6';
                badge.style.color = '#6b7280';
                btn.innerHTML = '&#9745; Publicar en EasyBroker';
                btn.style.color = '';
                btn.style.borderColor = '';
                btn.className = 'btn btn-sm btn-primary';
                btn.onclick = function() { ebAction('publish'); };
                urlWrap.style.display = 'none';
            }
        } else {
            btn.innerHTML = originalText;
        }
    })
    .catch(function() {
        window.toast('Error de conexión con el servidor.', 'error');
        btn.innerHTML = originalText;
    })
    .finally(function() {
        btn.disabled = false;
    });
}
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }

/* Visit Modal */
#visitModal { display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:2000; align-items:center; justify-content:center; }
.visit-modal-box { background:#fff; border-radius:14px; padding:2rem; width:100%; max-width:480px; box-shadow:0 20px 60px rgba(0,0,0,.2); position:relative; }
.visit-modal-box h3 { margin:0 0 1.25rem; font-size:1.1rem; }
.vm-field { margin-bottom:.85rem; }
.vm-field label { display:block; font-size:.8rem; font-weight:700; color:#6b7280; margin-bottom:.3rem; text-transform:uppercase; letter-spacing:.04em; }
.vm-field input, .vm-field select, .vm-field textarea { width:100%; padding:.6rem .75rem; border:1px solid #e5e7eb; border-radius:8px; font-size:.9rem; box-sizing:border-box; }
.vm-grid { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; }
.vm-close { position:absolute; top:1rem; right:1rem; background:none; border:none; font-size:1.4rem; cursor:pointer; color:#9ca3af; line-height:1; }
.vm-close:hover { color:#374151; }
</style>

{{-- Agendar Visita Modal --}}
<div id="visitModal">
    <div class="visit-modal-box">
        <button class="vm-close" onclick="document.getElementById('visitModal').style.display='none'">&times;</button>
        <h3>&#128197; Agendar Visita — {{ $property->address }}</h3>

        <form method="POST" action="{{ route('properties.schedule-visit', $property) }}">
            @csrf

            <div class="vm-field">
                <label>Cliente</label>
                <select name="client_id" required>
                    <option value="">— Selecciona un cliente —</option>
                    @foreach($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}{{ $c->email ? ' · ' . $c->email : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="vm-grid">
                <div class="vm-field">
                    <label>Fecha</label>
                    <input type="date" name="scheduled_at_date" required min="{{ date('Y-m-d') }}">
                </div>
                <div class="vm-field">
                    <label>Hora</label>
                    <input type="time" name="scheduled_at_time" value="10:00" required>
                </div>
                <div class="vm-field">
                    <label>Duración</label>
                    <select name="duracion">
                        <option value="30">30 min</option>
                        <option value="60">1 hora</option>
                        <option value="90">1:30 h</option>
                        <option value="120">2 horas</option>
                    </select>
                </div>
                <div class="vm-field">
                    <label>Asesor que acompaña</label>
                    <select name="asesor_id">
                        <option value="">— Sin asesor —</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $u->id === auth()->id() ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="vm-field">
                <label>Notas de la visita (opcional)</label>
                <textarea name="description" rows="2" placeholder="Interés del cliente, preferencias..."></textarea>
            </div>

            <div style="display:flex;align-items:center;gap:.75rem;padding:.6rem .75rem;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;margin-bottom:1.25rem;">
                <input type="checkbox" name="send_confirmation_email" id="vm_send_email" value="1" checked style="width:auto;accent-color:#667eea;">
                <label for="vm_send_email" style="font-size:.85rem;color:#374151;font-weight:500;cursor:pointer;margin:0;text-transform:none;letter-spacing:0;">
                    Enviar correo de confirmación al cliente
                </label>
            </div>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('visitModal').style.display='none'" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Agendar visita</button>
            </div>
        </form>
    </div>
</div>

<script>
// Close modal on backdrop click
document.getElementById('visitModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
</script>

@if($viewsTotal > 0 || $portalReports->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@if($viewsTotal > 0)
<script>
(function() {
    const el = document.getElementById('propertyViewsChart');
    if (!el) return;
    const data = @json($viewsChartData);
    const ctx = el.getContext('2d');
    const color = '#2563eb';
    const gradient = ctx.createLinearGradient(0, 0, 0, 90);
    gradient.addColorStop(0, color + '30');
    gradient.addColorStop(1, color + '00');

    Chart.defaults.font.size = 10;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(d => d.date.slice(5)),
            datasets: [{
                data: data.map(d => d.count),
                borderColor: color,
                backgroundColor: gradient,
                fill: true,
                borderWidth: 2,
                pointRadius: 0,
                tension: .35,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { display: false },
                y: { display: false, beginAtZero: true },
            },
        },
    });
})();
</script>
@endif
<script>
(function() {
    document.querySelectorAll('canvas[id^="portalReportChart-"]').forEach(function(el) {
        const data = JSON.parse(el.dataset.chart || '[]');
        if (!data.length) return;
        const ctx = el.getContext('2d');
        const color = '#16a34a';
        const gradient = ctx.createLinearGradient(0, 0, 0, 90);
        gradient.addColorStop(0, color + '30');
        gradient.addColorStop(1, color + '00');

        Chart.defaults.font.size = 10;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    data: data.map(d => d.visualizaciones),
                    borderColor: color,
                    backgroundColor: gradient,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: .35,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { display: false },
                    y: { display: false, beginAtZero: true },
                },
            },
        });
    });
})();
</script>
@endif
@endsection
