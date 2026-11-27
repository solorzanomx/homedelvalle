@extends('layouts.app-sidebar')
@section('title', 'Editar Propiedad')

@section('styles')
<style>
/* Layout */
.edit-layout { display: grid; grid-template-columns: 1fr 320px; gap: 1.25rem; align-items: start; }
@media (max-width: 1024px) { .edit-layout { grid-template-columns: 1fr; } }

/* Tab nav — segmented control matching users module */
.tab-pills {
    display: flex; gap: 2px; background: var(--bg); border-radius: 8px; padding: 3px;
    border: 1px solid var(--border); overflow-x: auto; margin-bottom: 1.25rem;
}
.tab-pill {
    padding: 0.4rem 0.85rem; border-radius: 6px; font-size: 0.78rem; font-weight: 500;
    border: none; background: transparent; color: var(--text-muted);
    cursor: pointer; white-space: nowrap; transition: all 0.15s;
}
.tab-pill:hover { color: var(--text); }
.tab-pill.active { background: var(--card); color: var(--primary); font-weight: 600; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }

/* Tab panels */
.tab-panel { display: none; animation: panelFade 0.2s ease; }
.tab-panel.active { display: block; }
@keyframes panelFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }

/* Type selector — card style matching create wizard */
.type-selector { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-bottom: 1rem; }
@media (max-width: 768px) { .type-selector { grid-template-columns: repeat(2, 1fr); } }
.type-card {
    padding: 0.65rem 0.5rem; border: 2px solid var(--border); border-radius: var(--radius);
    text-align: center; cursor: pointer; transition: all 0.2s; position: relative;
}
.type-card:hover { border-color: var(--primary); }
.type-card.selected { border-color: var(--primary); background: rgba(102,126,234,0.04); box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
.type-card-icon { font-size: 1.25rem; display: block; margin-bottom: 0.15rem; }
.type-card-label { font-size: 0.72rem; font-weight: 600; }
.type-card .check-mark {
    position: absolute; top: 4px; right: 4px; width: 16px; height: 16px;
    border-radius: 50%; background: var(--primary); color: #fff;
    display: none; align-items: center; justify-content: center; font-size: 0.55rem; font-weight: 700;
}
.type-card.selected .check-mark { display: flex; }

/* Op selector */
.op-selector { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; margin-bottom: 1rem; }
.op-card {
    padding: 0.6rem; border: 2px solid var(--border); border-radius: var(--radius);
    text-align: center; cursor: pointer; transition: all 0.2s;
}
.op-card:hover { border-color: var(--primary); }
.op-card.selected { border-color: var(--primary); background: rgba(102,126,234,0.04); box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
.op-card-label { font-size: 0.82rem; font-weight: 600; }
.op-card-sub { font-size: 0.68rem; color: var(--text-muted); margin-top: 0.1rem; }

/* Feature cards — matching index card grid style */
.features-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; }
@media (max-width: 768px) { .features-grid { grid-template-columns: repeat(2, 1fr); } }
.feature-card {
    background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 0.65rem; text-align: center; transition: border-color 0.2s;
}
.feature-card:focus-within { border-color: var(--primary); }
.feature-icon { font-size: 1.1rem; margin-bottom: 0.2rem; }
.feature-card label { display: block; font-size: 0.72rem; font-weight: 500; color: var(--text-muted); margin-bottom: 0.25rem; }
.feature-card input {
    width: 100%; text-align: center; font-size: 1rem; font-weight: 700;
    border: none; background: transparent; outline: none; padding: 0.1rem; color: var(--text);
}
.feature-card input::-webkit-inner-spin-button { -webkit-appearance: none; }
.feature-card input[type=number] { -moz-appearance: textfield; }

/* Price wrap */
.price-wrap { position: relative; }
.price-wrap .currency-tag {
    position: absolute; left: 0; top: 0; bottom: 0; width: 48px;
    display: flex; align-items: center; justify-content: center;
    background: var(--bg); border-right: 1px solid var(--border);
    border-radius: var(--radius) 0 0 var(--radius);
    font-size: 0.82rem; font-weight: 600; color: var(--text-muted); pointer-events: none;
}
.price-wrap .form-input { padding-left: 56px; }

/* Section label */
.section-label {
    font-size: 0.75rem; font-weight: 600; text-transform: uppercase;
    letter-spacing: 0.04em; color: var(--text-muted); margin-bottom: 0.65rem;
}

/* Photos panel */
.photos-panel { position: sticky; top: 72px; }
.photo-drop {
    border: 2px dashed var(--border); border-radius: var(--radius);
    padding: 0.75rem; text-align: center; cursor: pointer; transition: all 0.2s; margin-bottom: 0.75rem;
}
.photo-drop:hover, .photo-drop.dragover { border-color: var(--primary); background: rgba(102,126,234,0.03); }
/* Photo list items */
.photo-list { display: flex; flex-direction: column; gap: 6px; }
.photo-item {
    display: flex; gap: 8px; align-items: flex-start; padding: 6px;
    border: 1px solid var(--border); border-radius: 8px; background: var(--card);
    transition: all 0.15s; cursor: grab; position: relative;
}
.photo-item:active { cursor: grabbing; }
.photo-item.is-primary { border-color: var(--primary); background: rgba(102,126,234,0.03); }
.photo-item.sortable-ghost { opacity: 0.4; border-style: dashed; }
.photo-item.sortable-chosen { box-shadow: 0 4px 16px rgba(0,0,0,0.12); z-index: 10; }
.photo-item-thumb {
    width: 72px; height: 72px; border-radius: 6px; overflow: hidden; flex-shrink: 0; position: relative;
}
.photo-item-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.photo-item-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.photo-item-top { display: flex; align-items: center; gap: 4px; }
.photo-item-order {
    width: 20px; height: 20px; border-radius: 50%; background: var(--bg);
    border: 1px solid var(--border); display: flex; align-items: center;
    justify-content: center; font-size: 0.6rem; font-weight: 700; color: var(--text-muted);
    flex-shrink: 0;
}
.photo-item.is-primary .photo-item-order { background: var(--primary); color: #fff; border-color: var(--primary); }
.photo-item-badges { display: flex; gap: 3px; align-items: center; }
.photo-badge-primary {
    font-size: 0.6rem; background: var(--primary); color: #fff;
    padding: 0.05rem 0.3rem; border-radius: 3px; font-weight: 600;
}
.photo-item-actions { margin-left: auto; display: flex; gap: 3px; }
.photo-item-actions button {
    width: 22px; height: 22px; border-radius: 50%; border: 1px solid var(--border);
    background: var(--bg); cursor: pointer; display: flex; align-items: center;
    justify-content: center; font-size: 0.6rem; transition: all 0.15s; color: var(--text-muted);
}
.photo-item-actions button:hover { border-color: var(--primary); color: var(--primary); }
.photo-item-actions button.btn-del:hover { border-color: var(--danger); color: var(--danger); }
.photo-desc-input {
    width: 100%; border: 1px solid var(--border); border-radius: 4px; padding: 0.25rem 0.4rem;
    font-size: 0.7rem; color: var(--text); background: var(--bg); outline: none; transition: border-color 0.15s;
}
.photo-desc-input:focus { border-color: var(--primary); }
.photo-desc-input::placeholder { color: var(--text-muted); opacity: 0.6; }
.photo-drag-handle {
    display: flex; align-items: center; color: var(--text-muted); opacity: 0.4;
    font-size: 0.8rem; cursor: grab; padding: 0 2px;
}
.photo-drag-handle:hover { opacity: 0.8; }
/* Spinner */
.photo-spinner {
    width: 28px; height: 28px; border: 3px solid var(--border);
    border-top-color: var(--primary); border-radius: 50%;
    animation: photoSpin 0.6s linear infinite; margin: 0 auto;
}
@keyframes photoSpin { to { transform: rotate(360deg); } }
.photo-item-uploading {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    padding: 10px; border: 1px dashed var(--primary); border-radius: 8px; background: rgba(102,126,234,0.03);
}
.photo-item-uploading .photo-spinner { width: 20px; height: 20px; border-width: 2px; margin: 0; }

/* Skeleton shimmer for per-file upload placeholders */
@keyframes shimmer {
    0%   { background-position: -400px 0; }
    100% { background-position:  400px 0; }
}
.photo-thumb-skeleton {
    width: 100%; height: 100%;
    background: linear-gradient(90deg, var(--bg) 25%, var(--border) 50%, var(--bg) 75%);
    background-size: 400px 100%;
    animation: shimmer 1.4s infinite linear;
    border-radius: 6px;
}
/* Upload progress bar under the drop zone */
.photo-upload-progress {
    height: 3px; border-radius: 2px; overflow: hidden;
    background: var(--border); margin: 0.4rem 0 0; display: none;
}
.photo-upload-progress-bar {
    height: 100%; background: var(--primary);
    width: 0%; transition: width 0.1s linear; border-radius: 2px;
}
/* Item enter / exit animations */
@keyframes photoEnter { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
@keyframes photoExit  { to   { opacity: 0; transform: scale(0.95) translateX(6px); } }
.photo-item { animation: photoEnter 0.22s ease; }
.photo-item.is-removing { animation: photoExit 0.18s ease forwards; pointer-events: none; }
/* Preview button in action row (not on thumbnail) */
.btn-preview { text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
/* Primary star button active state */
.photo-item.is-primary .btn-set-primary { color: var(--primary); border-color: var(--primary); }

/* Side card */
.side-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; margin-bottom: 0.75rem; overflow: hidden; }
.side-card-header { padding: 0.7rem 1rem; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 0.85rem; }
.side-card-body { padding: 0.85rem 1rem; }

/* EB section */
.eb-section { padding: 0.75rem; background: var(--bg); border-radius: var(--radius); border: 1px solid var(--border); }
.eb-status { display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.4rem; }
.eb-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.eb-actions { display: flex; gap: 0.4rem; margin-top: 0.5rem; }

/* YT preview */
.yt-preview { border-radius: var(--radius); overflow: hidden; position: relative; padding-bottom: 40%; height: 0; background: #000; max-width: 480px; }
.yt-preview iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; }

/* Save bar */
.save-bar {
    background: var(--card); border: 1px solid var(--border); border-radius: 10px;
    padding: 0.75rem 1.25rem; margin-top: 1rem;
    display: flex; justify-content: space-between; align-items: center;
    position: sticky; bottom: 0; z-index: 10;
}
.save-bar-meta { font-size: 0.72rem; color: var(--text-muted); }
.save-toast {
    position: fixed; top: 16px; right: 16px; z-index: 1001;
    background: var(--success); color: #fff; padding: 0.6rem 1.25rem;
    border-radius: 8px; font-size: 0.82rem; font-weight: 500;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: none;
    animation: toastIn 0.3s ease;
}
.save-toast.show { display: block; }
@keyframes toastIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

/* Owner search */
.owner-search-wrap { position: relative; }
.owner-search-results {
    position: absolute; top: 100%; left: 0; right: 0; z-index: 50;
    background: var(--card); border: 1px solid var(--border); border-radius: 0 0 var(--radius) var(--radius);
    max-height: 200px; overflow-y: auto; display: none; box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.owner-search-results.visible { display: block; }
.owner-result {
    padding: 0.5rem 0.75rem; cursor: pointer; font-size: 0.82rem; transition: background 0.1s;
    display: flex; justify-content: space-between; align-items: center;
}
.owner-result:hover { background: rgba(102,126,234,0.06); }
.owner-result-name { font-weight: 500; }
.owner-result-email { font-size: 0.72rem; color: var(--text-muted); }
.owner-selected {
    display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.75rem;
    background: rgba(102,126,234,0.06); border: 1px solid var(--primary); border-radius: var(--radius);
    font-size: 0.85rem;
}
.owner-selected .remove-owner {
    margin-left: auto; cursor: pointer; color: var(--text-muted); font-size: 0.9rem;
    background: none; border: none; padding: 0 0.25rem;
}
.owner-selected .remove-owner:hover { color: var(--danger); }
</style>
@endsection

@section('content')
@php
    $types = ['House'=>['Casa','&#127968;'],'CondoHouse'=>['Casa en condominio','&#127960;'],'Apartment'=>['Depto','&#127959;'],'Land'=>['Terreno','&#127966;'],'Office'=>['Oficina','&#128188;'],'Commercial'=>['Comercial','&#127978;'],'Warehouse'=>['Bodega','&#127981;'],'Building'=>['Edificio','&#127970;']];
    $typeLabels = array_map(fn($v) => $v[0], $types);
@endphp

{{-- Breadcrumb --}}
<div style="margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
    <a href="{{ route('properties.index') }}" style="font-size:0.82rem; color:var(--text-muted);">&#8592; Propiedades</a>
    <span style="font-size:0.72rem; color:var(--text-muted);">/</span>
    <a href="{{ route('properties.show', $property) }}" style="font-size:0.82rem; color:var(--text-muted);">{{ Str::limit($property->title, 30) }}</a>
    <span style="font-size:0.72rem; color:var(--text-muted);">/</span>
    <span style="font-size:0.82rem; color:var(--text);">Editar</span>
</div>

@if($errors->any())
<div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem;">
    @foreach($errors->all() as $error)
        <p style="color:var(--danger); font-size:0.82rem; margin:0.15rem 0;">{{ $error }}</p>
    @endforeach
</div>
@endif

{{-- Tab pills --}}
<div class="tab-pills" id="tabPills" style="display:flex; flex-direction:row; flex-wrap:nowrap;">
    <button class="tab-pill active" onclick="switchTab('general', this)">General</button>
    <button class="tab-pill" onclick="switchTab('features', this)">Caracteristicas</button>
    <button class="tab-pill" onclick="switchTab('media', this)">Media e Integraciones</button>
    <button class="tab-pill" id="pillEstrategia" onclick="switchTab('estrategia', this)">✦ Estrategia</button>
</div>

<div class="edit-layout">
    {{-- LEFT: Form --}}
    <div>
        <form method="POST" action="{{ route('properties.update', $property) }}" enctype="multipart/form-data" id="editForm">
            @csrf @method('PUT')

            {{-- TAB: General --}}
            <div class="tab-panel active" data-tab="general">
                <div class="card">
                    <div class="card-body">
                        <div class="section-label">Tipo de propiedad</div>
                        <div class="type-selector">
                            @foreach($types as $val => [$label, $icon])
                            <div class="type-card {{ old('property_type', $property->property_type ?? 'House') === $val ? 'selected' : '' }}" onclick="selectType(this, '{{ $val }}')">
                                <span class="check-mark">&#10003;</span>
                                <span class="type-card-icon">{!! $icon !!}</span>
                                <span class="type-card-label">{{ $label }}</span>
                            </div>
                            @endforeach
                        </div>
                        <input type="hidden" name="property_type" id="propertyType" value="{{ old('property_type', $property->property_type ?? 'House') }}">

                        <div class="section-label">Tipo de operacion</div>
                        <div class="op-selector">
                            @foreach(['sale'=>['Venta','Venta definitiva'],'rental'=>['Renta','Arrendamiento mensual'],'temporary_rental'=>['Renta Temporal','Corto plazo']] as $val => [$label, $sub])
                            <div class="op-card {{ old('operation_type', $property->operation_type ?? 'sale') === $val ? 'selected' : '' }}" onclick="selectOp(this, '{{ $val }}')">
                                <div class="op-card-label">{{ $label }}</div>
                                <div class="op-card-sub">{{ $sub }}</div>
                            </div>
                            @endforeach
                        </div>
                        <input type="hidden" name="operation_type" id="operationType" value="{{ old('operation_type', $property->operation_type ?? 'sale') }}">

                        <div class="section-label" style="margin-top:1.25rem;">Informacion principal</div>
                        <div class="form-group">
                            <label class="form-label">Titulo del anuncio <span class="required">*</span></label>
                            <input type="text" name="title" class="form-input" value="{{ old('title', $property->title) }}" required>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Precio <span class="required">*</span></label>
                                <div class="price-wrap">
                                    <span class="currency-tag" id="currTag">$</span>
                                    <input type="number" name="price" class="form-input" value="{{ old('price', $property->price) }}" required step="0.01" min="0">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Moneda</label>
                                <select name="currency" class="form-select" id="currSelect" onchange="updateCurrency()">
                                    <option value="MXN" {{ old('currency', $property->currency ?? 'MXN') === 'MXN' ? 'selected' : '' }}>MXN</option>
                                    <option value="USD" {{ old('currency', $property->currency) === 'USD' ? 'selected' : '' }}>USD</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Estado</label>
                                <select name="status" class="form-select">
                                    <option value="captacion" {{ old('status', $property->status) === 'captacion' ? 'selected' : '' }}>En Captación</option>
                                    <option value="available" {{ old('status', $property->status) === 'available' ? 'selected' : '' }}>Disponible</option>
                                    <option value="reserved" {{ old('status', $property->status) === 'reserved' ? 'selected' : '' }}>Reservada</option>
                                    <option value="sold" {{ old('status', $property->status) === 'sold' ? 'selected' : '' }}>Vendida</option>
                                    <option value="rented" {{ old('status', $property->status) === 'rented' ? 'selected' : '' }}>Rentada</option>
                                    <option value="archived" {{ old('status', $property->status) === 'archived' ? 'selected' : '' }}>Archivada (fuera del sitio)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Broker</label>
                                <select name="broker_id" class="form-select">
                                    <option value="">Sin asignar</option>
                                    @foreach($brokers as $broker)
                                        <option value="{{ $broker->id }}" {{ old('broker_id', $property->broker_id) == $broker->id ? 'selected' : '' }}>{{ $broker->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="section-label" style="margin-top:1.25rem;">Propietario</div>
                        <div class="form-group">
                            @php $currentOwner = old('client_id', $property->client_id); @endphp
                            <input type="hidden" name="client_id" id="ownerIdInput" value="{{ $currentOwner }}">
                            <div id="ownerDisplay" style="{{ $currentOwner ? '' : 'display:none;' }}">
                                <div class="owner-selected">
                                    <span id="ownerName">{{ $currentOwner ? ($property->owner->name ?? \App\Models\Client::find($currentOwner)?->name ?? '') : '' }}</span>
                                    <button type="button" class="remove-owner" onclick="clearOwner()">&times;</button>
                                </div>
                            </div>
                            <div id="ownerSearchWrap" class="owner-search-wrap" style="{{ $currentOwner ? 'display:none;' : '' }}">
                                <input type="text" class="form-input" id="ownerSearchInput" placeholder="Buscar cliente por nombre, email o telefono..." autocomplete="off" oninput="searchOwner(this.value)">
                                <div class="owner-search-results" id="ownerResults"></div>
                            </div>
                            <p class="form-hint">Cliente dueño de la propiedad o quien la representa (opcional)</p>
                            <div style="margin-top:.6rem; display:flex; gap:1rem; flex-wrap:wrap; font-size:.85rem;">
                                @foreach(\App\Models\Property::OWNER_RELATIONS as $k => $lbl)
                                    <label style="display:flex; align-items:center; gap:.35rem; cursor:pointer;">
                                        <input type="radio" name="owner_relation" value="{{ $k }}" {{ old('owner_relation', $property->owner_relation ?? 'propietario') === $k ? 'checked' : '' }}> {{ $lbl }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="section-label" style="margin-top:1.25rem;">Descripcion del anuncio</div>
                        <div class="form-group">
                            <textarea name="description" class="form-textarea" rows="5" placeholder="Describe la propiedad con detalle...">{{ old('description', $property->description) }}</textarea>
                        </div>

                        <div class="section-label" style="margin-top:1.25rem;">Ubicacion</div>
                        <div class="form-group">
                            <label class="form-label">Direccion</label>
                            <input type="text" name="address" class="form-input" value="{{ old('address', $property->address) }}" placeholder="Calle, numero, interior...">
                        </div>
                        @include('properties._maps-link', ['mlPrefix' => '', 'mlUrl' => old('google_maps_url', $property->google_maps_url), 'mlLat' => old('latitude', $property->latitude), 'mlLng' => old('longitude', $property->longitude)])
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Ciudad</label>
                                <input type="text" name="city" class="form-input" value="{{ old('city', $property->city) }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Colonia</label>
                                <input type="text" name="colony" class="form-input" value="{{ old('colony', $property->colony) }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Colonia (catalogo valuacion)</label>
                                <select name="market_colonia_id" class="form-input">
                                    <option value="">-- Sin vincular --</option>
                                    @foreach($colonias ?? [] as $zona => $cols)
                                        <optgroup label="{{ $zona }}">
                                            @foreach($cols as $col)
                                                <option value="{{ $col->id }}" {{ old('market_colonia_id', $property->market_colonia_id) == $col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <small style="color:var(--text-muted)">Vincular con el catalogo de colonias del sistema de valuacion</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Codigo Postal</label>
                                <input type="text" name="zipcode" class="form-input" value="{{ old('zipcode', $property->zipcode) }}" maxlength="10">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Features --}}
            <div class="tab-panel" data-tab="features">
                <div class="card">
                    <div class="card-body">
                        <div class="section-label">Espacios</div>
                        <div class="features-grid">
                            <div class="feature-card">
                                <div class="feature-icon">&#128716;</div>
                                <label>Recamaras</label>
                                <input type="number" name="bedrooms" value="{{ old('bedrooms', $property->bedrooms) }}" min="0" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#128705;</div>
                                <label>Banos completos</label>
                                <input type="number" name="bathrooms" value="{{ old('bathrooms', $property->bathrooms) }}" min="0" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#128704;</div>
                                <label>Medios banos</label>
                                <input type="number" name="half_bathrooms" value="{{ old('half_bathrooms', $property->half_bathrooms) }}" min="0" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#128663;</div>
                                <label>Estacionamiento</label>
                                <input type="number" name="parking" value="{{ old('parking', $property->parking) }}" min="0" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#127970;</div>
                                <label>Pisos / Niveles</label>
                                <input type="number" name="floors" value="{{ old('floors', $property->floors) }}" min="0" placeholder="0">
                            </div>
                        </div>

                        <div class="section-label" style="margin-top:1.25rem;">Superficies</div>
                        <div class="features-grid">
                            <div class="feature-card">
                                <div class="feature-icon">&#128207;</div>
                                <label>Terreno m&sup2;</label>
                                <input type="number" name="lot_area" value="{{ old('lot_area', $property->lot_area) }}" min="0" step="0.01" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#128208;</div>
                                <label>Construccion m&sup2;</label>
                                <input type="number" name="construction_area" value="{{ old('construction_area', $property->construction_area) }}" min="0" step="0.01" placeholder="0">
                            </div>
                            <div class="feature-card">
                                <div class="feature-icon">&#128209;</div>
                                <label>Area total m&sup2;</label>
                                <input type="number" name="area" value="{{ old('area', $property->area) }}" min="0" step="0.01" placeholder="0">
                            </div>
                        </div>

                        <div class="section-label" style="margin-top:1.25rem;">Detalles adicionales</div>
                        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:0.75rem;">
                            <div class="form-group">
                                <label class="form-label">Ano de construccion</label>
                                <input type="number" name="year_built" class="form-input" value="{{ old('year_built', $property->year_built) }}" min="1900" max="{{ date('Y') }}" placeholder="{{ date('Y') }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mantenimiento mensual</label>
                                <input type="number" name="maintenance_fee" class="form-input" value="{{ old('maintenance_fee', $property->maintenance_fee) }}" min="0" step="0.01" placeholder="$0.00">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Amueblado</label>
                                <select name="furnished" class="form-input">
                                    <option value="">-- Seleccionar --</option>
                                    <option value="sin_amueblar" {{ old('furnished', $property->furnished) === 'sin_amueblar' ? 'selected' : '' }}>Sin amueblar</option>
                                    <option value="semi_amueblado" {{ old('furnished', $property->furnished) === 'semi_amueblado' ? 'selected' : '' }}>Semi amueblado</option>
                                    <option value="amueblado" {{ old('furnished', $property->furnished) === 'amueblado' ? 'selected' : '' }}>Amueblado</option>
                                </select>
                            </div>
                        </div>

                        @php $currentAmenities = old('amenities', $property->amenities ?? []); @endphp
                        <div class="section-label" style="margin-top:1.25rem;">Amenidades</div>
                        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:0.4rem 1rem;">
                            @foreach([
                                'alberca' => 'Alberca',
                                'jardin' => 'Jardin',
                                'gym' => 'Gimnasio',
                                'roof_garden' => 'Roof Garden',
                                'elevador' => 'Elevador',
                                'seguridad' => 'Seguridad 24/7',
                                'area_juegos' => 'Area de juegos',
                                'salon_eventos' => 'Salon de eventos',
                                'bodega' => 'Bodega',
                                'cuarto_servicio' => 'Cuarto de servicio',
                                'cocina_integral' => 'Cocina integral',
                                'aire_acondicionado' => 'Aire acondicionado',
                                'calefaccion' => 'Calefaccion',
                                'terraza' => 'Terraza',
                                'balcon' => 'Balcon',
                            ] as $key => $label)
                            <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.85rem; cursor:pointer; padding:0.3rem 0;">
                                <input type="checkbox" name="amenities[]" value="{{ $key }}" {{ in_array($key, $currentAmenities) ? 'checked' : '' }}>
                                {{ $label }}
                            </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Media & Integrations --}}
            <div class="tab-panel" data-tab="media">
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-body">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                            <div class="section-label" style="margin:0;">Fotografias</div>
                            @php $photoCount = $property->photos->count(); @endphp
                            <span id="photoCountBadge" style="font-size:0.68rem; color:var(--text-muted); background:var(--bg); padding:0.15rem 0.5rem; border-radius:10px; font-weight:600;">{{ $photoCount }}/20</span>
                        </div>
                        <div id="photoPanel">
                            <div id="photoDrop" class="photo-drop" onclick="document.getElementById('photoFiles').click()">
                                <input type="file" id="photoFiles" name="photos[]" accept="image/*" multiple style="display:none" onchange="uploadPhotos(this.files)">
                                <div id="photoDropContent">
                                    <div style="font-size:1.2rem; opacity:0.4;">&#10010;</div>
                                    <p style="margin:0; font-size:0.75rem; color:var(--text-muted);">Subir fotos</p>
                                    <p style="margin:0.15rem 0 0; font-size:0.65rem; color:var(--text-muted); opacity:0.7;">Arrastra aqui o clic — JPG, PNG, WebP</p>
                                </div>
                                <div id="photoDropLoading" style="display:none;">
                                    <div class="photo-spinner"></div>
                                    <p style="margin:0.4rem 0 0; font-size:0.75rem; color:var(--primary); font-weight:500;">Procesando...</p>
                                </div>
                            </div>
                            <div class="photo-upload-progress" id="photoProgressWrap">
                                <div class="photo-upload-progress-bar" id="photoProgressBar"></div>
                            </div>

                            <div class="photo-list" id="photoList">
                                @foreach($property->photos->sortBy('sort_order') as $photo)
                                <div class="photo-item {{ $photo->is_primary ? 'is-primary' : '' }}" id="photo-{{ $photo->id }}" data-id="{{ $photo->id }}">
                                    <span class="photo-drag-handle" title="Arrastra para reordenar">&#9776;</span>
                                    <div class="photo-item-thumb">
                                        <img src="{{ asset('storage/' . $photo->path) }}" alt="{{ $photo->description }}" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}">
                                    </div>
                                    <div class="photo-item-info">
                                        <div class="photo-item-top">
                                            <span class="photo-item-order">{{ $loop->iteration }}</span>
                                            @if($photo->is_primary)
                                            <span class="photo-badge-primary">&#9733; Portada</span>
                                            @endif
                                            <div class="photo-item-actions">
                                                <button type="button" class="btn-set-primary" onclick="setPrimary({{ $photo->id }})" title="Marcar como portada">&#9733;</button>
                                                <a href="{{ asset('storage/' . $photo->path) }}" target="_blank" class="photo-item-actions btn-preview" title="Ver imagen completa" style="width:22px;height:22px;border-radius:50%;border:1px solid var(--border);background:var(--bg);color:var(--text-muted);font-size:0.7rem;">&#8599;</a>
                                                <button type="button" class="btn-del" onclick="deletePhoto({{ $photo->id }})" title="Eliminar">&#10005;</button>
                                            </div>
                                        </div>
                                        <input type="text" class="photo-desc-input" placeholder="Descripcion SEO (alt text)..." value="{{ $photo->description ?? '' }}" onchange="saveDescription({{ $photo->id }}, this.value)" data-photo-id="{{ $photo->id }}">
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            @if($photoCount === 0)
                            <div id="photoEmpty" style="text-align:center; padding:1.5rem 0.5rem; color:var(--text-muted);">
                                <div style="font-size:2rem; opacity:0.3; margin-bottom:0.3rem;">&#127976;</div>
                                <p style="font-size:0.82rem; margin:0;">Sin fotos aun</p>
                                <p style="font-size:0.72rem; margin:0.2rem 0 0; opacity:0.7;">Sube fotos para mostrar la propiedad</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="section-label">Video de YouTube</div>
                        <div class="form-group">
                            <input type="url" name="youtube_url" id="youtubeInput" class="form-input" value="{{ old('youtube_url', $property->youtube_url) }}" placeholder="https://www.youtube.com/watch?v=..." oninput="previewYoutube()">
                        </div>
                        <div id="ytPreviewContainer">
                            @if($property->youtube_url)
                                @php
                                    $ytId = null;
                                    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{11})/', $property->youtube_url, $m)) $ytId = $m[1];
                                @endphp
                                @if($ytId)
                                    <div class="yt-preview"><iframe src="https://www.youtube.com/embed/{{ $ytId }}" allowfullscreen></iframe></div>
                                @endif
                            @endif
                        </div>

                        <div class="section-label" style="margin-top:1.5rem;">EasyBroker</div>
                        <div class="eb-section">
                            <div class="eb-status">
                                @if($property->isPublishedToEasyBroker())
                                    <span class="eb-dot" style="background:var(--success);"></span>
                                    <span style="font-size:0.85rem; font-weight:500; color:var(--success);">Publicada</span>
                                @elseif($property->hasEasyBrokerId() && $property->easybroker_published_at)
                                    <span class="eb-dot" style="background:#eab308;"></span>
                                    <span style="font-size:0.85rem; font-weight:500; color:#a16207;">Despublicada</span>
                                @elseif($property->hasEasyBrokerId())
                                    <span class="eb-dot" style="background:#6366f1;"></span>
                                    <span style="font-size:0.85rem; font-weight:500; color:#4338ca;">Vinculada manualmente</span>
                                @else
                                    <span class="eb-dot" style="background:var(--border);"></span>
                                    <span style="font-size:0.85rem; color:var(--text-muted);">No publicada</span>
                                @endif
                            </div>
                            @if($property->isPublishedToEasyBroker() && $property->easybroker_published_at)
                                <p style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.4rem;">Sincronizada: {{ $property->easybroker_published_at->format('d/m/Y H:i') }}</p>
                            @endif
                            @if($property->easybroker_public_url)
                                <a href="{{ $property->easybroker_public_url }}" target="_blank" style="font-size:0.82rem; color:var(--primary);">Ver en EasyBroker &rarr;</a>
                            @endif
                            <div class="eb-actions">
                                @if($property->isPublishedToEasyBroker())
                                    <button type="button" class="btn btn-sm btn-primary" onclick="ebAction('publish')">Actualizar</button>
                                    <button type="button" class="btn btn-sm btn-outline" style="color:#a16207; border-color:#a16207;" onclick="ebAction('unpublish')">Despublicar</button>
                                @else
                                    <button type="button" class="btn btn-sm btn-primary" onclick="ebAction('publish')">Publicar en EasyBroker</button>
                                @endif
                            </div>
                            <div class="form-group" style="margin-top:0.75rem;">
                                <label class="form-label">Código de anuncio (manual)</label>
                                <input type="text" name="easybroker_id" class="form-input" value="{{ old('easybroker_id', $property->easybroker_id) }}" placeholder="Ej. EB-AB1234">
                                <p class="form-hint">Mientras no se pueda publicar automáticamente: copia aquí el ID del anuncio ya creado en EasyBroker, así los leads de portales se vinculan igual a esta ficha.</p>
                                @error('easybroker_id') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="section-label" style="margin-top:1.5rem;">Inmuebles24</div>
                        <div class="form-group">
                            <label class="form-label">Código de aviso</label>
                            <input type="text" name="inmuebles24_ad_code" class="form-input" value="{{ old('inmuebles24_ad_code', $property->inmuebles24_ad_code) }}" placeholder="Ej. 149911364">
                            <p class="form-hint">Inmuebles24 no tiene API — copia aquí el "Código de aviso" que aparece en el correo cuando alguien pregunta por esta propiedad, así el lead se vincula automáticamente a esta ficha.</p>
                            @error('inmuebles24_ad_code') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>

                        <div class="section-label" style="margin-top:1.5rem;">Escritura / Registro Público</div>
                        <p class="form-hint" style="margin-bottom:0.6rem;">Necesarios para la Declaración de Propiedad del Acuerdo de Representación (Renta) — acredita que quien firma es el dueño real.</p>
                        <div class="form-group">
                            <label class="form-label">Folio Real Electrónico</label>
                            <input type="text" name="folio_real" class="form-input" value="{{ old('folio_real', $property->folio_real) }}" placeholder="RPPyC CDMX">
                            @error('folio_real') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número de escritura</label>
                            <input type="text" name="escritura_numero" class="form-input" value="{{ old('escritura_numero', $property->escritura_numero) }}">
                            @error('escritura_numero') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fecha de escritura</label>
                            <input type="date" name="escritura_fecha" class="form-input" value="{{ old('escritura_fecha', optional($property->escritura_fecha)->format('Y-m-d')) }}">
                            @error('escritura_fecha') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Notario — nombre</label>
                            <input type="text" name="notario_nombre" class="form-input" value="{{ old('notario_nombre', $property->notario_nombre) }}" placeholder="Sin 'Lic.'">
                            @error('notario_nombre') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Notario — número</label>
                            <input type="text" name="notario_numero" class="form-input" value="{{ old('notario_numero', $property->notario_numero) }}">
                            @error('notario_numero') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Notario — plaza</label>
                            <input type="text" name="notario_plaza" class="form-input" value="{{ old('notario_plaza', $property->notario_plaza) }}" placeholder="Ciudad de México">
                            @error('notario_plaza') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Save bar --}}
            <div class="save-bar">
                <div class="save-bar-meta">
                    Creado {{ $property->created_at->format('d/m/Y') }} &middot; Actualizado {{ $property->updated_at->diffForHumans() }}
                </div>
                <div style="display:flex; gap:0.5rem;">
                    <a href="{{ route('properties.show', $property) }}" class="btn btn-outline">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </div>
        </form>

        @include('properties._estrategia')
    </div>

    {{-- RIGHT: Info panel --}}
    <div class="photos-panel">
        {{-- Quick Info --}}
        <div class="side-card">
            <div class="side-card-body">
                <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.4rem;">
                    <span class="badge badge-blue">{{ $typeLabels[$property->property_type] ?? $property->property_type }}</span>
                    {{-- 2026-11-27: antes todo lo que no era vendido/rentado decía "Disponible" (una propiedad
                         En Captación —oculta del sitio— se veía como publicada). --}}
                    @php
                        [$stLabel, $stClass] = match ($property->status) {
                            'sold'      => ['Vendido', 'badge-red'],
                            'rented'    => ['Rentado', 'badge-yellow'],
                            'reserved'  => ['Reservada', 'badge-yellow'],
                            'captacion' => ['En captación (no publicada)', 'badge-gray'],
                            'archived'  => ['Archivada (fuera del sitio)', 'badge-gray'],
                            default     => ['Disponible', 'badge-green'],
                        };
                    @endphp
                    <span class="badge {{ $stClass }}">{{ $stLabel }}</span>
                </div>
                <div style="font-size:1.1rem; font-weight:700; color:var(--primary);">${{ number_format($property->price, 0) }} {{ $property->currency ?? 'MXN' }}</div>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.15rem;">{{ implode(', ', array_filter([$property->colony, $property->city])) ?: 'Sin ubicacion' }}</div>
            </div>
        </div>

        {{-- Venta y renta a la vez (2026-11-27) --}}
        @php $hermana = $property->linkedProperty; $otraOp = \App\Services\Property\OtraOperacionService::otraOperacion($property); @endphp
        <div class="side-card">
            <div class="side-card-body" style="font-size:.82rem;">
                @if($property->archived_reason)
                    <div style="background:#fffbeb; color:#92400e; border-radius:6px; padding:.45rem .6rem; margin-bottom:.5rem;">Archivada automáticamente: {{ $property->archived_reason }}</div>
                @endif
                @if($hermana)
                    <div style="font-weight:600; margin-bottom:.2rem;">También en {{ strtolower($hermana->operation_label) }}</div>
                    <a href="{{ route('properties.edit', $hermana) }}">${{ number_format((float) $hermana->price, 0) }} · {{ ['available'=>'Disponible','captacion'=>'En captación','reserved'=>'Reservada','sold'=>'Vendida','rented'=>'Rentada','archived'=>'Archivada'][$hermana->status] ?? $hermana->status }} →</a>
                    <div style="color:var(--text-muted); font-size:.74rem; margin-top:.3rem;">Lo que suceda primero: al venderse o rentarse una, la otra se archiva sola.</div>
                @else
                    <form method="POST" action="{{ route('properties.otra-operacion', $property) }}">
                        @csrf
                        <div style="font-weight:600; margin-bottom:.35rem;">Publicar también en {{ $otraOp === 'sale' ? 'venta' : 'renta' }}</div>
                        <input type="number" name="precio" class="form-input" min="1" step="any" required placeholder="{{ $otraOp === 'sale' ? 'Precio de venta' : 'Renta mensual' }}">
                        <button type="submit" class="btn btn-outline" style="width:100%; margin-top:.4rem; font-size:.8rem;">Duplicar como {{ $otraOp === 'sale' ? 'venta' : 'renta' }}</button>
                        <div style="color:var(--text-muted); font-size:.72rem; margin-top:.3rem;">Copia fotos y características. Lo que suceda primero cierra la otra.</div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Delete --}}
        <div class="side-card" style="border-color:rgba(239,68,68,0.2);">
            <div class="side-card-body" style="text-align:center;">
                <form method="POST" action="{{ route('properties.destroy', $property) }}" onsubmit="return confirm('Eliminar esta propiedad permanentemente?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" style="width:100%;">Eliminar propiedad</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- EasyBroker forms (outside main form to avoid nesting) --}}
<form method="POST" action="{{ route('properties.publish-easybroker', $property) }}" id="ebPublishForm" style="display:none;">@csrf</form>
<form method="POST" action="{{ route('properties.unpublish-easybroker', $property) }}" id="ebUnpublishForm" style="display:none;">@csrf</form>

{{-- Save toast --}}
<div class="save-toast" id="saveToast">&#10003; Propiedad guardada</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (location.hash === '#estrategia') { var b = document.getElementById('pillEstrategia'); if (b) switchTab('estrategia', b); }
});
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(function(p) { p.classList.toggle('active', p.dataset.tab === name); });
    document.querySelectorAll('.tab-pill').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
}
function selectType(card, val) {
    document.querySelectorAll('.type-card').forEach(function(c) { c.classList.remove('selected'); });
    card.classList.add('selected');
    document.getElementById('propertyType').value = val;
}
function selectOp(card, val) {
    document.querySelectorAll('.op-card').forEach(function(c) { c.classList.remove('selected'); });
    card.classList.add('selected');
    document.getElementById('operationType').value = val;
}
function updateCurrency() {
    document.getElementById('currTag').textContent = document.getElementById('currSelect').value === 'USD' ? 'US$' : '$';
}

// AJAX form save
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    var btn = form.querySelector('button[type="submit"]');
    var origText = btn.textContent;
    btn.textContent = 'Guardando...';
    btn.disabled = true;

    var fd = new FormData(form);
    fetch(form.action, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    })
    .then(function(r) { return r.json().catch(function() { return { success: true }; }); })
    .then(function(data) {
        var toast = document.getElementById('saveToast');
        if (data.errors) {
            toast.textContent = 'Error: ' + Object.values(data.errors).flat().join(', ');
            toast.style.background = 'var(--danger)';
        } else {
            toast.textContent = '\u2713 Propiedad guardada';
            toast.style.background = 'var(--success)';
        }
        toast.classList.add('show');
        setTimeout(function() { toast.classList.remove('show'); }, 3000);
    })
    .catch(function() {
        var toast = document.getElementById('saveToast');
        toast.textContent = 'Error al guardar';
        toast.style.background = 'var(--danger)';
        toast.classList.add('show');
        setTimeout(function() { toast.classList.remove('show'); }, 3000);
    })
    .finally(function() {
        btn.textContent = origText;
        btn.disabled = false;
    });
});
function previewYoutube() {
    var url = document.getElementById('youtubeInput').value;
    var container = document.getElementById('ytPreviewContainer');
    var match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{11})/);
    container.innerHTML = match ? '<div class="yt-preview" style="margin-top:0.75rem;"><iframe src="https://www.youtube.com/embed/' + match[1] + '" allowfullscreen></iframe></div>' : '';
}
// ─── Photo AJAX ────────────────────────────────────
var csrfToken = '{{ csrf_token() }}';
var propertyId = {{ $property->id }};
var photoStoreUrl = '{{ route("properties.photos.store", $property) }}';
var photoReorderUrl = '{{ route("properties.photos.reorder", $property) }}';

function uploadPhotos(files) {
    if (!files || files.length === 0) return;

    var list    = document.getElementById('photoList');
    var empty   = document.getElementById('photoEmpty');
    var content = document.getElementById('photoDropContent');
    var loading = document.getElementById('photoDropLoading');
    var drop    = document.getElementById('photoDrop');
    var progressWrap = document.getElementById('photoProgressWrap');
    var progressBar  = document.getElementById('photoProgressBar');

    if (empty) empty.style.display = 'none';
    content.style.display = 'none';
    loading.style.display = '';
    drop.style.pointerEvents = 'none';
    if (progressWrap) progressWrap.style.display = '';
    if (progressBar)  progressBar.style.width = '0%';

    // Create one skeleton placeholder per file immediately
    var skeletons = Array.from(files).map(function(file) {
        var sk = document.createElement('div');
        sk.className = 'photo-item';
        sk.style.cssText = 'animation:none;';
        sk.innerHTML =
            '<span class="photo-drag-handle" style="opacity:0.25;">&#9776;</span>' +
            '<div class="photo-item-thumb"><div class="photo-thumb-skeleton"></div></div>' +
            '<div class="photo-item-info" style="gap:6px;">' +
                '<div style="display:flex;align-items:center;gap:6px;">' +
                    '<span class="photo-item-order" style="opacity:0.3;"></span>' +
                    '<div class="photo-spinner" style="width:14px;height:14px;border-width:2px;margin:0;flex-shrink:0;"></div>' +
                    '<span style="font-size:0.7rem;color:var(--primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' +
                        file.name.substring(0, 22) + (file.name.length > 22 ? '…' : '') +
                    '</span>' +
                '</div>' +
                '<div style="height:7px;border-radius:4px;overflow:hidden;">' +
                    '<div class="photo-thumb-skeleton" style="height:100%;border-radius:4px;"></div>' +
                '</div>' +
            '</div>';
        list.appendChild(sk);
        return sk;
    });

    function cleanup() {
        skeletons.forEach(function(sk) { sk.remove(); });
        if (progressBar) progressBar.style.width = '100%';
        setTimeout(function() {
            if (progressWrap) progressWrap.style.display = 'none';
            if (progressBar)  progressBar.style.width = '0%';
        }, 350);
        content.style.display = '';
        loading.style.display = 'none';
        drop.style.pointerEvents = '';
        document.getElementById('photoFiles').value = '';
    }

    // 2026-11-26: las fotos de celular (8-15 MB c/u) rebotaban contra el límite de 5 MB
    // del servidor (y varias juntas contra post_max_size) y el usuario solo veía
    // "Error al subir fotos" sin motivo. Ahora: se reducen en el navegador a 2400px JPEG
    // antes de subir, se mandan en tandas de 4 y se muestra el error real del servidor.
    var fileArr = Array.from(files);
    var BATCH = 4;
    var errors = [];
    var lastTotal = null;
    var doneBytes = 0;

    Promise.all(fileArr.map(compressPhoto)).then(function(prepared) {
        var totalBytes = prepared.reduce(function(a, f) { return a + f.size; }, 0) || 1;
        var batches = [];
        for (var i = 0; i < prepared.length; i += BATCH) batches.push(prepared.slice(i, i + BATCH));

        function next(idx) {
            if (idx >= batches.length) return finish();
            var batch = batches[idx];
            var batchBytes = batch.reduce(function(a, f) { return a + f.size; }, 0);
            var fd = new FormData();
            fd.append('_token', csrfToken);
            batch.forEach(function(f) { fd.append('photos[]', f, f.name); });

            var xhr = new XMLHttpRequest();
            xhr.open('POST', photoStoreUrl);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.upload.onprogress = function(e) {
                if (e.lengthComputable && progressBar) {
                    progressBar.style.width = Math.round(((doneBytes + e.loaded * batchBytes / e.total) / totalBytes) * 92) + '%';
                }
            };
            xhr.onload = function() {
                console.log('[Upload] status:', xhr.status, 'response:', xhr.responseText.substring(0, 300));
                doneBytes += batchBytes;
                var data = null;
                try { data = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status === 413) {
                    errors.push('Las fotos pesan demasiado para el servidor (413).');
                } else if (data && data.photos && data.photos.length) {
                    data.photos.forEach(function(photo) { addPhotoItem(photo); });
                    lastTotal = data.total;
                } else if (data && data.errors) {
                    errors.push(Object.values(data.errors).flat().join(' '));
                } else if (data && (data.error || data.message)) {
                    errors.push(data.error || data.message);
                } else {
                    errors.push('Error del servidor (' + xhr.status + ').');
                }
                next(idx + 1);
            };
            xhr.onerror = function() {
                console.error('[Upload] XHR network error, status:', xhr.status);
                doneBytes += batchBytes;
                errors.push('Error de conexión al subir ' + batch.length + ' foto(s).');
                next(idx + 1);
            };
            xhr.send(fd);
        }

        function finish() {
            cleanup();
            if (lastTotal !== null) { updatePhotoCount(lastTotal); renumberPhotos(); }
            if (errors.length) {
                var uniq = errors.filter(function(e, i) { return errors.indexOf(e) === i; });
                window.toast('No se pudieron subir algunas fotos: ' + uniq.join(' · '), 'error');
            }
        }

        next(0);
    });
}

// Reduce una foto a máx. 2400px de lado largo en JPEG (calidad 0.86) antes de subirla.
// Si el navegador no puede leerla (ej. HEIC en Chrome) o ya es chica, se manda tal cual.
function compressPhoto(file) {
    return new Promise(function(resolve) {
        var MAX = 2400;
        if (!file.type || !/^image\/(jpeg|png|webp|heic|heif)$/i.test(file.type) || file.size < 1.5 * 1024 * 1024) {
            return resolve(file);
        }
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function() {
            var w = img.naturalWidth, h = img.naturalHeight;
            var scale = Math.min(1, MAX / Math.max(w, h));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(w * scale);
            canvas.height = Math.round(h * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            canvas.toBlob(function(blob) {
                if (!blob) return resolve(file);
                var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                resolve(new File([blob], name, { type: 'image/jpeg' }));
            }, 'image/jpeg', 0.86);
        };
        img.onerror = function() { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });
}

function addPhotoItem(photo) {
    var list = document.getElementById('photoList');
    var div = document.createElement('div');
    div.className = 'photo-item' + (photo.is_primary ? ' is-primary' : '');
    div.id = 'photo-' + photo.id;
    div.dataset.id = photo.id;
    div.innerHTML =
        '<span class="photo-drag-handle" title="Arrastra para reordenar">&#9776;</span>' +
        '<div class="photo-item-thumb">' +
            '<img src="' + photo.url + '" alt="" loading="eager">' +
        '</div>' +
        '<div class="photo-item-info">' +
            '<div class="photo-item-top">' +
                '<span class="photo-item-order"></span>' +
                (photo.is_primary ? '<span class="photo-badge-primary">&#9733; Portada</span>' : '') +
                '<div class="photo-item-actions">' +
                    '<button type="button" class="btn-set-primary" onclick="setPrimary(' + photo.id + ')" title="Marcar como portada">&#9733;</button>' +
                    '<a href="' + photo.url + '" target="_blank" class="btn-preview" title="Ver imagen completa" style="width:22px;height:22px;border-radius:50%;border:1px solid var(--border);background:var(--bg);color:var(--text-muted);font-size:0.7rem;display:inline-flex;align-items:center;justify-content:center;">&#8599;</a>' +
                    '<button type="button" class="btn-del" onclick="deletePhoto(' + photo.id + ')" title="Eliminar">&#10005;</button>' +
                '</div>' +
            '</div>' +
            '<input type="text" class="photo-desc-input" placeholder="Descripcion SEO (alt text)..." value="" onchange="saveDescription(' + photo.id + ', this.value)">' +
        '</div>';
    list.appendChild(div);
}

function setPrimary(photoId) {
    var url = '/properties/' + propertyId + '/photos/' + photoId + '/primary';
    fetch(url, { method: 'PATCH', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' } })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.success) return;
        document.querySelectorAll('#photoList .photo-item').forEach(function(t) {
            t.classList.remove('is-primary');
            var badge = t.querySelector('.photo-badge-primary');
            if (badge) badge.remove();
        });
        var el = document.getElementById('photo-' + photoId);
        if (el) {
            el.classList.add('is-primary');
            var top = el.querySelector('.photo-item-top');
            var order = top.querySelector('.photo-item-order');
            if (!top.querySelector('.photo-badge-primary')) {
                var badge = document.createElement('span');
                badge.className = 'photo-badge-primary';
                badge.innerHTML = '&#9733; Portada';
                order.after(badge);
            }
            renumberPhotos();
        }
        window.toast('Imagen de portada actualizada', 'success');
    })
    .catch(function() { window.toast('Error al actualizar portada', 'error'); });
}

function deletePhoto(photoId) {
    if (!confirm('¿Eliminar esta foto?')) return;
    var el = document.getElementById('photo-' + photoId);
    if (!el) return;
    el.classList.add('is-removing');
    fetch('/properties/' + propertyId + '/photos/' + photoId, {
        method: 'DELETE',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' }
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.success) { el.classList.remove('is-removing'); return; }
        setTimeout(function() {
            el.remove();
            updatePhotoCount(data.total);
            renumberPhotos();
            if (data.total === 0) {
                var emptyDiv = document.createElement('div');
                emptyDiv.id = 'photoEmpty';
                emptyDiv.style.cssText = 'text-align:center;padding:1.5rem 0.5rem;color:var(--text-muted);';
                emptyDiv.innerHTML = '<div style="font-size:2rem;opacity:0.3;margin-bottom:0.3rem;">&#127976;</div><p style="font-size:0.82rem;margin:0;">Sin fotos</p>';
                document.getElementById('photoList').after(emptyDiv);
            }
        }, 200);
    })
    .catch(function() { el.classList.remove('is-removing'); });
}

var descTimers = {};
function saveDescription(photoId, value) {
    clearTimeout(descTimers[photoId]);
    descTimers[photoId] = setTimeout(function() {
        fetch('/properties/' + propertyId + '/photos/' + photoId, {
            method: 'PATCH',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' },
            body: JSON.stringify({ description: value })
        });
    }, 600);
}

function updatePhotoCount(total) {
    document.getElementById('photoCountBadge').textContent = total + '/20';
}

function renumberPhotos() {
    document.querySelectorAll('#photoList .photo-item').forEach(function(t, i) {
        var num = t.querySelector('.photo-item-order');
        if (num) num.textContent = i + 1;
    });
}

function saveOrder() {
    var items = document.querySelectorAll('#photoList .photo-item');
    var order = [];
    items.forEach(function(el) { order.push(parseInt(el.dataset.id)); });
    fetch(photoReorderUrl, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' },
        body: JSON.stringify({ order: order })
    });
}

// Drag & drop upload
(function() {
    var drop = document.getElementById('photoDrop');
    if (!drop) return;
    ['dragenter','dragover'].forEach(function(ev) { drop.addEventListener(ev, function(e) { e.preventDefault(); drop.classList.add('dragover'); }); });
    ['dragleave','drop'].forEach(function(ev) { drop.addEventListener(ev, function(e) { e.preventDefault(); drop.classList.remove('dragover'); }); });
    drop.addEventListener('drop', function(e) { uploadPhotos(e.dataTransfer.files); });
})();
updateCurrency();

// Owner search
var ownerSearchTimer;
function searchOwner(q) {
    clearTimeout(ownerSearchTimer);
    var results = document.getElementById('ownerResults');
    if (q.length < 2) { results.classList.remove('visible'); return; }
    ownerSearchTimer = setTimeout(function() {
        fetch('{{ route("api.clients.search") }}?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(clients) {
            if (clients.length === 0) {
                results.innerHTML = '<div class="owner-result" style="color:var(--text-muted); cursor:default;">Sin resultados</div>';
            } else {
                results.innerHTML = clients.map(function(c) {
                    return '<div class="owner-result" onclick="selectOwner(' + c.id + ', \'' + c.name.replace(/'/g, "\\'") + '\')">'
                        + '<span class="owner-result-name">' + c.name + '</span>'
                        + '<span class="owner-result-email">' + (c.email || c.phone || '') + '</span>'
                        + '</div>';
                }).join('');
            }
            results.classList.add('visible');
        });
    }, 300);
}
function selectOwner(id, name) {
    document.getElementById('ownerIdInput').value = id;
    document.getElementById('ownerName').textContent = name;
    document.getElementById('ownerDisplay').style.display = '';
    document.getElementById('ownerSearchWrap').style.display = 'none';
    document.getElementById('ownerResults').classList.remove('visible');
}
function clearOwner() {
    document.getElementById('ownerIdInput').value = '';
    document.getElementById('ownerDisplay').style.display = 'none';
    document.getElementById('ownerSearchWrap').style.display = '';
    document.getElementById('ownerSearchInput').value = '';
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.owner-search-wrap')) {
        document.getElementById('ownerResults').classList.remove('visible');
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script>
// Init SortableJS on photo list
var photoList = document.getElementById('photoList');
if (photoList) {
    new Sortable(photoList, {
        handle: '.photo-drag-handle',
        animation: 150,
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        onEnd: function() {
            renumberPhotos();
            saveOrder();
        }
    });
}

// ─── EasyBroker AJAX ───────────────────────────────────────────────
function ebAction(action) {
    var isPublish = action === 'publish';
    if (!isPublish && !confirm('¿Despublicar esta propiedad de EasyBroker?')) return;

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
        if (data.success) setTimeout(function() { location.reload(); }, 1500);
    })
    .catch(function() {
        window.toast('Error de conexión con el servidor.', 'error');
    });
}
</script>
@endsection
