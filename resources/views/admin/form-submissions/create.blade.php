@extends('layouts.app-sidebar')
@section('title', 'Nuevo Lead')

@section('content')
@php
    // Alta manual (Fase 4, docs/funcionalidades/leads-seguimiento.md): qué quiere y cómo llegó por separado,
    // correo opcional (teléfono o correo), responsable, y la nota inicial va al Historial.
    $C = \App\Http\Controllers\Admin\FormSubmissionController::class;
    $canalOld = old('como_llego', 'llamada');
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Nuevo Lead</div>
            <div class="ui-franja-sub">Para leads que llegan por llamada, WhatsApp, un portal sin integración, un referido o la calle.</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.form-submissions.index') }}" class="btn btn-outline">← Volver</a></div>
    </div>
</div>

@if($errors->any())
<div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;max-width:860px">
    @foreach($errors->all() as $e)<p style="color:var(--danger);font-size:0.82rem;margin:0.15rem 0">{{ $e }}</p>@endforeach
</div>
@endif

<form method="POST" action="{{ route('admin.form-submissions.store') }}" style="max-width:860px">
    @csrf

    <div class="card">
        <div class="card-header"><h3>Quién es y qué quiere</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nombre <span class="required">*</span></label>
                    <input type="text" name="full_name" class="form-input" value="{{ old('full_name') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Qué quiere <span class="required">*</span></label>
                    <select name="form_type" class="form-select" required>
                        @foreach($C::ALTA_QUIERE as $v => [$l])
                        <option value="{{ $v }}" {{ old('form_type', 'comprador') === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Teléfono / WhatsApp</label>
                    <input type="tel" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="10 dígitos">
                </div>
                <div class="form-group">
                    <label class="form-label">Correo <span class="form-hint" style="display:inline">(opcional)</span></label>
                    <input type="email" name="email" class="form-input" value="{{ old('email') }}">
                    <p class="form-hint">Basta con el teléfono o el correo.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Colonia o zona</label>
                    <input type="text" name="colonia" class="form-input" value="{{ old('colonia') }}" placeholder="Ej. Narvarte Poniente">
                </div>
                <div class="form-group">
                    <label class="form-label">Cómo llegó <span class="required">*</span></label>
                    <select name="como_llego" class="form-select" required onchange="document.getElementById('bloqueAviso').style.display = ['inmuebles24','easybroker'].includes(this.value) ? 'block' : 'none'">
                        @foreach($C::ALTA_CANAL as $v => $l)
                        <option value="{{ $v }}" {{ $canalOld === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Lo que dijo / pidió</label>
                    <textarea name="mensaje" class="form-textarea" rows="2" placeholder="Ej. Busca 2 recámaras con estacionamiento, se muda en enero">{{ old('mensaje') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
        <div class="card-header"><h3>Seguimiento</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Responsable</label>
                    <select name="assigned_to" class="form-select">
                        <option value="">Sin asignar</option>
                        @foreach(\App\Models\User::asignables()->orderBy('name')->get(['id', 'name']) as $u)
                        <option value="{{ $u->id }}" {{ (int) old('assigned_to', auth()->id()) === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Temperatura</label>
                    <select name="lead_temperature" class="form-select">
                        @foreach(\App\Support\LeadSeguimiento::TEMPERATURAS as $v => $l)
                        <option value="{{ $v }}" {{ old('lead_temperature', 'warm') === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto mínimo</label>
                    <input type="number" name="budget_min" class="form-input" value="{{ old('budget_min') }}" step="1" min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto máximo</label>
                    <input type="number" name="budget_max" class="form-input" value="{{ old('budget_max') }}" step="1" min="0">
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Nota inicial</label>
                    <textarea name="notes" class="form-textarea" rows="3" placeholder="Contexto, observaciones, inconsistencias detectadas...">{{ old('notes') }}</textarea>
                    <p class="form-hint">Queda en el Historial del lead con fecha y tu nombre.</p>
                </div>
                <div class="form-group full-width">
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.86rem;cursor:pointer">
                        <input type="checkbox" name="es_broker" value="1" {{ old('es_broker') ? 'checked' : '' }}>
                        Parece asesor o inmobiliaria (no un cliente final)
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- Solo si llegó por un portal sin API --}}
    <div id="bloqueAviso" style="display:{{ in_array($canalOld, ['inmuebles24', 'easybroker'], true) ? 'block' : 'none' }}">
    <div class="card" style="margin-top:1.25rem;">
        <div class="card-header"><h3>Aviso que consultó</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group full-width">
                    <label class="form-label">Título del aviso</label>
                    <input type="text" name="titulo_aviso" class="form-input" value="{{ old('titulo_aviso') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Operación</label>
                    <input type="text" name="tipo_operacion" class="form-input" value="{{ old('tipo_operacion') }}" placeholder="Venta / Renta">
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de inmueble del aviso</label>
                    <input type="text" name="tipo_propiedad" class="form-input" value="{{ old('tipo_propiedad') }}" placeholder="Departamento / Casa">
                </div>
                <div class="form-group">
                    <label class="form-label">Precio del aviso</label>
                    <input type="text" name="precio" class="form-input" value="{{ old('precio') }}" placeholder="MN 4,890,000">
                </div>
                <div class="form-group">
                    <label class="form-label">Ubicación</label>
                    <input type="text" name="ubicacion" class="form-input" value="{{ old('ubicacion') }}" placeholder="Colonia, Alcaldía">
                </div>
                <div class="form-group">
                    <label class="form-label">Código de aviso</label>
                    <input type="text" name="codigo_aviso" class="form-input" value="{{ old('codigo_aviso') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Código de anunciante</label>
                    <input type="text" name="codigo_anunciante" class="form-input" value="{{ old('codigo_anunciante') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">REF del correo</label>
                    <input type="text" name="ref" class="form-input" value="{{ old('ref') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo que busca</label>
                    <input type="text" name="busca_tipo" class="form-input" value="{{ old('busca_tipo') }}" placeholder="Ej. Departamento en Venta">
                </div>
                <div class="form-group">
                    <label class="form-label">Presupuesto que busca (texto)</label>
                    <input type="text" name="busca_presupuesto" class="form-input" value="{{ old('busca_presupuesto') }}" placeholder="MXN 4.89M - MXN 5.19M">
                </div>
                <div class="form-group">
                    <label class="form-label">Zonas de interés</label>
                    <input type="text" name="busca_zonas" class="form-input" value="{{ old('busca_zonas') }}" placeholder="Separadas por coma">
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="form-actions" style="margin-top:1.25rem;">
        <a href="{{ route('admin.form-submissions.index') }}" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary">Crear lead</button>
    </div>
</form>
@endsection
