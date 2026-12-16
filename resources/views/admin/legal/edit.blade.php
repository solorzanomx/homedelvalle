@extends('layouts.app-sidebar')
@section('title', 'Editar: ' . $document->title)

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Editar: {{ $document->title }}</div>
            <div class="ui-franja-sub">Version actual: v{{ $document->currentVersion?->version_number ?? '1' }}</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex; gap:0.5rem;">
        <a href="{{ route('admin.legal.show', $document) }}" class="btn btn-outline">Ver Documento</a>
        <a href="{{ route('admin.legal.index') }}" class="btn btn-outline">&#8592; Volver</a>
    </div></div>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-error" style="margin-bottom:1.25rem;">
        <div>
            <strong>Errores:</strong>
            <ul style="margin:0.5rem 0 0 1.25rem; font-size:0.85rem;">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    </div>
@endif

<form action="{{ route('admin.legal.update', $document) }}" method="POST" id="legalEditForm">
    @csrf
    @method('PUT')

    <div class="card">
        <div class="card-header">
            <h3>Informacion del Documento</h3>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Titulo <span class="required">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $document->title) }}" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo <span class="required">*</span></label>
                    <select name="type" class="form-select" required>
                        @foreach(\App\Models\LegalDocument::TYPES as $key => $label)
                            <option value="{{ $key }}" {{ old('type', $document->type) === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Meta Descripcion</label>
                    <input type="text" name="meta_description" value="{{ old('meta_description', $document->meta_description) }}" class="form-input" placeholder="Breve descripcion para SEO y listados">
                </div>
                <div class="form-group">
                    <label class="form-label">Estado</label>
                    <select name="status" class="form-select">
                        <option value="draft" {{ old('status', $document->status) === 'draft' ? 'selected' : '' }}>Borrador</option>
                        <option value="published" {{ old('status', $document->status) === 'published' ? 'selected' : '' }}>Publicado</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" style="display:flex; align-items:center; gap:0.5rem; margin-top:1.6rem;">
                        <input type="checkbox" name="is_public" value="1" {{ old('is_public', $document->is_public) ? 'checked' : '' }}>
                        Visible al publico
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Contenido</h3>
            <span class="badge badge-blue" id="contentStatus">Sin cambios</span>
        </div>
        <div class="card-body">
            @if($document->type === 'contrato')
            <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius);">
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem;">Variables disponibles — clic para copiar</div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                    @foreach([
                        '{{fecha}}'              => 'Fecha del contrato',
                        '{{nombre}}'             => 'Nombre del cliente',
                        '{{curp}}'               => 'CURP',
                        '{{rfc}}'                => 'RFC',
                        '{{domicilio}}'          => 'Domicilio del cliente',
                        '{{telefono}}'           => 'Teléfono',
                        '{{correo}}'             => 'Correo electrónico',
                        '{{direccion_inmueble}}' => 'Dirección del inmueble',
                        '{{colonia}}'            => 'Colonia del inmueble',
                    ] as $var => $label)
                    <button type="button"
                        onclick="copyVar('{{ $var }}')"
                        title="{{ $label }}"
                        style="font-size: 0.78rem; font-family: monospace; padding: 0.2rem 0.55rem; border: 1px solid var(--border); border-radius: 4px; background: var(--surface); color: var(--text); cursor: pointer;">{{ $var }}</button>
                    @endforeach
                </div>
                <div id="copyFeedback" style="font-size: 0.75rem; color: var(--success); margin-top: 0.4rem; min-height: 1em;"></div>
            </div>
            @endif
            <textarea name="content" id="wysiwygEditor" class="form-textarea" rows="20">{{ old('content', $document->currentVersion?->content) }}</textarea>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Notas del Cambio</h3>
        </div>
        <div class="card-body">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Notas del cambio</label>
                <input type="text" name="change_notes" value="{{ old('change_notes') }}" class="form-input" placeholder="Ej: Actualizacion de clausulas de privacidad">
                <div class="form-hint">Opcional. Describe brevemente que cambio en esta version para llevar un registro.</div>
            </div>
        </div>
    </div>

    </form>

    {{-- Fuera del <form> de arriba a propósito: un <form> anidado
         (Eliminar) es HTML inválido — el navegador fusiona sus campos,
         incl. _method=DELETE, con el externo, y "Guardar Cambios" terminaría
         borrando el documento legal (y todas sus versiones/aceptaciones) en
         vez de guardar (bug real encontrado en rentals/edit, 2026-09-22). --}}
    <div class="form-actions">
        <form method="POST" action="{{ route('admin.legal.destroy', $document) }}" onsubmit="return confirm('Eliminar este documento legal y todas sus versiones?')" style="margin-right:auto;">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
        <a href="{{ route('admin.legal.index') }}" class="btn btn-outline">Cancelar</a>
        <button type="submit" form="legalEditForm" class="btn btn-primary" id="submitBtn">Guardar Cambios</button>
    </div>

{{-- Version History --}}
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h3>Historial de Versiones</h3>
        <span class="badge badge-blue">{{ $document->versions->count() }} versiones</span>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Version</th>
                        <th>Notas</th>
                        <th>Creado por</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($document->versions->sortByDesc('version_number') as $version)
                    <tr>
                        <td style="font-weight:500;">v{{ $version->version_number }}</td>
                        <td class="text-muted">{{ $version->change_notes ?? '-' }}</td>
                        <td class="text-muted">{{ $version->creator?->name ?? 'Sistema' }}</td>
                        <td class="text-muted" style="font-size:0.85rem;">{{ $version->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($version->is_active)
                                <span class="badge badge-green">Activa</span>
                            @else
                                <span class="badge badge-yellow">Anterior</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding:1.5rem;">Sin versiones registradas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Info Footer --}}
<div style="margin-top:1rem; padding:1rem; background:var(--bg); border-radius:var(--radius); font-size:0.82rem; color:var(--text-muted); display:flex; gap:2rem; flex-wrap:wrap;">
    <div>Creado: <strong>{{ $document->created_at->format('d/m/Y H:i') }}</strong></div>
    <div>Version actual: <strong>v{{ $document->currentVersion?->version_number ?? '0' }}</strong></div>
    <div>Total versiones: <strong>{{ $document->versions->count() }}</strong></div>
    <div>Creado por: <strong>{{ $document->creator?->name ?? 'Sistema' }}</strong></div>
</div>
@endsection

@section('scripts')
<script src="/vendor/tinymce/tinymce.min.js"></script>
<script>
    function copyVar(text) {
        navigator.clipboard.writeText(text).then(function() {
            var fb = document.getElementById('copyFeedback');
            if (fb) { fb.textContent = text + ' copiado'; setTimeout(function(){ fb.textContent = ''; }, 1500); }
        });
    }

    var originalContent = @json($document->currentVersion?->content ?? '');
    var contentChanged = false;

    tinymce.init({
        selector: '#wysiwygEditor',
        height: 500,
        license_key: 'gpl',
        branding: false,
        plugins: 'lists link table code fullscreen',
        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link table | code fullscreen',
        menubar: false,
        statusbar: true,
        content_style: 'body { font-family: Inter, system-ui, sans-serif; font-size: 14px; line-height: 1.6; color: #1e293b; padding: 1rem; }',
        setup: function(editor) {
            editor.on('change keyup', function() {
                editor.save();
                var currentContent = editor.getContent();
                var badge = document.getElementById('contentStatus');
                var btn = document.getElementById('submitBtn');

                if (currentContent !== originalContent) {
                    contentChanged = true;
                    badge.textContent = 'Contenido modificado';
                    badge.className = 'badge badge-yellow';
                    btn.textContent = 'Guardar y crear nueva version';
                } else {
                    contentChanged = false;
                    badge.textContent = 'Sin cambios';
                    badge.className = 'badge badge-blue';
                    btn.textContent = 'Guardar Cambios';
                }
            });
        }
    });
</script>
@endsection
