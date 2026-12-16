@extends('layouts.app-sidebar')
@section('title', 'Campañas de Blog')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Campañas de Blog</div>
            <div class="ui-franja-sub">Brief → mapa de temas → borradores con IA → tu OK → publicación automática</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.blog-campaigns.create') }}" class="btn btn-primary">+ Nueva campaña</a></div>
    </div>
</div>

@if(session('success'))<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;color:#065f46;font-size:0.85rem">{{ session('success') }}</div>@endif

{{-- Autor de los artículos (2026-12-13, docs/funcionalidades/blog-autor-y-compartidos.md) --}}
@php
    $baId = \App\Support\BlogAutor::id();
    $baUser = $baId ? \App\Models\User::find($baId) : null;
    $baPorAutor = \App\Support\BlogAutor::porAutor();
@endphp
<div class="card" style="margin-bottom:1rem;padding:1rem 1.25rem;">
    <div style="font-weight:700;margin-bottom:.25rem;">✍️ Autor de los artículos</div>
    <p style="font-size:.82rem;color:var(--text-muted);margin:0 0 .6rem;">Quién firma el blog (con su foto y su presentación, al final de cada artículo). Debe ser el perfil del broker, no la cuenta de administración del CRM.</p>
    @unless($baUser)<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.5rem .7rem;margin-bottom:.6rem;font-size:.82rem;color:#92400e;">Aún no hay autor elegido: los borradores se crean a nombre de la primera cuenta «admin».</div>@endunless
    <form method="POST" action="{{ route('admin.blog-campaigns.autor') }}" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;">
        @csrf
        <label style="font-size:.78rem;">Perfil<br>
            <select name="user_id" class="form-select" style="min-width:220px;">
                @foreach(\App\Models\User::asignables()->get() as $u)
                    <option value="{{ $u->id }}" @selected($baId === $u->id)>{{ trim($u->name . ' ' . $u->last_name) }}{{ $u->avatar_path ? '' : ' (sin foto)' }}</option>
                @endforeach
            </select></label>
        <label style="font-size:.78rem;flex:1;min-width:240px;">Cómo se presenta<br>
            <input type="text" name="title" class="form-input" value="{{ $baUser?->title }}" placeholder="Broker en Benito Juárez · 15 años de experiencia"></label>
        <button class="btn btn-primary">Guardar</button>
    </form>
    @if($baUser && $baPorAutor->where('user.id', '!=', $baUser->id)->isNotEmpty())
    <div style="margin-top:.75rem;font-size:.82rem;">
        <div style="font-weight:600;margin-bottom:.25rem;">Artículos firmados por otro perfil</div>
        @foreach($baPorAutor->where('user.id', '!=', $baUser->id) as $r)
            <form method="POST" action="{{ route('admin.blog-campaigns.autor.reasignar') }}" style="display:flex;gap:.5rem;align-items:center;margin:.2rem 0;" onsubmit="return confirm('¿Pasar {{ $r['n'] }} artículos de {{ e($r['user']->name) }} a {{ e($baUser->name) }}?');">
                @csrf <input type="hidden" name="de" value="{{ $r['user']->id }}">
                <span>{{ trim($r['user']->name . ' ' . $r['user']->last_name) }}: <strong>{{ $r['n'] }}</strong></span>
                <button class="btn btn-outline btn-sm">Pasarlos a {{ $baUser->name }}</button>
            </form>
        @endforeach
    </div>
    @endif
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Campaña</th><th>Estado</th><th>Cadencia</th><th>Temas</th><th>Posts</th><th></th></tr></thead>
            <tbody>
                @forelse($campaigns as $c)
                @php $t = collect($c->topics ?? []); @endphp
                <tr>
                    <td style="font-weight:600">{{ $c->name }}</td>
                    <td><span class="badge {{ ['active'=>'badge-green','draft'=>'badge-yellow','paused'=>'','done'=>'badge-blue'][$c->status] ?? '' }}">{{ ['active'=>'Activa','draft'=>'Borrador','paused'=>'Pausada','done'=>'Terminada'][$c->status] ?? $c->status }}</span></td>
                    <td>{{ $c->posts_per_week }}/semana</td>
                    <td>{{ $t->where('status','pending')->count() }} pendientes · {{ $t->where('status','generated')->count() }} generados</td>
                    <td>{{ $c->posts_count }}</td>
                    <td><a href="{{ route('admin.blog-campaigns.show', $c) }}" class="btn btn-outline" style="padding:0.3rem 0.8rem;font-size:0.8rem">Abrir</a></td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-muted)">Sin campañas aún — crea la de lanzamiento.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
