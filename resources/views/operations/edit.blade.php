@extends('layouts.app-sidebar')
@section('title', 'Editar Operacion')

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
.section-title {
    font-size: 0.9rem; font-weight: 600; color: var(--text);
    margin: 1.5rem 0 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border);
}
.section-title:first-child { margin-top: 0; }
.type-cards { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 0.5rem; }
.type-card {
    position: relative; border: 2px solid var(--border); border-radius: var(--radius);
    padding: 1.25rem; text-align: center; cursor: pointer; transition: all 0.2s;
    background: var(--card);
}
.type-card:hover { border-color: var(--primary); background: rgba(102,126,234,0.03); }
.type-card.selected { border-color: var(--primary); background: rgba(102,126,234,0.06); box-shadow: 0 0 0 3px rgba(102,126,234,0.12); }
.type-card input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
.type-card .type-icon { font-size: 1.5rem; margin-bottom: 0.4rem; }
.type-card .type-label { font-size: 0.9rem; font-weight: 600; }
.type-card .type-desc { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; }
.conditional-field { display: none; }
.conditional-field.visible { display: block; }
.meta-info {
    font-size: 0.78rem; color: var(--text-muted);
    padding: 0.75rem 0; border-top: 1px solid var(--border); margin-top: 1.25rem;
}
.delete-section {
    margin-top: 1.5rem; padding: 1.25rem; background: rgba(239,68,68,0.04);
    border: 1px solid rgba(239,68,68,0.15); border-radius: var(--radius);
}
.delete-section p { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.75rem; }
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Editar operación</div>
            <div class="ui-franja-sub">{{ $operation->type_label }} #{{ $operation->id }}</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('operations.index') }}" class="btn btn-outline">Volver</a></div>
    </div>
</div>

<div class="card" style="max-width:800px;">
    <div class="card-body">
        @if($errors->any())
            <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem;">
                @foreach($errors->all() as $error)
                    <p style="color:var(--danger); font-size:0.82rem; margin:0.15rem 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('operations.update', $operation) }}" id="operationForm">
            @csrf @method('PUT')

            {{-- Tipo de Operacion --}}
            <div class="section-title" style="margin-top:0;">Tipo de Operacion</div>
            <div class="type-cards">
                <label class="type-card {{ old('type', $operation->type) === 'venta' ? 'selected' : '' }}" id="cardVenta">
                    <input type="radio" name="type" value="venta" {{ old('type', $operation->type) === 'venta' ? 'checked' : '' }} required onchange="onTypeChange(this.value)">
                    <div class="type-icon">&#9830;</div>
                    <div class="type-label">Venta</div>
                    <div class="type-desc">Compraventa de propiedad</div>
                </label>
                <label class="type-card {{ old('type', $operation->type) === 'renta' ? 'selected' : '' }}" id="cardRenta">
                    <input type="radio" name="type" value="renta" {{ old('type', $operation->type) === 'renta' ? 'checked' : '' }} required onchange="onTypeChange(this.value)">
                    <div class="type-icon">&#127968;</div>
                    <div class="type-label">Renta</div>
                    <div class="type-desc">Arrendamiento de propiedad</div>
                </label>
                <label class="type-card {{ old('type', $operation->type) === 'captacion' ? 'selected' : '' }}" id="cardCaptacion">
                    <input type="radio" name="type" value="captacion" {{ old('type', $operation->type) === 'captacion' ? 'checked' : '' }} required onchange="onTypeChange(this.value)">
                    <div class="type-icon">&#128204;</div>
                    <div class="type-label">Captacion</div>
                    <div class="type-desc">Alta de propiedad al portafolio</div>
                </label>
            </div>
            @error('type') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror

            {{-- Target Type (solo captacion) --}}
            <div class="conditional-field {{ old('type', $operation->type) === 'captacion' ? 'visible' : '' }}" id="fieldTargetType">
                <div class="form-group" style="margin-top:0.75rem;">
                    <label class="form-label">Destino de la captacion <span class="required">*</span></label>
                    <select name="target_type" class="form-select">
                        <option value="">-- Seleccionar --</option>
                        <option value="venta" {{ old('target_type', $operation->target_type) === 'venta' ? 'selected' : '' }}>Venta</option>
                        <option value="renta" {{ old('target_type', $operation->target_type) === 'renta' ? 'selected' : '' }}>Renta</option>
                    </select>
                    <p class="form-hint">Al completar la captacion, se creara automaticamente una operacion de este tipo.</p>
                    @error('target_type') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Informacion General --}}
            <div class="section-title">Informacion General</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Propiedad</label>
                    <select name="property_id" class="form-select">
                        <option value="">-- Seleccionar --</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}" {{ old('property_id', $operation->property_id) == $property->id ? 'selected' : '' }}>{{ $property->title }}</option>
                        @endforeach
                    </select>
                    @error('property_id') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Cliente Principal <span class="required">*</span></label>
                    <select name="client_id" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ old('client_id', $operation->client_id) == $client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('client_id') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" id="secondaryClientLabel">Comprador</label>
                    <select name="secondary_client_id" class="form-select">
                        <option value="">-- Ninguno --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ old('secondary_client_id', $operation->secondary_client_id) == $client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('secondary_client_id') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Broker Asignado</label>
                    <select name="broker_id" class="form-select">
                        <option value="">-- Sin asignar --</option>
                        @foreach($brokers as $broker)
                            <option value="{{ $broker->id }}" {{ old('broker_id', $operation->broker_id) == $broker->id ? 'selected' : '' }}>{{ $broker->name }}</option>
                        @endforeach
                    </select>
                    @error('broker_id') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Datos Financieros --}}
            <div class="section-title">Datos Financieros</div>
            <div class="form-grid">
                {{-- Venta fields --}}
                <div class="form-group conditional-field" id="fieldAmount">
                    <label class="form-label" id="labelAmount">Monto de Venta</label>
                    <input type="number" name="amount" class="form-input" value="{{ old('amount', $operation->amount) }}" min="0" step="0.01" placeholder="0.00">
                    @error('amount') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>

                {{-- Renta fields --}}
                <div class="form-group conditional-field" id="fieldMonthlyRent">
                    <label class="form-label">Renta Mensual</label>
                    <input type="number" name="monthly_rent" class="form-input" value="{{ old('monthly_rent', $operation->monthly_rent) }}" min="0" step="0.01" placeholder="0.00">
                    @error('monthly_rent') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group conditional-field" id="fieldDeposit">
                    <label class="form-label">Deposito</label>
                    <input type="number" name="deposit_amount" class="form-input" value="{{ old('deposit_amount', $operation->deposit_amount) }}" min="0" step="0.01" placeholder="0.00">
                    @error('deposit_amount') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group conditional-field" id="fieldGuarantee">
                    <label class="form-label">Tipo de Garantia</label>
                    <select name="guarantee_type" class="form-select">
                        <option value="">-- Seleccionar --</option>
                        @foreach(\App\Models\Operation::GUARANTEE_TYPES as $val => $label)
                            <option value="{{ $val }}" {{ old('guarantee_type', $operation->guarantee_type) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('guarantee_type') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group conditional-field" id="fieldLeaseStart">
                    <label class="form-label">Inicio de Contrato</label>
                    <input type="date" name="lease_start_date" class="form-input" value="{{ old('lease_start_date', optional($operation->lease_start_date)->format('Y-m-d')) }}">
                    @error('lease_start_date') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group conditional-field" id="fieldLeaseEnd">
                    <label class="form-label">Fin de Contrato</label>
                    <input type="date" name="lease_end_date" class="form-input" value="{{ old('lease_end_date', optional($operation->lease_end_date)->format('Y-m-d')) }}">
                    @error('lease_end_date') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group conditional-field" id="fieldLeaseDuration">
                    <label class="form-label">Duracion (meses)</label>
                    <input type="number" name="lease_duration_months" class="form-input" value="{{ old('lease_duration_months', $operation->lease_duration_months) }}" min="1" placeholder="12">
                    @error('lease_duration_months') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>

                {{-- Common fields --}}
                <div class="form-group">
                    <label class="form-label">Comision ($)</label>
                    <input type="number" name="commission_amount" class="form-input" value="{{ old('commission_amount', $operation->commission_amount) }}" min="0" step="0.01" placeholder="0.00">
                    @error('commission_amount') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Comision (%)</label>
                    <input type="number" name="commission_percentage" class="form-input" value="{{ old('commission_percentage', $operation->commission_percentage) }}" min="0" max="100" step="0.01" placeholder="0.00">
                    @error('commission_percentage') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Moneda</label>
                    <select name="currency" class="form-select">
                        <option value="MXN" {{ old('currency', $operation->currency ?? 'MXN') === 'MXN' ? 'selected' : '' }}>MXN</option>
                        <option value="USD" {{ old('currency', $operation->currency) === 'USD' ? 'selected' : '' }}>USD</option>
                    </select>
                    @error('currency') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha Estimada de Cierre</label>
                    <input type="date" name="expected_close_date" class="form-input" value="{{ old('expected_close_date', $operation->expected_close_date?->format('Y-m-d')) }}">
                    @error('expected_close_date') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Notas --}}
            <div class="section-title">Notas</div>
            <div class="form-group">
                <textarea name="notes" class="form-textarea" rows="4" placeholder="Notas adicionales sobre la operacion...">{{ old('notes', $operation->notes) }}</textarea>
                @error('notes') <p class="form-hint" style="color:var(--danger)">{{ $message }}</p> @enderror
            </div>

            <div class="meta-info">
                Creado: {{ $operation->created_at->format('d/m/Y H:i') }} &middot;
                Actualizado: {{ $operation->updated_at->format('d/m/Y H:i') }}
            </div>

            <div class="form-actions">
                <a href="{{ route('operations.index') }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>

        {{-- Delete --}}
        <div class="delete-section">
            <p><strong>Zona de peligro:</strong> Esta accion eliminara la operacion y todos sus datos asociados de forma permanente.</p>
            <form method="POST" action="{{ route('operations.destroy', $operation) }}" onsubmit="return confirm('Seguro que deseas eliminar esta operacion? Esta accion no se puede deshacer.')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Eliminar Operacion</button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function onTypeChange(type) {
    // Update card selection
    document.getElementById('cardVenta').classList.toggle('selected', type === 'venta');
    document.getElementById('cardRenta').classList.toggle('selected', type === 'renta');
    document.getElementById('cardCaptacion').classList.toggle('selected', type === 'captacion');

    // Secondary client label
    var label = document.getElementById('secondaryClientLabel');
    label.textContent = type === 'renta' ? 'Inquilino' : (type === 'captacion' ? 'Copropietario' : 'Comprador');

    // Target type (captacion only)
    var fieldTarget = document.getElementById('fieldTargetType');
    if (fieldTarget) fieldTarget.classList.toggle('visible', type === 'captacion');

    // Venta-only fields
    var ventaFields = ['fieldAmount'];
    ventaFields.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.classList.toggle('visible', type === 'venta' || type === 'captacion');
    });

    // Amount label
    var labelAmount = document.getElementById('labelAmount');
    if (labelAmount) labelAmount.textContent = type === 'captacion' ? 'Valor Estimado' : 'Monto de Venta';

    // Renta-only fields
    var rentaFields = ['fieldMonthlyRent', 'fieldDeposit', 'fieldGuarantee', 'fieldLeaseStart', 'fieldLeaseEnd', 'fieldLeaseDuration'];
    rentaFields.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.classList.toggle('visible', type === 'renta');
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    var checked = document.querySelector('input[name="type"]:checked');
    if (checked) {
        onTypeChange(checked.value);
    }
});
</script>
@endsection
