@extends('layouts.app-sidebar')
@section('title', 'Leads')

@section('content')
{{-- Bandeja de leads con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15). La lógica vive en
     el componente Livewire FormSubmissionsTable (sin cambios). --}}
@php
    $porContactarQ = \App\Support\LeadResumen::aplicarBandeja(\App\Models\FormSubmission::query(), 'por_contactar');
    $nPorContactar = (clone $porContactarQ)->count();
    $masViejo = (clone $porContactarQ)->min('created_at');
    $esperaTexto = $masViejo ? \Carbon\Carbon::parse($masViejo)->locale('es')->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) : null;
    $nHoy = \App\Support\LeadResumen::aplicarBandeja(\App\Models\FormSubmission::query(), 'hoy')->count();
    $nLlamar = rescue(fn () => \App\Support\LeadResumen::aplicarBandeja(\App\Models\FormSubmission::query(), 'por_llamar')->count(), 0, false);
    // Mediana de primera respuesta (30 días): misma regla que el tablero Negocio
    $horas = \App\Models\FormSubmission::where('created_at', '>=', now()->subDays(30))->whereNull('duplicate_of_id')->whereNotNull('contacted_at')
        ->get(['created_at', 'contacted_at'])->map(fn ($l) => max(0, $l->created_at->diffInMinutes($l->contacted_at)) / 60)->sort()->values();
    $med = $horas->isEmpty() ? null : $horas[intdiv($horas->count(), 2)];
    $medTxt = $med === null ? '—' : ($med < 1 ? round($med * 60) . ' min' : ($med < 48 ? round($med, 1) . ' h' : round($med / 24, 1) . ' días'));
    $esAdminL = in_array(auth()->user()->role, ['super_admin', 'admin'], true);
    $btnF = 'background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem';
@endphp
<x-ui.franja titulo="Leads" sub="¿A quién le contesto ahora? · en vivo, se actualiza cada 10 segundos">
    <x-slot:derecha>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end">
            <a href="{{ route('admin.form-submissions.rezago') }}" class="ui-pildora" style="{{ $btnF }}">⏳ Ponerse al día</a>
            <a href="{{ route('admin.form-submissions.guias') }}" class="ui-pildora" style="{{ $btnF }}">📘 Guías y herencias</a>
            @if($esAdminL)<a href="{{ route('admin.embudo') }}" class="ui-pildora" style="{{ $btnF }}">📈 Embudo</a>@endif
            <a href="{{ route('admin.form-submissions.create') }}" class="ui-pildora" style="background:var(--ui-acento);color:#fff;text-decoration:none;padding:.4rem .9rem;font-size:.8rem">+ Nuevo lead</a>
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.6rem">
        <x-ui.cifra etiqueta="Por contactar" :valor="$nPorContactar" :color="$nPorContactar ? '#fcd34d' : '#6ee7b7'" :href="route('admin.form-submissions.index', ['bandeja' => 'por_contactar'])">{{ $esperaTexto ? 'el más antiguo espera ' . $esperaTexto : 'nadie esperando' }}</x-ui.cifra>
        <x-ui.cifra etiqueta="Seguimiento hoy" :valor="$nHoy" :color="$nHoy ? '#fca5a5' : '#fff'" :href="route('admin.form-submissions.index', ['bandeja' => 'hoy'])">hoy o vencidos</x-ui.cifra>
        <x-ui.cifra etiqueta="Por llamar" :valor="$nLlamar" color="#93c5fd" :href="route('admin.form-submissions.index', ['bandeja' => 'por_llamar'])">sin WhatsApp</x-ui.cifra>
        <x-ui.cifra etiqueta="Primera respuesta" :valor="$medTxt" :color="$med === null ? '#fff' : ($med <= 1 ? '#6ee7b7' : ($med <= 4 ? '#fcd34d' : '#fca5a5'))">mediana · 30 días · meta &lt; 1 h</x-ui.cifra>
    </div>
</x-ui.franja>

{{-- Reparto automático (2026-12-09): sitio → predios · portales → ventas y rentas (App\Support\RepartoLeads) --}}
@if(in_array(auth()->user()->role, ['super_admin', 'admin'], true))
    @php
        $rep = \App\Models\SiteSetting::first();
        $equipo = \App\Models\User::asignables()->get(['id', 'name']);
        $sinResp = \App\Models\FormSubmission::whereNull('assigned_to')->whereNull('duplicate_of_id')->whereNotIn('status', ['lost', 'won'])->count();
        $nombre = fn ($id) => $equipo->firstWhere('id', $id)?->name ?? 'nadie';
    @endphp
    <details class="ui-tarjeta" style="margin-bottom:1rem;padding:.75rem 1.1rem">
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
