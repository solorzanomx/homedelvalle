{{-- Datos del inmueble que la Opinión de Valor, el anuncio y la estrategia necesitan (2026-12-03, "capturar una vez":
     docs/funcionalidades/propiedades-captura.md). Mismas opciones que la valuación; la valuación se prellena de aquí. --}}
@php
    $pv = fn ($k, $d = null) => old($k, isset($property) ? $property->{$k} : $d);
    $sn = fn ($k) => ($x = $pv($k)) === null || $x === '' ? '' : ((int) (bool) $x);
@endphp
<div class="section-label" style="margin-top:1.25rem;">Para valuar y anunciar</div>
<p class="form-hint" style="margin:-.2rem 0 .6rem;">Se usan en la Opinión de Valor (ya no se vuelven a capturar), en el anuncio y en la estrategia.</p>
<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap:0.75rem;">
    <div class="form-group">
        <label class="form-label">Piso <span style="font-weight:400;color:var(--text-muted)">(1 = planta baja)</span></label>
        <input type="number" name="floor_number" class="form-input" value="{{ $pv('floor_number') }}" min="1" max="80" placeholder="Ej. 3">
    </div>
    <div class="form-group">
        <label class="form-label">Elevador</label>
        <select name="has_elevator" class="form-select">
            <option value="">—</option><option value="1" @selected($sn('has_elevator') === 1)>Sí</option><option value="0" @selected($sn('has_elevator') === 0)>No</option>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Terraza / roof / jardín privados (m²)</label>
        <input type="number" name="exterior_area" class="form-input" value="{{ $pv('exterior_area') }}" min="0" step="0.01" placeholder="0">
    </div>
    <div class="form-group">
        <label class="form-label">Bodega</label>
        <select name="has_storage" class="form-select">
            <option value="">—</option><option value="1" @selected($sn('has_storage') === 1)>Sí</option><option value="0" @selected($sn('has_storage') === 0)>No</option>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Estado de conservación</label>
        <select name="condition" class="form-select">
            <option value="">—</option>
            @foreach(\App\Models\Property::CONDITIONS as $k => $l)<option value="{{ $k }}" @selected($pv('condition') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Exterior o interior</label>
        <select name="unit_position" class="form-select">
            <option value="">—</option>
            @foreach(\App\Models\Property::UNIT_POSITIONS as $k => $l)<option value="{{ $k }}" @selected($pv('unit_position') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Vista</label>
        <select name="views" class="form-select">
            <option value="">—</option>
            @foreach(\App\Models\Property::VIEWS as $k => $l)<option value="{{ $k }}" @selected($pv('views') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
</div>
