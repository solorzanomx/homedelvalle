{{-- Ubicación (2026-12-03): la colonia sale del catálogo (Maps la autollena) y `colony` se iguala a ella al guardar;
     ciudad por default Ciudad de México. Antes: colonia escrita a mano + catálogo aparte, ejemplos de Guadalajara. --}}
@php $pv = fn ($k, $d = null) => old($k, isset($property) ? $property->{$k} : $d); @endphp
<div class="section-label" style="margin-top:1.25rem;">Ubicación</div>
@include('properties._maps-link', ['mlPrefix' => '', 'mlUrl' => $pv('google_maps_url'), 'mlLat' => $pv('latitude'), 'mlLng' => $pv('longitude')])
<div class="form-grid">
    <div class="form-group" style="grid-column: span 2;">
        <label class="form-label">Calle y número</label>
        <input type="text" name="address" class="form-input" value="{{ $pv('address') }}" placeholder="Ej. Pilares 1020">
    </div>
    <div class="form-group">
        <label class="form-label">Interior</label>
        <input type="text" name="interior_number" class="form-input" value="{{ $pv('interior_number') }}" placeholder="Ej. 302">
    </div>
    <div class="form-group">
        <label class="form-label">Colonia</label>
        <select name="market_colonia_id" class="form-select">
            <option value="">— Elige la colonia —</option>
            @foreach($colonias ?? [] as $zona => $cols)
                <optgroup label="{{ $zona }}">
                    @foreach($cols as $col)<option value="{{ $col->id }}" @selected($pv('market_colonia_id') == $col->id)>{{ $col->name }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Otra colonia <span style="font-weight:400;color:var(--text-muted)">(si no está en la lista)</span></label>
        <input type="text" name="colony" class="form-input" value="{{ $pv('market_colonia_id') ? '' : $pv('colony') }}" placeholder="Fuera de Benito Juárez">
    </div>
    <div class="form-group">
        <label class="form-label">Ciudad</label>
        <input type="text" name="city" class="form-input" value="{{ $pv('city', 'Ciudad de México') ?: 'Ciudad de México' }}">
    </div>
    <div class="form-group">
        <label class="form-label">Código postal</label>
        <input type="text" name="zipcode" class="form-input" value="{{ $pv('zipcode') }}" maxlength="10" placeholder="03100">
    </div>
</div>
