@extends('layouts.app-sidebar')
@section('title', isset($valuation) && $valuation->exists ? 'Editar valuación' : 'Nueva valuación')

@section('content')
@php
    $editing = isset($valuation) && $valuation->exists;
    $prefill = $prefill ?? [];
    // When creating new, use prefill values as defaults (unless old() is present)
    $pColoniaId   = $prefill['input_colonia_id'] ?? null;
    $pType        = $prefill['input_type'] ?? null;
    $pBedrooms    = $prefill['input_bedrooms'] ?? null;
    $pBathrooms   = $prefill['input_bathrooms'] ?? null;
    $pParking     = $prefill['input_parking'] ?? null;
    $pAreaTotal   = $prefill['input_area_total'] ?? null;
    $pAreaPrivada = $prefill['input_area_privada'] ?? null;
    $pAge         = $prefill['input_age'] ?? null;
    // Datos SEDUVI/catastro: de la consulta guardada (editar) o del prellenado (viene de Consulta de predios)
    $seduviConsulta = ($editing ? ($valuation->seduvi_data['consulta'] ?? null) : null) ?? ($seduviPrefill['consulta'] ?? null) ?? [];
@endphp

<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $editing ? 'Editar valuación' : 'Nueva opinión de valor' }}</div>
            <div class="ui-franja-sub">Vinculada a: <strong>{{ $property->title }}</strong></div>
        </div>
        <div class="ui-acciones-franja"><div>
        
        @if($property)
            
        @endif
    </div>
    <a href="{{ route('admin.valuations.index') }}" class="btn btn-outline">← Volver</a></div>
    </div>
</div>

<form method="POST"
      action="{{ $editing ? route('admin.valuations.update', $valuation) : route('admin.valuations.store') }}"
      x-data="{ propType: '{{ old('input_type', $valuation->input_type ?? $pType ?? 'apartment') }}', submitting: false }"
      @submit="submitting = true">
    @csrf
    @if($editing) @method('PUT') @endif

    {{-- Selector de propiedad vinculada --}}
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header"><h3 class="card-title">Inmueble vinculado</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Propiedad del sistema <span style="color:var(--text-muted);font-weight:400;">(opcional)</span></label>
                <select name="property_id" class="form-select"
                        onchange="this.form.querySelector('#prop-link-hint').textContent = this.options[this.selectedIndex].dataset.sub ?? ''">
                    <option value="">— Sin vincular (valuación independiente) —</option>
                    @foreach($properties ?? [] as $prop)
                    <option value="{{ $prop->id }}"
                            data-sub="{{ $prop->address ?? $prop->colony ?? '' }}{{ $prop->owner ? ' · ' . $prop->owner->name : '' }}"
                            {{ old('property_id', $property?->id ?? ($editing ? $valuation->property_id : null)) == $prop->id ? 'selected' : '' }}>
                        {{ $prop->title }}{{ $prop->owner ? ' — ' . $prop->owner->name : '' }}
                    </option>
                    @endforeach
                </select>
                <p id="prop-link-hint" style="font-size:.78rem;color:var(--text-muted);margin-top:.3rem;">
                    {{ $property ? ($property->address ?? $property->colony ?? '') . ($property->owner ? ' · ' . $property->owner->name : '') : '' }}
                </p>
                <p style="font-size:.78rem;color:var(--text-muted);margin-top:.25rem;">
                    Al vincular un inmueble, la valuación aparecerá en su ficha y en el perfil del propietario.
                </p>
            </div>
        </div>
    </div>

    {{-- Errores de validación --}}
    @if($errors->any())
    <div class="alert alert-error" style="margin-bottom:1.25rem;">
        <div>
            <strong>Hay errores en el formulario. Por favor corrígelos antes de guardar:</strong>
            <ul style="margin:.35rem 0 0 1.25rem;font-size:.85rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start;">

        {{-- ══ COLUMNA PRINCIPAL ══ --}}
        <div style="display:flex;flex-direction:column;gap:1.5rem;">

            {{-- Datos oficiales del predio (SEDUVI + catastro) --}}
            <div class="card" id="seduviCard">
                <div class="card-header"><h3 class="card-title">Datos oficiales del predio (SEDUVI + catastro)</h3></div>
                <div class="card-body">
                    <p class="form-hint" style="margin:0 0 .75rem;">Se guardan con la valuación y salen en el PDF. Si lo dejas vacío, se buscan con la dirección del inmueble.</p>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Calle</label>
                            <input type="text" name="seduvi_calle" id="seduviCalle" class="form-input" placeholder="Ej. Eugenia"
                                   value="{{ old('seduvi_calle', $seduviConsulta['calle'] ?? '') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número exterior</label>
                            <input type="text" name="seduvi_numero" id="seduviNumero" class="form-input" placeholder="Ej. 729"
                                   value="{{ old('seduvi_numero', $seduviConsulta['numero'] ?? '') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Depto / interior <span style="color:var(--text-muted);font-weight:400;">(si es depto)</span></label>
                            <input type="text" name="seduvi_interior" id="seduviInterior" class="form-input" placeholder="Ej. 302"
                                   value="{{ old('seduvi_interior', $seduviConsulta['interior'] ?? '') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Colonia <span style="color:var(--text-muted);font-weight:400;">(opcional)</span></label>
                            <input type="text" name="seduvi_colonia" id="seduviColonia" class="form-input" placeholder="Solo si la calle es muy larga"
                                   value="{{ old('seduvi_colonia', $seduviConsulta['colonia'] ?? '') }}">
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline" style="margin-top:.5rem;" onclick="buscarSeduvi()">Buscar en SEDUVI y catastro</button>
                    <div id="seduviResultado" style="margin-top:.85rem;"></div>
                    @if(!$editing && $seduviPrefill && ($seduviPrefill['encontrado'] ?? false))
                    <div style="margin-top:.6rem;font-size:.8rem;color:#047857;">✓ Superficie, antigüedad, colonia y dirección se llenaron con los datos de catastro. Revísalos antes de calcular.</div>
                    @endif
                </div>
            </div>

            {{-- Ubicación y tipo --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Ubicación y tipo</h3></div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label class="form-label">Colonia <span class="required">*</span></label>
                            <select name="input_colonia_id" class="form-select"
                                    onchange="syncColoniaRaw(this)">
                                <option value="">— Seleccionar colonia —</option>
                                @foreach($colonias as $zoneName => $cols)
                                <optgroup label="{{ $zoneName }}">
                                    @foreach($cols as $col)
                                    <option value="{{ $col->id }}"
                                        {{ old('input_colonia_id', $valuation->input_colonia_id ?? $pColoniaId ?? '') == $col->id ? 'selected' : '' }}>
                                        {{ $col->name }}
                                    </option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                                <optgroup label="Otra">
                                    <option value="">Otra (escribir abajo)</option>
                                </optgroup>
                            </select>
                            <div style="margin-top:.4rem;">
                                <input type="text" name="input_colonia_raw" class="form-input"
                                       placeholder="Si no aparece en la lista, escribe la colonia aquí"
                                       value="{{ old('input_colonia_raw', $valuation->input_colonia_raw ?? '') }}"
                                       style="font-size:.83rem;">
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label class="form-label">Dirección del inmueble</label>
                            <input type="text" name="input_address" class="form-input"
                                   placeholder="Ej. Calle Moctezuma 45, Narvarte Poniente"
                                   value="{{ old('input_address', $valuation->input_address ?? $prefill['input_address'] ?? $property?->address ?? '') }}">
                            <div class="form-hint">Se usará para centrar el mapa en el PDF — incluye calle y número</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tipo de inmueble <span class="required">*</span></label>
                            <select name="input_type" class="form-select" x-model="propType">
                                @foreach(['apartment'=>'Departamento','house'=>'Casa','condo_house'=>'Casa en condominio','land'=>'Terreno','office'=>'Oficina'] as $val => $lbl)
                                <option value="{{ $val }}"
                                    {{ old('input_type', $valuation->input_type ?? $pType ?? 'apartment') === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Condición del edificio (solo departamentos) --}}
                        <div class="form-group" x-show="propType === 'apartment'" x-transition>
                            <label class="form-label">Estado del edificio</label>
                            <select name="input_building_condition" class="form-select">
                                <option value="">— No especificado —</option>
                                @foreach(['excellent'=>'Excelente','good'=>'Bueno','fair'=>'Regular','poor'=>'Necesita remodelación'] as $val => $lbl)
                                <option value="{{ $val }}"
                                    {{ old('input_building_condition', $valuation->input_building_condition ?? '') === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                                @endforeach
                            </select>
                            <div class="form-hint">Fachada, áreas comunes, estructura del edificio</div>
                        </div>

                        {{-- Condición de la unidad (siempre visible) --}}
                        <div class="form-group">
                            <label class="form-label">
                                <span x-show="propType === 'apartment'">Estado del departamento</span>
                                <span x-show="propType !== 'apartment'">Estado de conservación</span>
                                <span class="required">*</span>
                            </label>
                            <select name="input_condition" class="form-select">
                                @foreach(['excellent'=>'Excelente / Remodelado','good'=>'Bueno','fair'=>'Regular','poor'=>'Necesita remodelación'] as $val => $lbl)
                                <option value="{{ $val }}"
                                    {{ old('input_condition', $valuation->input_condition ?? 'good') === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                                @endforeach
                            </select>
                            <div class="form-hint" x-show="propType === 'apartment'">Interior del departamento: acabados, instalaciones, estado general</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Superficie y antigüedad --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Superficie y antigüedad</h3></div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">m² totales (terreno) <span class="required">*</span></label>
                            <input type="number" name="input_m2_total" class="form-input"
                                   min="10" max="5000" step="0.5"
                                   value="{{ old('input_m2_total', $valuation->input_m2_total ?? $pAreaTotal ?? '') }}"
                                   placeholder="Ej. 80">
                        </div>
                        <div class="form-group">
                            <label class="form-label">m² de construcción</label>
                            <input type="number" name="input_m2_const" class="form-input"
                                   min="10" max="5000" step="0.5"
                                   value="{{ old('input_m2_const', $valuation->input_m2_const ?? $pAreaPrivada ?? '') }}"
                                   placeholder="Dejar vacío si igual que total">
                            <div class="form-hint">Se usará para el cálculo si se especifica</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">m² de terraza / roof / jardín privados</label>
                            <input type="number" name="input_m2_exterior" class="form-input"
                                   min="0" max="2000" step="0.5"
                                   value="{{ old('input_m2_exterior', $valuation->input_m2_exterior ?? '') }}"
                                   placeholder="Ej. 20">
                            <div class="form-hint">Solo áreas abiertas de uso exclusivo. Se valúan al 50% del m² interior (práctica en CDMX).</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Antigüedad (años) <span class="required">*</span></label>
                            <input type="number" name="input_age_years" class="form-input {{ $errors->has('input_age_years') ? 'border-red-400' : '' }}"
                                   min="0" max="150"
                                   value="{{ old('input_age_years', $valuation->input_age_years ?? $pAge ?? '') }}"
                                   placeholder="Ej. 25">
                            @error('input_age_years')<div style="font-size:.75rem;color:#dc2626;margin-top:.2rem;">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Características --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Características</h3></div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Recámaras <span class="required">*</span></label>
                            <input type="number" name="input_bedrooms" class="form-input"
                                   min="0" max="20"
                                   value="{{ old('input_bedrooms', $valuation->input_bedrooms ?? $pBedrooms ?? 2) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Baños completos <span class="required">*</span></label>
                            <input type="number" name="input_bathrooms" class="form-input"
                                   min="0" max="20"
                                   value="{{ old('input_bathrooms', $valuation->input_bathrooms ?? $pBathrooms ?? 1) }}"
                                   placeholder="Ej. 2">
                            <div class="form-hint">Con regadera, W.C. y lavabo</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Medios baños</label>
                            <input type="number" name="input_half_bathrooms" class="form-input"
                                   min="0" max="10"
                                   value="{{ old('input_half_bathrooms', $valuation->input_half_bathrooms ?? 0) }}"
                                   placeholder="0">
                            <div class="form-hint">Solo W.C. y lavabo, sin regadera</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cajones de estacionamiento <span class="required">*</span></label>
                            <input type="number" name="input_parking" class="form-input"
                                   id="parkingCount"
                                   min="0" max="10"
                                   value="{{ old('input_parking', $valuation->input_parking ?? $pParking ?? 0) }}"
                                   onchange="toggleParkingType(this.value)">
                        </div>

                        {{-- Tipo de estacionamiento --}}
                        <div class="form-group" id="parkingTypeGroup" style="{{ (old('input_parking', $valuation->input_parking ?? $pParking ?? 0)) > 0 ? '' : 'display:none;' }}">
                            <label class="form-label">Tipo de estacionamiento</label>
                            <div style="display:flex;flex-direction:column;gap:.4rem;margin-top:.35rem;">
                                @php
                                    $parkingTypeOptions = [
                                        'regular' => ['label'=>'Independiente (cajones regulares)','desc'=>'Cada cajón es accesible de forma independiente. Sin penalización.','color'=>'#16a34a'],
                                        'tandem'  => ['label'=>'En fila (tándem)','desc'=>'Un vehículo bloquea al otro — descuento -5% por inconveniencia percibida.','color'=>'#d97706'],
                                        'lift'    => ['label'=>'Eleva autos (elevador mecánico)','desc'=>'Menor percepción de calidad, riesgo mecánico y acceso lento — descuento -8%.','color'=>'#dc2626'],
                                    ];
                                @endphp
                                @foreach($parkingTypeOptions as $val => $cfg)
                                @php $checked = old('input_parking_type', $valuation->input_parking_type ?? 'regular') === $val; @endphp
                                <label style="display:flex;align-items:flex-start;gap:.65rem;cursor:pointer;padding:.5rem .7rem;border:1px solid {{ $checked ? $cfg['color'] : 'var(--border)' }};border-radius:var(--radius);background:{{ $checked ? $cfg['color'].'12' : 'var(--bg)' }};">
                                    <input type="radio" name="input_parking_type" value="{{ $val }}"
                                           {{ $checked ? 'checked' : '' }}
                                           style="margin-top:2px;accent-color:{{ $cfg['color'] }};">
                                    <div>
                                        <div style="font-size:.83rem;font-weight:600;color:var(--text);">{{ $cfg['label'] }}</div>
                                        <div style="font-size:.73rem;color:var(--text-muted);">{{ $cfg['desc'] }}</div>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Piso del inmueble</label>
                            <input type="number" name="input_floor" class="form-input {{ $errors->has('input_floor') ? 'border-red-400' : '' }}"
                                   min="1" max="50"
                                   value="{{ old('input_floor', $valuation->input_floor ?? '') }}"
                                   placeholder="Ej. 4">
                            @error('input_floor')<div style="font-size:.75rem;color:#dc2626;margin-top:.2rem;">{{ $message }}</div>@enderror
                            <div class="form-hint">1 = planta baja. Dejar vacío si es casa o dato desconocido</div>
                        </div>
                    </div>

                    {{-- Checkboxes --}}
                    <div style="margin-top:.75rem;display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem;">
                        @foreach([
                            'input_has_elevator'    => 'Tiene elevador',
                            'input_has_rooftop'     => 'Rooftop privado',
                            'input_has_balcony'     => 'Balcón o terraza',
                            'input_has_service_room'=> 'Cuarto de servicio',
                            'input_has_storage'     => 'Bodega',
                        ] as $field => $label)
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;padding:.35rem 0;">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   {{ old($field, $valuation->{$field} ?? false) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>

                    {{-- Atributos específicos de departamento --}}
                    <div x-show="propType === 'apartment'" x-transition style="margin-top:1rem;border-top:1px solid var(--border);padding-top:1rem;">
                        <div style="font-size:0.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:.75rem;">
                            Atributos del departamento
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.85rem;">

                            {{-- Posición --}}
                            <div class="form-group" style="margin-bottom:0;">
                                <label class="form-label">Posición</label>
                                <select name="input_unit_position" class="form-select">
                                    <option value="">— No especificada —</option>
                                    <option value="exterior" {{ old('input_unit_position', $valuation->input_unit_position ?? '') === 'exterior' ? 'selected' : '' }}>Exterior (vista a calle/jardín)</option>
                                    <option value="interior" {{ old('input_unit_position', $valuation->input_unit_position ?? '') === 'interior' ? 'selected' : '' }}>Interior (patio interior)</option>
                                </select>
                            </div>

                            {{-- Orientación --}}
                            <div class="form-group" style="margin-bottom:0;">
                                <label class="form-label">Orientación principal</label>
                                <select name="input_orientation" class="form-select">
                                    <option value="">— No especificada —</option>
                                    @foreach(['sur'=>'Sur ☀️ (mejor)','sureste'=>'Sureste','suroeste'=>'Suroeste','este'=>'Este','oeste'=>'Oeste','noreste'=>'Noreste','noroeste'=>'Noroeste','norte'=>'Norte (menos luz)'] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('input_orientation', $valuation->input_orientation ?? '') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                <div class="form-hint">En CDMX la orientación sur tiene prima de mercado</div>
                            </div>
                        </div>

                        {{-- Daño sísmico --}}
                        <div class="form-group" style="margin-top:.85rem;margin-bottom:0;">
                            <label class="form-label">Historial sísmico del edificio</label>
                            <div style="display:grid;gap:.4rem;margin-top:.35rem;">
                                @foreach([
                                    'none'                => ['label'=>'Sin daño sísmico conocido','desc'=>'Sin impacto en valuación','color'=>'#16a34a'],
                                    'damaged_reinforced'  => ['label'=>'Dañado en sismo — reforzado estructuralmente','desc'=>'Descuento leve (-4%): el reforzamiento certifica la reparación pero persiste algo de percepción','color'=>'#d97706'],
                                    'damaged_repaired'    => ['label'=>'Dañado en sismo — reparado (sin reforzamiento)','desc'=>'Descuento moderado (-8%): factor psicológico de mercado','color'=>'#dc2626'],
                                    'unknown'             => ['label'=>'Se desconoce si tuvo daño','desc'=>'Descuento de precaución (-3%)','color'=>'#94a3b8'],
                                ] as $val => $cfg)
                                @php $checked = old('input_seismic_status', $valuation->input_seismic_status ?? 'none') === $val; @endphp
                                <label style="display:flex;align-items:flex-start;gap:.65rem;cursor:pointer;padding:.55rem .75rem;border:1px solid {{ $checked ? $cfg['color'] : 'var(--border)' }};border-radius:var(--radius);background:{{ $checked ? $cfg['color'].'12' : 'var(--bg)' }};">
                                    <input type="radio" name="input_seismic_status" value="{{ $val }}"
                                           {{ $checked ? 'checked' : '' }}
                                           style="margin-top:2px;accent-color:{{ $cfg['color'] }};">
                                    <div>
                                        <div style="font-size:.83rem;font-weight:600;color:var(--text);">{{ $cfg['label'] }}</div>
                                        <div style="font-size:.73rem;color:var(--text-muted);">{{ $cfg['desc'] }}</div>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Seguridad --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Seguridad</h3></div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem;">
                        @foreach([
                            'input_has_doorman'           => 'Portero / Guardia 24h (+3.5%)',
                            'input_has_security_cameras'  => 'Cámaras de seguridad (+1.5%)',
                            'input_has_intercom'          => 'Intercomunicador / Videoportero (+1%)',
                            'input_has_alarm'             => 'Alarma (+0.5%)',
                        ] as $field => $label)
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;padding:.35rem 0;">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   {{ old($field, $valuation->{$field} ?? false) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Amenidades del edificio + Infraestructura --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Amenidades del edificio e infraestructura</h3></div>
                <div class="card-body">
                    <div style="font-size:.76rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:.6rem;">
                        Amenidades comunales
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem;margin-bottom:1rem;">
                        @foreach([
                            'input_has_gym'   => 'Gimnasio (+3%)',
                            'input_has_pool'  => 'Alberca (+4%)',
                            'input_has_lobby' => 'Lobby / Recepción (+2%)',
                        ] as $field => $label)
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;padding:.35rem 0;">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   {{ old($field, $valuation->{$field} ?? false) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                    <div style="font-size:.76rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:.6rem;border-top:1px solid var(--border);padding-top:.85rem;">
                        Infraestructura básica
                    </div>
                    <div class="form-group" style="margin-bottom:.6rem;">
                        <label class="form-label">Abasto de agua</label>
                        <select name="input_water_supply" class="form-select">
                            <option value="">— No especificado —</option>
                            @foreach([
                                'cisterna' => 'Cisterna (con o sin tinaco) — lo esperado en BJ, sin ajuste',
                                'tinaco' => 'Solo tinaco con capacidad suficiente — sin ajuste',
                                'insuficiente' => 'Sin cisterna y tinaco insuficiente — −3%',
                            ] as $val => $lbl)
                            <option value="{{ $val }}" {{ old('input_water_supply', $valuation->input_water_supply ?? '') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">Con el tandeo en Benito Juárez, el comprador pregunta por el agua (Sacmex recomienda reserva para 48 h).</div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem;">
                        @foreach([
                            'input_has_natural_gas' => 'Gas natural (red)',
                            'input_has_cistern'     => 'Cisterna propia',
                        ] as $field => $label)
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;padding:.35rem 0;">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   {{ old($field, $valuation->{$field} ?? false) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Entorno, vistas y estado legal --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Entorno, vistas y situación legal</h3></div>
                <div class="card-body">
                    <div class="form-grid">

                        <div class="form-group">
                            <label class="form-label">Tipo de calle / entorno</label>
                            <select name="input_street_type" class="form-select">
                                <option value="">— No especificado —</option>
                                @foreach([
                                    'quiet'       => ['Privada o calle cerrada tranquila','Bajo tráfico, acceso controlado. +2%','#16a34a'],
                                    'residential' => ['Calle residencial','Lo normal en BJ. Sin ajuste','#2563eb'],
                                    'principal'   => ['Avenida principal','Alto tráfico, ruido. -3%','#dc2626'],
                                    'commercial'  => ['Zona comercial / concurrida','Comercios, tráfico alto. -2%','#d97706'],
                                    'dead_end'    => ['Callejón sin infraestructura','Difícil acceso, poca imagen urbana. -3%','#6b7280'],
                                ] as $val => [$lbl, $hint, $color])
                                <option value="{{ $val }}"
                                    {{ old('input_street_type', $valuation->input_street_type ?? '') === $val ? 'selected' : '' }}>
                                    {{ $lbl }} — {{ $hint }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Vistas principales</label>
                            <select name="input_views" class="form-select">
                                <option value="">— No especificado —</option>
                                @foreach([
                                    'city'     => 'Vista a la ciudad / panorámica',
                                    'park'     => 'Vista a parque / área verde',
                                    'garden'   => 'Vista a jardín',
                                    'street'   => 'Vista a calle',
                                    'interior' => 'Vista a patio interior',
                                ] as $val => $lbl)
                                <option value="{{ $val }}"
                                    {{ old('input_views', $valuation->input_views ?? '') === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Estado legal</label>
                            <select name="input_legal_status" class="form-select">
                                <option value="">— No especificado —</option>
                                @foreach([
                                    'clear'        => ['Escriturado y libre de gravámenes','Sin ajuste','#16a34a'],
                                    'mortgage'     => ['Con hipoteca (se liquida con la venta)','Sin ajuste, nota del proceso','#d97706'],
                                    'succession'   => ['Sucesión en trámite (herencia)','Sin ajuste al valor; nota de tiempos y costos','#d97706'],
                                    'pending_deed' => ['Sin escritura (no admite crédito bancario)','-20%','#dc2626'],
                                    'unknown'      => ['Estado legal por verificar','Sin ajuste, nota','#6b7280'],
                                ] as $val => [$lbl, $adj, $color])
                                <option value="{{ $val }}"
                                    {{ old('input_legal_status', $valuation->input_legal_status ?? '') === $val ? 'selected' : '' }}>
                                    {{ $lbl }} ({{ $adj }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" x-show="propType === 'apartment' || propType === 'condo_house'" x-transition>
                            <label class="form-label">Cuota de mantenimiento (MXN/mes)</label>
                            <input type="number" name="input_maintenance_fee" class="form-input"
                                   min="0" max="99999" step="100"
                                   value="{{ old('input_maintenance_fee', $valuation->input_maintenance_fee ?? '') }}"
                                   placeholder="Ej. 1800">
                            <div class="form-hint">Afecta la valuación si supera $1,500/mes</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Año de última remodelación</label>
                            <input type="number" name="input_renovation_year" class="form-input"
                                   min="1900" max="{{ date('Y') }}"
                                   value="{{ old('input_renovation_year', $valuation->input_renovation_year ?? '') }}"
                                   placeholder="Ej. 2019">
                            <div class="form-hint">Opcional — compensa parte de la depreciación por antigüedad si es reciente</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Precio base m² — fijar manualmente</label>
                            <input type="number" name="input_base_price_override" class="form-input"
                                   min="0" max="9999999" step="100"
                                   value="{{ old('input_base_price_override', $valuation->input_base_price_override ?? '') }}"
                                   placeholder="Ej. 62000">
                            <div class="form-hint">Opcional — solo si el precio automático de zona no refleja bien el mercado actual (ej. dato del mes con volatilidad). Deja vacío para que se calcule solo (promedio de comparables de la misma edad y techo de obra nueva).</div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Notas --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Notas internas</h3></div>
                <div class="card-body">
                    <textarea name="input_notes" class="form-textarea" rows="3"
                              placeholder="Observaciones del inmueble, contexto de la reunión, etc.">{{ old('input_notes', $valuation->input_notes ?? '') }}</textarea>
                </div>
            </div>

        </div>{{-- /columna principal --}}

        {{-- ══ SIDEBAR ══ --}}
        <div style="display:flex;flex-direction:column;gap:1.5rem;position:sticky;top:72px;">

            {{-- Acción --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Calcular</h3></div>
                <div class="card-body" style="display:flex;flex-direction:column;gap:.6rem;">
                    <button type="submit" class="btn btn-primary" style="width:100%;"
                            :disabled="submitting"
                            :style="submitting ? 'opacity:.7;cursor:not-allowed;' : ''">
                        <span x-show="!submitting">{{ $editing ? '🔄 Recalcular valuación' : '📊 Calcular valuación' }}</span>
                        <span x-show="submitting" style="display:flex;align-items:center;justify-content:center;gap:.5rem;">
                            <svg style="width:16px;height:16px;animation:spin 1s linear infinite;" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-dasharray="60" stroke-dashoffset="20" stroke-linecap="round"/>
                            </svg>
                            {{ $editing ? 'Recalculando…' : 'Calculando…' }}
                        </span>
                    </button>
                    @if($editing)
                    <a href="{{ route('admin.valuations.show', $valuation) }}" class="btn btn-outline" style="width:100%;text-align:center;">
                        Ver resultado actual
                    </a>
                    @endif
                    <p style="font-size:.76rem;color:#9ca3af;line-height:1.5;">
                        El cálculo usa el último precio de mercado registrado para la zona de la colonia seleccionada.
                    </p>
                </div>
            </div>

            {{-- Info del proceso --}}
            <div class="card" style="background:#f8fafc;">
                <div class="card-body" style="font-size:.8rem;color:#6b7280;line-height:1.6;">
                    <strong style="color:#374151;display:block;margin-bottom:.4rem;">¿Cómo funciona?</strong>
                    El precio base combina el promedio de comparables de la misma antigüedad y el techo de obra nueva en la zona, luego se aplican ajustes por:
                    <ul style="margin:.4rem 0 0 1rem;display:flex;flex-direction:column;gap:.15rem;">
                        <li>Antigüedad y conservación</li>
                        <li>Remodelación reciente</li>
                        <li>Baños completos y medios</li>
                        <li>Piso y elevador</li>
                        <li>Estacionamiento (tipo)</li>
                        <li>Amenidades (unidad + edificio)</li>
                        <li>Seguridad y vigilancia</li>
                        <li>Vistas y entorno</li>
                        <li>Estado legal</li>
                        <li>Mantenimiento mensual</li>
                        <li>Superficie</li>
                    </ul>
                </div>
            </div>

        </div>{{-- /sidebar --}}
    </div>
</form>
@endsection

@section('scripts')
<script>
var seduviLookupUrl = '{{ route('catastro-bj.lookup') }}';

function seduviFmt(n, dec) { return n === null || n === undefined ? '—' : Number(n).toLocaleString('es-MX', { maximumFractionDigits: dec || 0 }); }
function seduviEsc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

function buscarSeduvi() {
    var calle = document.getElementById('seduviCalle').value.trim();
    var numero = document.getElementById('seduviNumero').value.trim();
    var colonia = document.getElementById('seduviColonia').value.trim();
    var out = document.getElementById('seduviResultado');
    if (!calle || !numero) { out.innerHTML = '<div style="font-size:.82rem;color:#b45309;">Escribe la calle y el número.</div>'; return; }
    out.innerHTML = '<div style="font-size:.82rem;color:var(--text-muted);">Buscando…</div>';
    var url = seduviLookupUrl + '?' + new URLSearchParams({ calle: calle, numero: numero, colonia: colonia });
    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) { pintarSeduvi(data); })
        .catch(function () { out.innerHTML = '<div style="font-size:.82rem;color:#b91c1c;">No se pudo consultar. Intenta de nuevo.</div>'; });
}

function pintarSeduvi(data) {
    var out = document.getElementById('seduviResultado');
    if (!data.fichas || !data.fichas.length) {
        out.innerHTML = '<div style="font-size:.82rem;color:#b45309;">' + seduviEsc(data.aviso || 'Sin resultados.') + '</div>';
        return;
    }
    window._seduviFichas = data.fichas;
    var interior = document.getElementById('seduviInterior').value.trim().toUpperCase();
    var html = '';
    data.fichas.forEach(function (f, i) {
        var zona = f.niveles !== null ? 'H ' + f.niveles + '/' + (f.area_libre !== null ? f.area_libre : '—') + ' · ' + seduviEsc(f.uso || '') : 'Sin dato de SEDUVI';
        html += '<div style="border:1px solid var(--border);border-radius:10px;padding:.75rem .9rem;margin-bottom:.6rem;font-size:.82rem;">'
             + '<div style="font-weight:700;">' + seduviEsc(f.direccion) + ' <span style="font-weight:400;color:var(--text-muted);">· ' + seduviEsc(f.colonia || '') + '</span></div>'
             + '<div style="margin-top:.3rem;color:#334155;">' + zona + ' · Terreno ' + seduviFmt(f.terreno) + ' m² · Construcción máx. ' + seduviFmt(f.construible) + ' m²</div>'
             + '<div style="color:#334155;">Catastro: ' + f.cuentas + ' cuenta(s) · ' + seduviFmt(f.construccion_total) + ' m² construidos · año ' + (f.anio || '—') + '</div>';
        if (f.es_condominio) {
            html += '<div style="margin-top:.5rem;"><select id="seduviUnidad' + i + '" class="form-select" style="font-size:.8rem;">';
            f.unidades.forEach(function (u, k) {
                var sel = interior && (' ' + u.interior + ' ').indexOf(' ' + interior + ' ') !== -1 ? ' selected' : '';
                html += '<option value="' + k + '"' + sel + '>' + seduviEsc(u.interior) + ' — ' + seduviFmt(u.construccion, 2) + ' m² (' + (u.anio || '—') + ')</option>';
            });
            html += '</select></div>';
        }
        html += '<button type="button" class="btn btn-primary" style="margin-top:.55rem;font-size:.8rem;padding:.4rem .8rem;" onclick="usarSeduvi(' + i + ')">Usar estos datos en la valuación</button></div>';
    });
    out.innerHTML = html;
}

function usarSeduvi(i) {
    var f = window._seduviFichas[i];
    var tipo = document.querySelector('[name="input_type"]');
    var setVal = function (name, v) { var el = document.querySelector('[name="' + name + '"]'); if (el && v !== null && v !== undefined && v !== '') el.value = v; };
    var anio = f.anio;
    if (f.es_condominio) {
        var u = f.unidades[document.getElementById('seduviUnidad' + i).value];
        // "CASA UNO / CASA 2" en un condominio = casa en condominio: m² totales = su indiviso de terreno
        var esCasa = /\bCASA\b/i.test(u.interior || u.direccion || '');
        if (tipo && tipo.value !== 'office') { tipo.value = esCasa ? 'condo_house' : 'apartment'; tipo.dispatchEvent(new Event('change')); }
        setVal('input_m2_total', esCasa && u.terreno ? u.terreno : u.construccion);
        setVal('input_m2_const', u.construccion);
        anio = u.anio || anio;
        document.getElementById('seduviInterior').value = u.interior.replace(/^(DEPTO|DPTO|DEPARTAMENTO)\s+/, '');
        setVal('input_address', f.direccion + ' ' + u.interior + ', ' + (f.colonia || ''));
    } else {
        if (tipo && tipo.value === 'apartment') { tipo.value = 'house'; tipo.dispatchEvent(new Event('change')); }
        setVal('input_m2_total', f.terreno ? Math.round(f.terreno * 10) / 10 : null);
        setVal('input_m2_const', f.construccion_total ? Math.round(f.construccion_total * 10) / 10 : null);
        setVal('input_address', f.direccion + ', ' + (f.colonia || ''));
    }
    if (anio) setVal('input_age_years', Math.max(0, new Date().getFullYear() - anio));
    // Colonia del catálogo de mercado
    var sel = document.querySelector('[name="input_colonia_id"]');
    if (sel && !sel.value && f.colonia) {
        var target = seduviNorm(f.colonia);
        for (var k = 0; k < sel.options.length; k++) {
            if (sel.options[k].value && seduviNorm(sel.options[k].text) === target) { sel.value = sel.options[k].value; break; }
        }
    }
    document.getElementById('seduviResultado').insertAdjacentHTML('beforeend', '<div style="font-size:.8rem;color:#047857;">✓ Datos aplicados. Revisa superficie y antigüedad abajo.</div>');
}

function seduviNorm(s) { return (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase().replace(/[^A-Z0-9]+/g, ' ').trim(); }

function syncColoniaRaw(select) {
    // Si se selecciona una colonia del dropdown, limpiar el campo libre
    if (select.value) {
        document.querySelector('[name="input_colonia_raw"]').value = '';
    }
}

function toggleParkingType(count) {
    var el = document.getElementById('parkingTypeGroup');
    if (el) el.style.display = parseInt(count) > 0 ? '' : 'none';
}
</script>
@endsection
