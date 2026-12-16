@extends('layouts.app-sidebar')
@section('title', 'Editar cláusulas — ' . $documentTitle)

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
.clause-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; margin-bottom: 1rem; }
.clause-card label { display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.4rem; }
.clause-card textarea { width: 100%; min-height: 110px; padding: 0.6rem 0.75rem; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 0.85rem; line-height: 1.5; background: var(--bg,#fff); color: var(--text); resize: vertical; }
.clause-hint { font-size: 0.72rem; color: var(--text-muted); margin-top: 0.4rem; }
@endsection

@section('content')
<div style="margin-bottom:1.25rem;">
    <h2 style="margin:0;font-size:1.3rem;">&#9998; Editar cláusulas — {{ $documentTitle }}</h2>
    <p style="margin:0.2rem 0 0;color:var(--text-muted);font-size:0.85rem;">
        Estas {{ count($clauses) }} cláusulas se usan en todo documento que se genere de aquí en adelante — no afecta a documentos ya generados.
        @if($lastUpdated)
            Última edición: {{ $lastUpdated->updated_at->format('d/m/Y H:i') }}{{ $lastUpdated->updatedBy ? ' por ' . $lastUpdated->updatedBy->name : '' }}.
        @endif
    </p>
</div>

@if(session('success'))
<div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
@endif

@if(! empty($revisionDigital))
{{-- Revisión de documentos en digital (2026-12-06): sus 2 cláusulas solo se usan cuando el notario las validó --}}
<div style="background:{{ $revisionDigital['validadas'] ? '#f0fdf4' : '#eff6ff' }};border:1px solid {{ $revisionDigital['validadas'] ? '#bbf7d0' : '#bfdbfe' }};border-radius:10px;padding:.85rem 1rem;margin-bottom:1.25rem;font-size:.84rem;">
    <strong>Revisión de documentos en digital</strong> — las cláusulas «Revisión digital: confidencialidad» y «Revisión digital: avisos en el Registro Público» (abajo) solo se imprimen en las ofertas que marquen «el comprador revisará los documentos en digital».
    @if($revisionDigital['validadas'])
        <div style="margin-top:.4rem;color:#166534;">✓ Validadas por el notario: ya se pueden usar en las ofertas.</div>
    @else
        <div style="margin-top:.4rem;color:#1e3a8a;">Pendiente: revísalas con tu notario o abogado (y ajústalas aquí si hace falta) y luego márcalas como validadas.</div>
    @endif
    <form method="POST" action="{{ route('admin.documentos.oferta-compra.revision-validada') }}" style="margin-top:.5rem;">@csrf
        <input type="hidden" name="validadas" value="{{ $revisionDigital['validadas'] ? 0 : 1 }}">
        <button type="submit" class="btn btn-sm {{ $revisionDigital['validadas'] ? 'btn-outline' : 'btn-primary' }}"
            onclick="return confirm({{ json_encode($revisionDigital['validadas'] ? '¿Dejar de usar las cláusulas de revisión digital?' : '¿Confirmas que tu notario o abogado ya validó estas 2 cláusulas?') }})">
            {{ $revisionDigital['validadas'] ? 'Quitar validación' : '✓ Mi notario ya las validó' }}</button>
    </form>
</div>
@endif

<div class="alert" style="background:#fffbeb;border:1px solid #fde68a;color:#78350f;padding:.75rem 1rem;border-radius:8px;margin-bottom:1.25rem;font-size:.82rem;">
    &#9888;&#65039; {{ $legalHint ?? 'Se recomienda que un abogado revise cualquier cambio a estas cláusulas antes de usarlas con clientes reales.' }}
    Puedes usar <code>&lt;strong&gt;texto&lt;/strong&gt;</code> para negritas.
    @if($tokenHint ?? null) {{ $tokenHint }} @endif
</div>

<form method="POST" action="{{ $updateRoute }}">
    @csrf
    @foreach($clauses as $clause)
    <div class="clause-card">
        <label for="clause-{{ $clause['key'] }}">{{ $clause['label'] }}</label>
        <textarea id="clause-{{ $clause['key'] }}" name="{{ $clause['key'] }}">{{ old($clause['key'], $clause['value']) }}</textarea>
        @if($clause['key'] === 'vigencia')
        <p class="clause-hint">Tokens disponibles: <code>@{{vigencia_dias}}</code>, <code>@{{vigencia_hasta}}</code></p>
        @endif
        @if($clause['key'] === 'comision')
        <p class="clause-hint">Token disponible: <code>@{{comision_pct}}</code></p>
        @endif
    </div>
    @endforeach

    <div style="display:flex;gap:.6rem;">
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
        <a href="{{ route('admin.documentos.index') }}" class="btn btn-outline">Cancelar</a>
    </div>
</form>
@endsection
