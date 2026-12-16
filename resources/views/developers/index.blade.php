@extends('layouts.app-sidebar')
@section('title', 'Constructoras')

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
.stat-cards { display: flex; gap: 1rem; margin-bottom: 1.25rem; flex-wrap: nowrap; }
.stat-card {
    flex: 1; background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 1rem 1.25rem;
    display: flex; align-items: center; gap: 0.75rem;
}
.stat-icon {
    width: 40px; height: 40px; border-radius: 10px; display: flex;
    align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;
}
.stat-value { font-size: 1.35rem; font-weight: 700; line-height: 1; }
.stat-label { font-size: 0.72rem; color: var(--text-muted); margin-top: 0.15rem; }
.filter-bar {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1rem 1.25rem; margin-bottom: 1.25rem;
}
.filter-bar .filter-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 0.75rem; align-items: end;
}
.filter-bar .filter-actions {
    display: flex; gap: 0.5rem; align-items: end; margin-top: 0.75rem;
}
.avatar-cell .av-sm {
    width: 36px; height: 36px; border-radius: 8px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark, #764ba2));
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 600; font-size: 0.8rem;
}
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Constructoras</div>
            <div class="ui-franja-sub">Cartera de desarrolladoras e inversionistas — a quién le mandamos los predios</div>
        </div>
        <div class="ui-acciones-franja"><div class="action-btns">
        <a href="{{ route('developer-contacts.index') }}" class="btn btn-outline">Ver todos los contactos</a>
        <a href="{{ route('developers.create') }}" class="btn btn-primary">+ Nueva Constructora</a>
    </div></div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
@endif

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(102,126,234,0.1); color:var(--primary);">&#127970;</div>
        <div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">Constructoras</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(34,197,94,0.1); color:var(--success);">&#10003;</div>
        <div><div class="stat-value">{{ $stats['active'] }}</div><div class="stat-label">Activas</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(168,85,247,0.1); color:#a855f7;">&#128100;</div>
        <div><div class="stat-value">{{ $stats['contacts'] }}</div><div class="stat-label">Contactos totales</div></div>
    </div>
</div>

<form method="GET" action="{{ route('developers.index') }}" class="filter-bar">
    <div class="filter-grid">
        <div class="form-group" style="margin:0;">
            <label class="form-label">Buscar</label>
            <input type="text" name="search" class="form-input" value="{{ request('search') }}" placeholder="Nombre, RFC...">
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label">Tipo</label>
            <select name="type" class="form-select">
                <option value="">Todos</option>
                @foreach(\App\Models\DeveloperCompany::TYPES as $val => $label)
                    <option value="{{ $val }}" {{ request('type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label">Estado</label>
            <select name="status" class="form-select">
                <option value="">Todos</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Activo</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactivo</option>
            </select>
        </div>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Buscar</button>
        <a href="{{ route('developers.index') }}" class="btn btn-outline btn-sm">Limpiar</a>
    </div>
</form>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>RFC</th>
                        <th>Contactos</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($companies as $company)
                    <tr>
                        <td class="avatar-cell"><div class="av-sm">{{ strtoupper(substr($company->name, 0, 1)) }}</div></td>
                        <td style="font-weight:500;"><a href="{{ route('developers.show', $company) }}">{{ $company->name }}</a></td>
                        <td style="font-size:0.85rem;">{{ $company->type_label }}</td>
                        <td class="text-muted" style="font-size:0.85rem;">{{ $company->rfc ?: '—' }}</td>
                        <td style="font-size:0.85rem; text-align:center;">{{ $company->contacts_count }}</td>
                        <td>
                            @if($company->status === 'active')
                                <span class="badge badge-green">Activo</span>
                            @else
                                <span class="badge badge-red">Inactivo</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="{{ route('developers.show', $company) }}" class="btn btn-sm btn-outline">Ver</a>
                                <a href="{{ route('developers.edit', $company) }}" class="btn btn-sm btn-outline">Editar</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted" style="padding:2rem;">No hay constructoras registradas todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($companies->hasPages())
        <div style="padding:1rem 1.5rem; border-top:1px solid var(--border);">{{ $companies->links() }}</div>
        @endif
    </div>
</div>
@endsection
