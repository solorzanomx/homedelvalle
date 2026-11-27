@extends('layouts.app-sidebar')
@section('title', 'Nuevo Cliente')

@section('styles')
<style>
.section-title {
    font-size: 0.9rem; font-weight: 600; color: var(--text);
    margin: 1.5rem 0 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border);
}
.section-title:first-child { margin-top: 0; }
.photo-upload {
    border: 2px dashed var(--border); border-radius: var(--radius);
    padding: 1.5rem; text-align: center; cursor: pointer; transition: border-color 0.2s;
}
.photo-upload:hover { border-color: var(--primary); }
.photo-upload img { max-height: 100px; border-radius: 50%; margin-bottom: 0.5rem; }
.collapsible-section {
    margin-top: 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden;
}
.collapsible-section summary {
    padding: 0.75rem 1rem; cursor: pointer; font-weight: 600; font-size: 0.9rem;
    background: var(--bg); list-style: none; display: flex; align-items: center; justify-content: space-between;
}
.collapsible-section summary::-webkit-details-marker { display: none; }
.collapsible-section summary::after { content: '▾'; color: var(--text-muted); font-size: 0.8rem; }
.collapsible-section[open] summary::after { content: '▴'; }
.collapsible-section summary .hint { font-weight: 400; font-size: 0.78rem; color: var(--text-muted); }
.collapsible-section .collapsible-body { padding: 0 1rem 1rem; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div><h2>Nuevo Cliente</h2></div>
    <a href="{{ route('clients.index') }}" class="btn btn-outline">Volver</a>
</div>

<div class="card" style="max-width:700px;">
    <div class="card-body">
        @if($errors->any())
            <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem;">
                @foreach($errors->all() as $error)
                    <p style="color:var(--danger); font-size:0.82rem; margin:0.15rem 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('clients.store') }}" enctype="multipart/form-data">
            @csrf

            @if(request('from_submission'))
            <div style="background:rgba(102,126,234,0.06); border:1px solid rgba(102,126,234,0.15); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem; font-size:0.82rem;">
                &#128279; Creando cliente desde lead entrante. Los datos fueron pre-llenados.
            </div>
            <input type="hidden" name="initial_notes" value="Convertido desde lead entrante (formulario de contacto). {{ request('utm_source') ? 'Fuente: '.request('utm_source').'.' : '' }} {{ request('utm_medium') ? 'Medio: '.request('utm_medium').'.' : '' }} {{ request('utm_campaign') ? 'Campana: '.request('utm_campaign').'.' : '' }}">
            @endif

            {{-- ══ 1. LO ESENCIAL ══ --}}
            <div class="section-title">Lo esencial</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nombre <span class="required">*</span></label>
                    <input type="text" name="name" class="form-input" value="{{ old('name', request('name')) }}" required>
                    @error('name') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span class="required">*</span></label>
                    <input type="email" name="email" class="form-input" value="{{ old('email', request('email')) }}" required>
                    @error('email') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Telefono</label>
                    <input type="tel" name="phone" class="form-input" value="{{ old('phone', request('phone')) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp</label>
                    <input type="tel" name="whatsapp" class="form-input" value="{{ old('whatsapp') }}" placeholder="55 1234 5678">
                </div>
                <div class="form-group">
                    <label class="form-label">Ciudad</label>
                    <input type="text" name="city" class="form-input" value="{{ old('city') }}">
                </div>
            </div>

            {{-- ══ 2. QUÉ ESTÁ BUSCANDO ══ --}}
            <div class="section-title">Qué busca o qué ofrece</div>
            <div class="form-group">
                <label class="form-label">Tipo de Interes</label>
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    @foreach(['compra'=>'Compra', 'venta'=>'Venta', 'renta_propietario'=>'Renta (Propietario)', 'renta_inquilino'=>'Renta (Inquilino)'] as $val => $label)
                    <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.88rem; cursor:pointer;">
                        <input type="checkbox" name="interest_types[]" value="{{ $val }}" {{ in_array($val, old('interest_types', [])) ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.88rem; cursor:pointer;">
                    <input type="checkbox" name="is_investor" value="1" {{ old('is_investor') ? 'checked' : '' }}>
                    Es inversionista (prevalece sobre lo anterior para clasificarlo)
                </label>
            </div>

            {{-- ══ 2b. SU INMUEBLE — solo propietario/representante (venta o renta propietario), 2026-11-27.
                 Liga el cliente a la propiedad (properties.client_id + owner_relation) o la da de alta en captación.
                 Ver docs/funcionalidades/cliente-propietario-y-mapa.md ══ --}}
            <div class="type-section" data-types="venta,renta_propietario">
            <div class="section-title">Su inmueble</div>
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
                <label class="form-label">Inmueble</label>
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    @foreach(['' => 'Después', 'existing' => 'Ya está en el CRM', 'new' => 'Darlo de alta ahora'] as $val => $label)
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

            {{-- ══ 3. PREFERENCIAS DE BÚSQUEDA — solo aplica a quien busca (compra/renta inquilino) ══ --}}
            <div class="type-section" data-types="compra,renta_inquilino">
            <div class="section-title">Preferencias de Busqueda</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Tipo de Propiedad</label>
                    <select name="property_type" class="form-select">
                        <option value="">Sin preferencia</option>
                        @foreach(['house'=>'Casa','apartment'=>'Departamento','condo'=>'Condominio','land'=>'Terreno'] as $val => $label)
                            <option value="{{ $val }}" {{ old('property_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Urgencia de Busqueda</label>
                    <select name="search_urgency" class="form-select">
                        <option value="">Sin definir</option>
                        @foreach(['inmediata'=>'Inmediata', '1_3_meses'=>'1-3 meses', '3_6_meses'=>'3-6 meses', 'sin_prisa'=>'Sin prisa'] as $val => $label)
                            <option value="{{ $val }}" {{ old('search_urgency') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto Minimo</label>
                    <input type="number" name="budget_min" class="form-input" value="{{ old('budget_min') }}" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto Maximo</label>
                    <input type="number" name="budget_max" class="form-input" value="{{ old('budget_max') }}" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">Propiedad de interés</label>
                    <select name="property_of_interest_id" class="form-select">
                        <option value="">— Sin propiedad específica —</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}" {{ old('property_of_interest_id') == $property->id ? 'selected' : '' }}>
                                {{ $property->title ?? $property->address }}{{ $property->colony ? ' — '.$property->colony : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">De qué propiedad se trata — se guarda como trato para que aparezca en su pestaña "Propiedades".</div>
                </div>
            </div>
            </div>

            {{-- ══ 4. CLASIFICACIÓN Y ASIGNACIÓN ══ --}}
            <div class="section-title">Clasificacion y Asignacion</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Temperatura del Lead</label>
                    <div style="display:flex; gap:0.75rem;">
                        @foreach(['frio'=>'Frio', 'tibio'=>'Tibio', 'caliente'=>'Caliente'] as $val => $label)
                        @php $tempColors = ['frio'=>'#94a3b8', 'tibio'=>'#f59e0b', 'caliente'=>'#ef4444']; @endphp
                        <label style="display:flex; align-items:center; gap:0.35rem; font-size:0.85rem; cursor:pointer; padding:0.35rem 0.7rem; border-radius:20px; border:1px solid var(--border); {{ old('lead_temperature') === $val ? 'background:'.$tempColors[$val].'; color:#fff; border-color:'.$tempColors[$val] : '' }}">
                            <input type="radio" name="lead_temperature" value="{{ $val }}" {{ old('lead_temperature') === $val ? 'checked' : '' }} style="display:none;" onchange="updateTempRadios()">
                            <span style="width:8px; height:8px; border-radius:50%; background:{{ $tempColors[$val] }}; flex-shrink:0;"></span>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Prioridad</label>
                    <select name="priority" class="form-select">
                        <option value="">Sin definir</option>
                        @foreach(['alta'=>'Alta', 'media'=>'Media', 'baja'=>'Baja'] as $val => $label)
                            <option value="{{ $val }}" {{ old('priority') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Asignado a</label>
                    <div style="padding:0.55rem 0.8rem; background:var(--bg); border-radius:var(--radius); font-size:0.88rem; color:var(--text);">
                        {{ Auth::user()->name }} {{ Auth::user()->last_name ?? '' }}
                    </div>
                    <input type="hidden" name="assigned_user_id" value="{{ Auth::id() }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Broker (opcional)</label>
                    <select name="broker_id" class="form-select">
                        <option value="">Sin asignar</option>
                        @foreach($brokers as $broker)
                            <option value="{{ $broker->id }}" {{ old('broker_id') == $broker->id ? 'selected' : '' }}>{{ $broker->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="section-title">Notas Iniciales</div>
            <div class="form-group">
                <textarea name="initial_notes" class="form-textarea" rows="3" placeholder="Contexto, necesidades especificas, observaciones...">{{ old('initial_notes') }}</textarea>
            </div>

            {{-- ══ 5. DATOS LEGALES — colapsado, se llena cuando el trato avanza ══ --}}
            <details class="collapsible-section">
                <summary>Datos Legales <span class="hint">(para generar contratos — opcional por ahora)</span></summary>
                <div class="collapsible-body">
                    @include('clients._legal_fields', ['client' => null])
                </div>
            </details>

            {{-- ══ 6. CALIFICACIÓN FINANCIERA — colapsado, e internamente dividido:
                 Ingresos aplica a compra/renta inquilino, Financiamiento solo a compra
                 (un inquilino no tramita crédito hipotecario) ══ --}}
            <div class="type-section" data-types="compra,renta_inquilino">
            <details class="collapsible-section">
                <summary>Calificacion Financiera <span class="hint">(comprador/arrendatario — opcional por ahora)</span></summary>
                <div class="collapsible-body">
                    <div class="type-section" data-types="compra,renta_inquilino">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Tipo de Ingreso</label>
                            <select name="income_type" class="form-select">
                                <option value="">Sin definir</option>
                                @foreach(['nomina'=>'Nomina', 'independiente'=>'Independiente', 'negocio_propio'=>'Negocio propio', 'pension'=>'Pension', 'otro'=>'Otro'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('income_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Monto de Ingreso Mensual</label>
                            <input type="number" name="income_amount" class="form-input" value="{{ old('income_amount') }}" min="0" step="0.01">
                        </div>
                    </div>
                    </div>
                    <div class="type-section" data-types="compra">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Tipo de Financiamiento</label>
                            <select name="financing_type" class="form-select" id="financingTypeSelect" onchange="toggleFinancingFields(this.value)">
                                <option value="">Sin definir</option>
                                @foreach(['contado'=>'Contado', 'credito_bancario'=>'Credito bancario', 'infonavit'=>'Infonavit', 'fovissste'=>'Fovissste', 'mixto'=>'Mixto'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('financing_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="financingFieldsSection" class="form-grid" style="display:{{ in_array(old('financing_type'), ['credito_bancario','infonavit','fovissste','mixto']) ? 'grid' : 'none' }};">
                        <div class="form-group">
                            <label class="form-label">Monto Preautorizado</label>
                            <input type="number" name="financing_preauth_amount" class="form-input" value="{{ old('financing_preauth_amount') }}" min="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label class="form-label">NSS</label>
                            <input type="text" name="nss" class="form-input" value="{{ old('nss') }}" maxlength="20">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Saldo Infonavit</label>
                            <input type="number" name="infonavit_balance" class="form-input" value="{{ old('infonavit_balance') }}" min="0" step="0.01">
                        </div>
                    </div>
                    </div>
                </div>
            </details>
            </div>

            <div class="section-title">Origen del Lead</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Canal de Origen</label>
                    <select name="marketing_channel_id" class="form-select" id="channelSelect" onchange="filterCampaigns(this.value)">
                        <option value="">Sin especificar</option>
                        @foreach($channels as $channel)
                            <option value="{{ $channel->id }}" {{ old('marketing_channel_id') == $channel->id ? 'selected' : '' }}>{{ $channel->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Campana</label>
                    <select name="marketing_campaign_id" class="form-select" id="campaignSelect">
                        <option value="">Sin especificar</option>
                        @foreach($campaigns as $campaign)
                            <option value="{{ $campaign->id }}" data-channel="{{ $campaign->marketing_channel_id }}" {{ old('marketing_campaign_id') == $campaign->id ? 'selected' : '' }}>{{ $campaign->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Costo de Adquisicion</label>
                    <input type="number" name="acquisition_cost" class="form-input" value="{{ old('acquisition_cost') }}" min="0" step="0.01" placeholder="0.00">
                </div>
            </div>

            <div class="section-title">Foto</div>
            <div class="form-group">
                <div class="photo-upload" onclick="document.getElementById('photoInput').click()">
                    <input type="file" id="photoInput" name="photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">
                    <div id="photoPreview">
                        <p class="text-muted" style="margin:0;">Haz clic para seleccionar una foto</p>
                        <p class="form-hint">JPG, PNG, GIF, WebP (max 5MB)</p>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('clients.index') }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear Cliente</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').innerHTML = '<img src="' + e.target.result + '" style="max-height:100px; border-radius:50%;"><p class="form-hint" style="margin-top:0.5rem;">' + input.files[0].name + '</p>';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
function filterCampaigns(channelId) {
    var options = document.querySelectorAll('#campaignSelect option[data-channel]');
    options.forEach(function(opt) {
        opt.style.display = (!channelId || opt.dataset.channel === channelId) ? '' : 'none';
        if (opt.style.display === 'none' && opt.selected) opt.selected = false;
    });
}
function updateTempRadios() {
    var colors = {frio:'#94a3b8', tibio:'#f59e0b', caliente:'#ef4444'};
    document.querySelectorAll('input[name="lead_temperature"]').forEach(function(r) {
        var lbl = r.closest('label');
        if (r.checked) {
            lbl.style.background = colors[r.value]; lbl.style.color = '#fff'; lbl.style.borderColor = colors[r.value];
        } else {
            lbl.style.background = ''; lbl.style.color = ''; lbl.style.borderColor = '';
        }
    });
}
function toggleOwnerProperty() {
    var m = (document.querySelector('input[name="owner_property_mode"]:checked') || {}).value || '';
    document.getElementById('ownerPropExisting').style.display = m === 'existing' ? '' : 'none';
    document.getElementById('ownerPropNew').style.display = m === 'new' ? '' : 'none';
}
document.addEventListener('DOMContentLoaded', toggleOwnerProperty);
function toggleFinancingFields(val) {
    var show = ['credito_bancario', 'infonavit', 'fovissste', 'mixto'].includes(val);
    document.getElementById('financingFieldsSection').style.display = show ? 'grid' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    var ch = document.getElementById('channelSelect');
    if (ch && ch.value) filterCampaigns(ch.value);
});
</script>
@endsection
