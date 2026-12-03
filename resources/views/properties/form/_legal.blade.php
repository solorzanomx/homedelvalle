{{-- Situación legal + escritura / Registro Público (2026-12-03: antes escondido en "Media e Integraciones"). --}}
@php $pv = fn ($k, $d = null) => old($k, isset($property) ? $property->{$k} : $d); @endphp
<div class="section-label">Situación legal</div>
<div class="form-group">
    <select name="legal_status" class="form-select">
        <option value="">— Sin dato —</option>
        @foreach(\App\Models\Property::LEGAL_STATUSES as $k => $l)<option value="{{ $k }}" @selected($pv('legal_status') === $k)>{{ $l }}</option>@endforeach
    </select>
    <p class="form-hint">Pasa a la Opinión de Valor: sin escritura descuenta; sucesión e hipoteca quedan como nota del proceso.</p>
</div>
<div class="section-label" style="margin-top:1.25rem;">Escritura / Registro Público</div>
<p class="form-hint" style="margin-bottom:0.6rem;">Necesarios para la Declaración de Propiedad del Acuerdo de Representación: acredita que quien firma es el dueño real.</p>
<div class="form-grid">
    <div class="form-group">
        <label class="form-label">Folio Real Electrónico</label>
        <input type="text" name="folio_real" class="form-input" value="{{ $pv('folio_real') }}" placeholder="RPPyC CDMX">
        @error('folio_real') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
    </div>
    <div class="form-group">
        <label class="form-label">Número de escritura</label>
        <input type="text" name="escritura_numero" class="form-input" value="{{ $pv('escritura_numero') }}">
        @error('escritura_numero') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
    </div>
    <div class="form-group">
        <label class="form-label">Fecha de escritura</label>
        <input type="date" name="escritura_fecha" class="form-input" value="{{ ($d = $pv('escritura_fecha')) instanceof \DateTimeInterface ? $d->format('Y-m-d') : $d }}">
        @error('escritura_fecha') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
    </div>
    <div class="form-group">
        <label class="form-label">Notario — nombre</label>
        <input type="text" name="notario_nombre" class="form-input" value="{{ $pv('notario_nombre') }}" placeholder="Sin 'Lic.'">
    </div>
    <div class="form-group">
        <label class="form-label">Notario — número</label>
        <input type="text" name="notario_numero" class="form-input" value="{{ $pv('notario_numero') }}">
    </div>
    <div class="form-group">
        <label class="form-label">Notario — plaza</label>
        <input type="text" name="notario_plaza" class="form-input" value="{{ $pv('notario_plaza') }}" placeholder="Ciudad de México">
    </div>
</div>
