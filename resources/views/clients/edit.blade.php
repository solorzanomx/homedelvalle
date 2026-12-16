@extends('layouts.app-sidebar')
@section('title', 'Editar Cliente')

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una (anidarla descartaba
     la primera regla). Edición por bloques: docs/funcionalidades/ficha-cliente-resumen.md (Fase 4) --}}
.section-title {
    font-size: 0.9rem; font-weight: 600; color: var(--text);
    margin: 1.5rem 0 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border);
}
.section-title:first-child { margin-top: 0; }
.section-title .hint { font-weight: 400; font-size: 0.78rem; color: var(--text-muted); }
.photo-upload {
    border: 2px dashed var(--border); border-radius: var(--radius);
    padding: 1.5rem; text-align: center; cursor: pointer; transition: border-color 0.2s;
}
.photo-upload:hover { border-color: var(--primary); }
.photo-upload img { max-height: 100px; border-radius: 50%; margin-bottom: 0.5rem; }
.meta-info { font-size: 0.78rem; color: var(--text-muted); padding: 0.75rem 0 0; margin-top: 1.25rem; }
.collapsible-section { margin-top: 1rem; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
.collapsible-section summary {
    padding: 0.75rem 1rem; cursor: pointer; font-weight: 600; font-size: 0.9rem; gap: .75rem;
    background: var(--bg); list-style: none; display: flex; align-items: center; justify-content: space-between;
}
.collapsible-section summary::-webkit-details-marker { display: none; }
.collapsible-section summary::after { content: '▾'; color: var(--text-muted); font-size: 0.8rem; }
.collapsible-section[open] summary::after { content: '▴'; }
.collapsible-section summary .hint { font-weight: 400; font-size: 0.78rem; color: var(--text-muted); flex: 1; }
.collapsible-section .collapsible-body { padding: 0 1rem 1rem; }
.sum-badge { font-size: .7rem; font-weight: 700; padding: 2px 9px; border-radius: 12px; }
.edit-actions {
    position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: flex-end; gap: .5rem;
    margin: 1.25rem -1.25rem -1.25rem; padding: .85rem 1.25rem; background: var(--card); border-top: 1px solid var(--border);
}
@endsection

@section('content')
@php
    // Bloques que arrancan abiertos: los que tienen un error de validación, o el que pidió la liga (?seccion=).
    $camposLegales = ['is_company','company_name','first_name','last_name_paterno','last_name_materno','birth_date','birth_state','gender','nationality','marital_status','occupation','id_type','id_number','id_expiry','address_street','address_colony','address_municipality','address_state','address_zip','marital_regime','spouse_name','spouse_curp','bank_clabe','bank_name','curp','rfc'];
    $camposFinancieros = ['income_type','income_amount','financing_type','financing_preauth_amount','nss','infonavit_balance'];
    $camposOrigen = ['marketing_channel_id','marketing_campaign_id','acquisition_cost'];
    $seccion = request('seccion');
    $abrirLegales = $seccion === 'legales' || $errors->hasAny($camposLegales);
    $abrirFinanzas = $seccion === 'finanzas' || $errors->hasAny($camposFinancieros);
    $abrirOrigen = $errors->hasAny($camposOrigen);
    $lc = $client->legal_completeness;
    $financing = old('financing_type', $client->financing_type);
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Editar Cliente</div>
            <div class="ui-franja-sub">{{ $client->name }}</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('clients.show', $client) }}" class="btn btn-outline">&#8592; Ver Perfil</a></div>
    </div>
</div>

<div class="card" style="max-width:780px;">
    <div class="card-body">
        @if($errors->any())
            <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem;">
                @foreach($errors->all() as $error)
                    <p style="color:var(--danger); font-size:0.82rem; margin:0.15rem 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('clients.update', $client) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            {{-- ══ 1. LO ESENCIAL ══ --}}
            <div class="section-title">Lo esencial</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nombre <span class="required">*</span></label>
                    <input type="text" name="name" class="form-input" value="{{ old('name', $client->name) }}" required>
                    @error('name') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span class="required">*</span></label>
                    <input type="email" name="email" class="form-input" value="{{ old('email', $client->email) }}" required>
                    @error('email') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Teléfono</label>
                    <input type="tel" name="phone" class="form-input" value="{{ old('phone', $client->phone) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp <span class="form-hint" style="display:inline;">(si es otro número)</span></label>
                    <input type="tel" name="whatsapp" class="form-input" value="{{ old('whatsapp', $client->whatsapp) }}" placeholder="55 1234 5678">
                </div>
                <div class="form-group">
                    <label class="form-label">Ciudad</label>
                    <input type="text" name="city" class="form-input" value="{{ old('city', $client->city) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="address" class="form-input" value="{{ old('address', $client->address) }}">
                </div>
            </div>

            {{-- ══ 2. QUÉ BUSCA O QUÉ OFRECE — decide qué bloques se muestran abajo ══ --}}
            <div class="section-title">Qué busca o qué ofrece <span class="hint">— lo de abajo se ajusta a lo que marques</span></div>
            <div class="form-group">
                @php $clientInterests = old('interest_types', $client->interest_types ?? []); @endphp
                <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                    @foreach(['compra'=>'Compra', 'venta'=>'Venta', 'renta_propietario'=>'Renta (Propietario)', 'renta_inquilino'=>'Renta (Inquilino)'] as $val => $label)
                    <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.88rem; cursor:pointer;">
                        <input type="checkbox" name="interest_types[]" value="{{ $val }}" {{ in_array($val, $clientInterests) ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- Dueño o representante: su inmueble --}}
            @include('clients._su_inmueble', ['propertiesSinDueno' => $propertiesSinDueno, 'owned' => $owned])

            {{-- Comprador / inquilino: qué busca --}}
            <div class="type-section" data-types="compra,renta_inquilino">
            <div class="section-title">Qué busca</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Tipo de propiedad</label>
                    <select name="property_type" class="form-select">
                        <option value="">Sin preferencia</option>
                        @php $pt = \App\Support\ClienteResumen::TIPO_INMUEBLE[mb_strtolower((string) old('property_type', $client->property_type))] ?? null; @endphp
                        @foreach(['house'=>'Casa','apartment'=>'Departamento','condo'=>'Condominio','land'=>'Terreno'] as $val => $label)
                            <option value="{{ $val }}" {{ $pt === $label ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Urgencia</label>
                    <select name="search_urgency" class="form-select">
                        <option value="">Sin definir</option>
                        @foreach(\App\Support\ClienteResumen::URGENCIA as $val => $label)
                            <option value="{{ $val }}" {{ old('search_urgency', $client->search_urgency) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto mínimo</label>
                    <input type="number" name="budget_min" class="form-input" value="{{ old('budget_min', $client->budget_min) }}" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto máximo</label>
                    <input type="number" name="budget_max" class="form-input" value="{{ old('budget_max', $client->budget_max) }}" min="0" step="0.01">
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Propiedad de interés</label>
                    <select name="property_of_interest_id" class="form-select">
                        <option value="">— Sin propiedad específica —</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}" {{ old('property_of_interest_id', $currentPropertyOfInterestId) == $property->id ? 'selected' : '' }}>
                                {{ $property->title ?? $property->address }}{{ $property->colony ? ' — '.$property->colony : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Se guarda como trato para que aparezca en su pestaña "Propiedades".</div>
                </div>
            </div>
            </div>

            {{-- ══ 3. SEGUIMIENTO ══ --}}
            <div class="section-title">Seguimiento</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Asignado a</label>
                    <select name="assigned_user_id" class="form-select">
                        @foreach($agents as $agent)
                            <option value="{{ $agent->id }}" {{ old('assigned_user_id', $client->assigned_user_id ?? Auth::id()) == $agent->id ? 'selected' : '' }}>{{ $agent->name }} {{ $agent->last_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Prioridad</label>
                    <select name="priority" class="form-select">
                        <option value="">Sin definir</option>
                        @foreach(['alta'=>'Alta', 'media'=>'Media', 'baja'=>'Baja'] as $val => $label)
                            <option value="{{ $val }}" {{ old('priority', $client->priority) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Temperatura</label>
                    @php $currentTemp = old('lead_temperature', $client->lead_temperature); $tempColors = ['frio'=>'#94a3b8', 'tibio'=>'#f59e0b', 'caliente'=>'#ef4444']; @endphp
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        @foreach(['frio'=>'Frío', 'tibio'=>'Tibio', 'caliente'=>'Caliente'] as $val => $label)
                        <label style="display:flex; align-items:center; gap:0.35rem; font-size:0.85rem; cursor:pointer; padding:0.35rem 0.7rem; border-radius:20px; border:1px solid var(--border); {{ $currentTemp === $val ? 'background:'.$tempColors[$val].'; color:#fff; border-color:'.$tempColors[$val] : '' }}">
                            <input type="radio" name="lead_temperature" value="{{ $val }}" {{ $currentTemp === $val ? 'checked' : '' }} style="display:none;" onchange="updateTempRadios()">
                            <span style="width:8px; height:8px; border-radius:50%; background:{{ $tempColors[$val] }}; flex-shrink:0;"></span>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
                @if($brokers->count() || $client->broker_id)
                <div class="form-group">
                    <label class="form-label">Broker externo (opcional)</label>
                    <select name="broker_id" class="form-select">
                        <option value="">Sin asignar</option>
                        @foreach($brokers as $broker)
                            <option value="{{ $broker->id }}" {{ old('broker_id', $client->broker_id) == $broker->id ? 'selected' : '' }}>{{ $broker->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="form-group full-width">
                    <label class="form-label">Notas</label>
                    <textarea name="initial_notes" class="form-textarea" rows="3" placeholder="Contexto, necesidades específicas, observaciones...">{{ old('initial_notes', $client->initial_notes) }}</textarea>
                </div>
            </div>

            {{-- ══ 4. DATOS LEGALES — plegado: se llenan cuando el trato llega a contrato ══ --}}
            <details class="collapsible-section" id="legales" @if($abrirLegales) open @endif>
                <summary>
                    Datos legales
                    <span class="hint">para contratos y documentos — se llenan cuando el trato avanza</span>
                    <span class="sum-badge" style="background:{{ $lc >= 80 ? '#dcfce7' : ($lc >= 40 ? '#fef9c3' : '#fee2e2') }};color:{{ $lc >= 80 ? '#166534' : ($lc >= 40 ? '#92400e' : '#991b1b') }};">{{ $lc }}%</span>
                </summary>
                <div class="collapsible-body">
                    @include('clients._legal_fields', ['client' => $client])
                </div>
            </details>

            {{-- ══ 5. CALIFICACIÓN FINANCIERA — comprador/inquilino (antes solo en el alta) ══ --}}
            <div class="type-section" data-types="compra,renta_inquilino">
            <details class="collapsible-section" @if($abrirFinanzas) open @endif>
                <summary>Calificación financiera <span class="hint">ingresos y crédito</span></summary>
                <div class="collapsible-body">
                    <div class="form-grid" style="margin-top:.75rem;">
                        <div class="form-group">
                            <label class="form-label">Tipo de ingreso</label>
                            <select name="income_type" class="form-select">
                                <option value="">Sin definir</option>
                                @foreach(['nomina'=>'Nómina', 'independiente'=>'Independiente', 'negocio_propio'=>'Negocio propio', 'pension'=>'Pensión', 'otro'=>'Otro'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('income_type', $client->income_type) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ingreso mensual</label>
                            <input type="number" name="income_amount" class="form-input" value="{{ old('income_amount', $client->income_amount) }}" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="type-section" data-types="compra">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Cómo va a pagar</label>
                            <select name="financing_type" class="form-select" onchange="toggleFinancingFields(this.value)">
                                <option value="">Sin definir</option>
                                @foreach(['contado'=>'Contado', 'credito_bancario'=>'Crédito bancario', 'infonavit'=>'Infonavit', 'fovissste'=>'Fovissste', 'mixto'=>'Mixto'] as $val => $label)
                                    <option value="{{ $val }}" {{ $financing === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="financingFieldsSection" class="form-grid" style="display:{{ in_array($financing, ['credito_bancario','infonavit','fovissste','mixto'], true) ? 'grid' : 'none' }};">
                        <div class="form-group">
                            <label class="form-label">Monto preautorizado</label>
                            <input type="number" name="financing_preauth_amount" class="form-input" value="{{ old('financing_preauth_amount', $client->financing_preauth_amount) }}" min="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label class="form-label">NSS</label>
                            <input type="text" name="nss" class="form-input" value="{{ old('nss', $client->nss) }}" maxlength="20">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Saldo Infonavit</label>
                            <input type="number" name="infonavit_balance" class="form-input" value="{{ old('infonavit_balance', $client->infonavit_balance) }}" min="0" step="0.01">
                        </div>
                    </div>
                    </div>
                </div>
            </details>
            </div>

            {{-- ══ 6. ORIGEN DEL LEAD ══ --}}
            <details class="collapsible-section" @if($abrirOrigen) open @endif>
                <summary>Origen del lead <span class="hint">{{ $client->marketingChannel?->name ?? 'canal, campaña y costo' }}</span></summary>
                <div class="collapsible-body">
                    <div class="form-grid" style="margin-top:.75rem;">
                        <div class="form-group">
                            <label class="form-label">Canal de origen</label>
                            <select name="marketing_channel_id" class="form-select" id="channelSelect" onchange="filterCampaigns(this.value)">
                                <option value="">Sin especificar</option>
                                @foreach($channels as $channel)
                                    <option value="{{ $channel->id }}" {{ old('marketing_channel_id', $client->marketing_channel_id) == $channel->id ? 'selected' : '' }}>{{ $channel->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Campaña</label>
                            <select name="marketing_campaign_id" class="form-select" id="campaignSelect">
                                <option value="">Sin especificar</option>
                                @foreach($campaigns as $campaign)
                                    <option value="{{ $campaign->id }}" data-channel="{{ $campaign->marketing_channel_id }}" {{ old('marketing_campaign_id', $client->marketing_campaign_id) == $campaign->id ? 'selected' : '' }}>{{ $campaign->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Costo de adquisición</label>
                            <input type="number" name="acquisition_cost" class="form-input" value="{{ old('acquisition_cost', $client->acquisition_cost) }}" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                </div>
            </details>

            {{-- ══ 7. FOTO ══ --}}
            <details class="collapsible-section" @if($errors->has('photo')) open @endif>
                <summary>Foto <span class="hint">{{ $client->photo ? 'tiene foto' : 'sin foto' }}</span></summary>
                <div class="collapsible-body">
                    <div class="photo-upload" style="margin-top:.75rem;" onclick="document.getElementById('photoInput').click()">
                        <input type="file" id="photoInput" name="photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">
                        <div id="photoPreview">
                            @if($client->photo)
                                <img src="{{ asset('storage/' . $client->photo) }}" style="max-height:100px; border-radius:50%;">
                                <p class="form-hint">{{ basename($client->photo) }} — clic para cambiar</p>
                            @else
                                <p class="text-muted" style="margin:0;">Haz clic para seleccionar una foto</p>
                                <p class="form-hint">JPG, PNG, GIF, WebP (máx. 5 MB)</p>
                            @endif
                        </div>
                    </div>
                </div>
            </details>

            <div class="meta-info">
                Creado: {{ $client->created_at->format('d/m/Y H:i') }} &middot;
                Actualizado: {{ $client->updated_at->format('d/m/Y H:i') }}
            </div>

            <div class="edit-actions">
                <a href="{{ route('clients.show', $client) }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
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
function toggleFinancingFields(val) {
    var show = ['credito_bancario', 'infonavit', 'fovissste', 'mixto'].includes(val);
    document.getElementById('financingFieldsSection').style.display = show ? 'grid' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    var ch = document.getElementById('channelSelect');
    if (ch && ch.value) filterCampaigns(ch.value);
    // Un bloque plegado con un campo inválido (validación del navegador) se abre solo.
    document.querySelector('form').addEventListener('invalid', function (e) {
        var d = e.target.closest('details'); if (d) d.open = true;
    }, true);
});
</script>
@endsection
