{{-- ══ SU INMUEBLE — propietario/representante (venta o renta propietario). Alta (2026-11-27) y EDITAR
     (2026-11-28: antes solo existía en el alta y en editar no aparecía). Liga el cliente a la propiedad
     (properties.client_id + owner_relation) o la da de alta en captación.
     Ver docs/funcionalidades/cliente-propietario-y-mapa.md
     $propertiesSinDueno: propiedades sin dueño; $owned: las que ya son del cliente (vacío en el alta). ══ --}}
{{-- Si ya tiene inmuebles, la sección se ve siempre (aunque no tenga marcado Venta/Renta). --}}
<div @class(['type-section' => $owned->isEmpty()]) data-types="venta,renta_propietario">
            <div class="section-title">Su inmueble</div>
            @if($owned->isNotEmpty())
            <div class="form-group">
                <label class="form-label">Inmuebles de este cliente</label>
                @foreach($owned as $op)
                    <div style="display:flex; justify-content:space-between; gap:.75rem; align-items:center; padding:.55rem .75rem; border:1px solid var(--border); border-radius:8px; margin-bottom:.4rem; font-size:.86rem;">
                        <span>
                            <strong>{{ $op->address ?: $op->title }}</strong>{{ $op->colony ? ' — ' . $op->colony : '' }}
                            <span style="color:var(--text-muted); font-size:.78rem;"> · {{ \App\Models\Property::OWNER_RELATIONS[$op->owner_relation ?? 'propietario'] ?? 'Propietario' }} · {{ \App\Support\ClienteResumen::estadoInmueble($op->status)[0] }}</span>
                        </span>
                        <a href="{{ route('properties.show', $op) }}" style="font-size:.8rem; font-weight:600; color:var(--primary); white-space:nowrap;">Ver propiedad</a>
                    </div>
                @endforeach
                <div class="form-hint">Para quitarle un inmueble o cambiar si es propietario/representante, hazlo desde la propiedad (Editar → Propietario).</div>
            </div>
            @endif
            <div class="form-group">
                <label class="form-label">¿Qué es del inmueble?</label>
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    @foreach(\App\Models\Property::OWNER_RELATIONS as $val => $label)
                    <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.88rem; cursor:pointer;">
                        <input type="radio" name="owner_relation" value="{{ $val }}" {{ old('owner_relation', 'propietario') === $val ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
                <div class="form-hint">Representante: apoderado, familiar o administrador que trata por el dueño. Para firmar la exclusiva necesitará poder notarial.</div>
            </div>
            <div class="form-group">
                <label class="form-label">{{ $owned->isNotEmpty() ? 'Agregar otro inmueble' : 'Inmueble' }}</label>
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    @foreach(['' => ($owned->isNotEmpty() ? 'No agregar' : 'Después'), 'existing' => 'Ya está en el CRM', 'new' => 'Darlo de alta ahora'] as $val => $label)
                    <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.88rem; cursor:pointer;">
                        <input type="radio" name="owner_property_mode" value="{{ $val }}" {{ old('owner_property_mode', '') === $val ? 'checked' : '' }} onchange="toggleOwnerProperty()">
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>
            <div id="ownerPropExisting" class="form-group" style="display:none;">
                <select name="owner_property_id" class="form-select">
                    <option value="">— Elige la propiedad —</option>
                    @foreach($propertiesSinDueno as $p)
                        <option value="{{ $p->id }}" {{ old('owner_property_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->address ?: $p->title }}{{ $p->colony ? ' — '.$p->colony : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-hint">Solo aparecen propiedades que todavía no tienen dueño asignado.</div>
            </div>
            <div id="ownerPropNew" style="display:none;">
                @include('properties._maps-link', ['mlPrefix' => 'np_', 'mlUrl' => old('np_google_maps_url'), 'mlLat' => old('np_latitude'), 'mlLng' => old('np_longitude')])
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Dirección <span class="required">*</span></label>
                        <input type="text" name="np_address" class="form-input" value="{{ old('np_address') }}" placeholder="Calle y número">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Colonia</label>
                        <input type="text" name="np_colony" class="form-input" value="{{ old('np_colony') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">C.P.</label>
                        <input type="text" name="np_zipcode" class="form-input" value="{{ old('np_zipcode') }}" maxlength="10">
                    </div>
                    <input type="hidden" name="np_city" value="{{ old('np_city', 'CDMX') }}">
                    <input type="hidden" name="np_market_colonia_id" value="{{ old('np_market_colonia_id') }}">
                    <div class="form-group">
                        <label class="form-label">Tipo</label>
                        <select name="np_property_type" class="form-select">
                            @foreach(\App\Models\Property::PROPERTY_TYPES as $val => $label)
                                <option value="{{ $val }}" {{ old('np_property_type', 'House') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Operación</label>
                        <select name="np_operation_type" class="form-select">
                            <option value="">Según el interés (venta / renta)</option>
                            @foreach(\App\Models\Property::OPERATION_TYPES as $val => $label)
                                <option value="{{ $val }}" {{ old('np_operation_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio que pide (opcional)</label>
                        <input type="number" name="np_price" class="form-input" value="{{ old('np_price') }}" min="0" step="1000">
                    </div>
                </div>
                <div class="form-hint">Se crea "En captación" (no sale en el sitio). Fotos, medidas y lo demás se completan en la ficha de la propiedad.</div>
            </div>
            </div>

<script>
function toggleOwnerProperty() {
    var m = (document.querySelector('input[name="owner_property_mode"]:checked') || {}).value || '';
    document.getElementById('ownerPropExisting').style.display = m === 'existing' ? '' : 'none';
    document.getElementById('ownerPropNew').style.display = m === 'new' ? '' : 'none';
}
document.addEventListener('DOMContentLoaded', toggleOwnerProperty);
</script>
