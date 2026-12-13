@extends('layouts.app-sidebar')
@section('title', 'Leads & Formularios')

@section('content')
<div class="page-header">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">Leads & Formularios</h1>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0.25rem">Solicitudes recibidas en tiempo real</p>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="{{ route('admin.form-submissions.rezago') }}" class="btn btn-outline">⏳ Ponerse al día</a>
        <a href="{{ route('admin.form-submissions.guias') }}" class="btn btn-outline">📘 Guías y herencias</a>
        @if(in_array(auth()->user()->role, ['super_admin', 'admin'], true))<a href="{{ route('admin.embudo') }}" class="btn btn-outline">📈 Embudo por canal</a>@endif
        <a href="{{ route('admin.form-submissions.create') }}" class="btn btn-primary">+ Nuevo Lead</a>
    </div>
</div>

{{-- Reparto automático (2026-12-09): sitio → predios · portales → ventas y rentas (App\Support\RepartoLeads) --}}
@if(in_array(auth()->user()->role, ['super_admin', 'admin'], true))
    @php
        $rep = \App\Models\SiteSetting::first();
        $equipo = \App\Models\User::asignables()->get(['id', 'name']);
        $sinResp = \App\Models\FormSubmission::whereNull('assigned_to')->whereNull('duplicate_of_id')->whereNotIn('status', ['lost', 'won'])->count();
        $nombre = fn ($id) => $equipo->firstWhere('id', $id)?->name ?? 'nadie';
    @endphp
    <details class="card" style="margin-bottom:1rem;padding:.7rem 1rem">
        <summary style="cursor:pointer;font-size:.85rem">
            <strong>🔀 Reparto automático</strong>
            <span style="color:var(--text-muted)"> · Sitio y blog → {{ $nombre($rep?->leads_sitio_user_id) }} · Portales → {{ $nombre($rep?->leads_portales_user_id) }}</span>
        </summary>
        <form method="POST" action="{{ route('admin.form-submissions.reparto') }}" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;margin-top:.7rem;font-size:.82rem">@csrf
            <label>Leads del sitio (formularios, blog, herramientas, cartas)<br>
                <select name="leads_sitio_user_id" style="min-width:200px">
                    <option value="">Sin asignar</option>
                    @foreach($equipo as $u)<option value="{{ $u->id }}" @selected($rep?->leads_sitio_user_id == $u->id)>{{ $u->name }}</option>@endforeach
                </select></label>
            <label>Preguntas por un inmueble (portales y fichas del sitio)<br>
                <select name="leads_portales_user_id" style="min-width:200px">
                    <option value="">Sin asignar</option>
                    @foreach($equipo as $u)<option value="{{ $u->id }}" @selected($rep?->leads_portales_user_id == $u->id)>{{ $u->name }}</option>@endforeach
                </select></label>
            @if($sinResp)
                <label style="display:flex;gap:.35rem;align-items:center"><input type="checkbox" name="aplicar" value="1"> Asignar también los {{ $sinResp }} leads abiertos sin responsable</label>
            @endif
            <button class="btn btn-primary" style="font-size:.8rem">Guardar</button>
        </form>
        <p style="font-size:.75rem;color:var(--text-muted);margin:.5rem 0 0">Se asigna al llegar. Las altas manuales y las de la app quedan con quien las crea. Si la persona vuelve a escribir, conserva su responsable.</p>
    </details>
@endif

<livewire:admin.form-submissions-table />
@endsection
