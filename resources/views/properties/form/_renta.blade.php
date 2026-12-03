{{-- Datos de renta (2026-12-03): las columnas existían pero ninguna pantalla las capturaba; "Enviar a interesados"
     ya lee monthly_rent_price. Se muestra solo si la operación es renta (JS: toggleRenta). --}}
@php
    $pv = fn ($k, $d = null) => old($k, isset($property) ? $property->{$k} : $d);
    $serv = (array) old('included_services', isset($property) ? ($property->included_services ?? []) : []);
    $esRenta = in_array(old('operation_type', isset($property) ? $property->operation_type : 'sale'), ['rental', 'temporary_rental'], true);
@endphp
<div id="bloqueRenta" style="{{ $esRenta ? '' : 'display:none;' }}">
    <div class="section-label" style="margin-top:1.25rem;">Condiciones de renta</div>
    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap:0.75rem;">
        <div class="form-group">
            <label class="form-label">Renta mensual</label>
            <input type="number" name="monthly_rent_price" class="form-input" value="{{ $pv('monthly_rent_price') }}" min="0" step="1" placeholder="Si es distinta al precio">
        </div>
        <div class="form-group">
            <label class="form-label">Plazo mínimo (meses)</label>
            <input type="number" name="minimum_lease_months" class="form-input" value="{{ $pv('minimum_lease_months') }}" min="1" max="60" placeholder="12">
        </div>
        <div class="form-group">
            <label class="form-label">Mascotas</label>
            @php $mas = $pv('allows_pets'); @endphp
            <select name="allows_pets" class="form-select">
                <option value="">—</option><option value="1" @selected($mas !== null && $mas !== '' && (bool) $mas)>Se aceptan</option><option value="0" @selected($mas !== null && $mas !== '' && ! (bool) $mas)>No se aceptan</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Disponible desde</label>
            <input type="date" name="available_from" class="form-input" value="{{ ($d = $pv('available_from')) instanceof \DateTimeInterface ? $d->format('Y-m-d') : $d }}">
        </div>
    </div>
    <label class="form-label" style="margin-top:.25rem;">Incluye</label>
    <div style="display:flex; flex-wrap:wrap; gap:.4rem 1rem;">
        @foreach(\App\Models\Property::SERVICIOS_RENTA as $k => $l)
            <label style="display:flex; align-items:center; gap:.35rem; font-size:.85rem; cursor:pointer;"><input type="checkbox" name="included_services[]" value="{{ $k }}" @checked(in_array($k, $serv, true))> {{ $l }}</label>
        @endforeach
    </div>
</div>
