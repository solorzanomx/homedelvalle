@extends('layouts.portal')
@section('title', 'Mi búsqueda')

{{-- Inicio del comprador (2026-12-03, docs/funcionalidades/portal-clientes.md): inmuebles que le cuadran, sus visitas,
     su búsqueda editable y el aviso de opciones nuevas. Antes: "Tu asesor está configurando tu expediente" y nada más.
     Sin <style> anidado en una sección de estilos: va en el contenido. --}}
@section('content')
@php
    $firstName = mb_convert_case(explode(' ', trim($client->name))[0], MB_CASE_TITLE);
    $tipos = ['Departamento', 'Casa', 'Casa en condominio', 'Terreno', 'Oficina', 'Local'];
@endphp
<style>
.cmp-hero { background:linear-gradient(135deg,#0E304B,#1D4ED8); color:#fff; border-radius:16px; padding:1.3rem 1.4rem; margin-bottom:1.25rem; }
.cmp-hero small { font-size:.68rem; letter-spacing:.1em; text-transform:uppercase; opacity:.75; font-weight:700; }
.cmp-hero h1 { font-size:1.3rem; margin:.25rem 0 .4rem; }
.cmp-sec { background:#fff; border:1px solid var(--border,#e2e8f0); border-radius:14px; margin-bottom:1.25rem; overflow:hidden; }
.cmp-sec > h2 { font-size:.95rem; font-weight:700; margin:0; padding:1rem 1.2rem; border-bottom:1px solid var(--border,#e2e8f0); display:flex; justify-content:space-between; align-items:center; }
.cmp-body { padding:1rem 1.2rem; }
.cmp-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:.9rem; }
.cmp-card { border:1px solid var(--border,#e2e8f0); border-radius:12px; overflow:hidden; text-decoration:none; color:inherit; display:flex; flex-direction:column; transition:box-shadow .15s; }
.cmp-card:hover { box-shadow:0 6px 18px rgba(15,23,42,.08); }
.cmp-card .img { aspect-ratio:4/3; background:#f1f5f9 center/cover no-repeat; position:relative; }
.cmp-card .img span { position:absolute; top:8px; left:8px; background:#16a34a; color:#fff; font-size:.65rem; font-weight:700; padding:2px 7px; border-radius:6px; }
.cmp-card .bd { padding:.7rem .8rem; }
.cmp-card .pr { font-weight:800; font-size:1rem; color:#0E304B; }
.cmp-card .t { font-size:.82rem; font-weight:600; margin:.15rem 0; }
.cmp-card .m { font-size:.74rem; color:var(--text-muted,#64748b); }
.cmp-chip { display:inline-block; font-size:.66rem; background:#eff6ff; color:#1e40af; border-radius:6px; padding:1px 6px; margin:.35rem .2rem 0 0; }
.cmp-visita { display:flex; gap:.8rem; align-items:center; padding:.7rem 0; border-bottom:1px solid var(--border,#e2e8f0); }
.cmp-visita:last-child { border-bottom:0; }
.cmp-visita .fecha { width:52px; text-align:center; flex-shrink:0; border-radius:10px; background:#eff6ff; color:#1D4ED8; padding:.35rem 0; font-weight:800; line-height:1.1; }
.cmp-visita .fecha small { display:block; font-size:.62rem; font-weight:700; text-transform:uppercase; }
.cmp-btn { display:inline-block; font-size:.75rem; font-weight:700; padding:.35rem .7rem; border-radius:8px; border:1px solid #bfdbfe; color:#1D4ED8; text-decoration:none; margin:.3rem .3rem 0 0; }
.cmp-form label { display:block; font-size:.75rem; font-weight:600; color:var(--text-muted,#64748b); margin:.6rem 0 .25rem; }
.cmp-form .fila { display:grid; grid-template-columns:1fr 1fr; gap:.6rem; }
</style>

<div class="cmp-hero">
    <small>Hola, {{ $firstName }}</small>
    <h1>{{ $matches->count() ? 'Encontramos ' . $matches->count() . ($matches->count() === 1 ? ' inmueble que te puede interesar' : ' inmuebles que te pueden interesar') : 'Estamos buscando para ti' }}</h1>
    <div style="font-size:.85rem; opacity:.9;">
        @if($rango) Tu búsqueda: {{ implode(' · ', array_filter([$rango, $client->property_type ? mb_strtolower($client->property_type) : null, $client->zone_of_interest])) }}.
        @else Cuéntanos qué buscas (abajo) y te mostramos lo que cuadra.
        @endif
    </div>
    @if($buyerOperation)
        <a href="{{ route('portal.mi-compra') }}" style="display:inline-block; margin-top:.85rem; background:#fff; color:#1D4ED8; font-weight:700; font-size:.85rem; padding:.55rem 1rem; border-radius:9px;">{{ ($portalBuyerStage ?? null) === 'por_ofertar' ? '📜 Hacer mi oferta' . ($buyerOperation->property ? ' por ' . $buyerOperation->property->title : '') . ' →' : 'Ver mi proceso de compra →' }}</a>
    @endif
</div>

{{-- Visitas --}}
@if($proximas->count() || $pasadas->count())
<div class="cmp-sec" id="visitas">
    <h2>Mis visitas</h2>
    <div class="cmp-body">
        @foreach($proximas as $v)
            <div class="cmp-visita">
                <div class="fecha"><small>{{ $v->scheduled_at->locale('es')->translatedFormat('M') }}</small>{{ $v->scheduled_at->day }}</div>
                <div style="flex:1; min-width:0;">
                    <div style="font-weight:700; font-size:.85rem;">{{ $v->property?->title ?? 'Visita' }}</div>
                    <div class="m" style="font-size:.75rem; color:var(--text-muted);">{{ $v->scheduled_at->locale('es')->translatedFormat('l j \\d\\e F, g:i a') }} · {{ $v->confirmed_at ? 'Confirmada ✓' : 'Por confirmar' }}</div>
                    @if($v->visit_token)
                        @unless($v->confirmed_at)<a class="cmp-btn" href="{{ route('visit.confirm', $v->visit_token) }}">Confirmar</a>@endunless
                        <a class="cmp-btn" href="{{ route('visit.reschedule', $v->visit_token) }}">Cambiar fecha</a>
                    @endif
                </div>
            </div>
        @endforeach
        @foreach($pasadas->take(5) as $v)
            <div class="cmp-visita" style="opacity:.8;">
                <div class="fecha" style="background:#f1f5f9; color:#475569;"><small>{{ $v->scheduled_at->locale('es')->translatedFormat('M') }}</small>{{ $v->scheduled_at->day }}</div>
                <div style="flex:1; min-width:0;">
                    <div style="font-weight:700; font-size:.85rem;">{{ $v->property?->title ?? 'Visita' }}</div>
                    @if($v->feedback_submitted_at)
                        <div style="font-size:.75rem; color:var(--text-muted);">Gracias por tu opinión ✓</div>
                    @elseif($v->visit_token)
                        <a class="cmp-btn" href="{{ route('visit.feedback-form', $v->visit_token) }}">¿Qué te pareció?</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Inmuebles que le cuadran --}}
<div class="cmp-sec">
    <h2>Te pueden interesar <span style="font-size:.72rem; font-weight:500; color:var(--text-muted);">según tu búsqueda</span></h2>
    <div class="cmp-body">
        @if($matches->count())
        <div class="cmp-grid">
            @foreach($matches as $m)
                @php $p = $m['property']; $m2 = $p->construction_area ?: $p->area; @endphp
                <a class="cmp-card" href="{{ $m['url'] }}" target="_blank" rel="noopener">
                    <div class="img" style="background-image:url('{{ $p->cover_photo_url }}');">@if($m['nuevo'])<span>Nuevo</span>@endif</div>
                    <div class="bd">
                        <div class="pr">${{ number_format(\App\Services\InteresadosService::precio($p)) }}</div>
                        <div class="t">{{ \Illuminate\Support\Str::limit($p->title, 60) }}</div>
                        <div class="m">{{ $p->marketColonia?->name ?? $p->colony }}@if($m2) · {{ number_format($m2) }} m²@endif @if($p->bedrooms) · {{ $p->bedrooms }} rec.@endif</div>
                        @foreach($m['motivos'] as $mo)<span class="cmp-chip">{{ $mo }}</span>@endforeach
                    </div>
                </a>
            @endforeach
        </div>
        <p style="font-size:.78rem; color:var(--text-muted); margin:.9rem 0 0;">¿Alguno te gusta? Escríbele a {{ $asesor['nombre'] }} y lo vemos juntos.</p>
        @else
        <p style="font-size:.85rem; color:var(--text-muted); margin:0;">Hoy no tenemos publicado algo que cuadre con tu búsqueda. Activa los avisos y te escribimos en cuanto entre algo así; tu asesor también busca fuera de lo publicado.</p>
        @endif
    </div>
</div>

{{-- Mi búsqueda --}}
<div class="cmp-sec" id="busqueda">
    <h2>Mi búsqueda</h2>
    <form method="POST" action="{{ route('portal.busqueda.guardar') }}" class="cmp-body cmp-form">
        @csrf
        <div class="fila">
            <div><label>Desde</label><input type="text" inputmode="numeric" name="budget_min" class="form-input" value="{{ $client->budget_min ? number_format($client->budget_min) : '' }}" placeholder="Ej. 3,500,000"></div>
            <div><label>Hasta</label><input type="text" inputmode="numeric" name="budget_max" class="form-input" value="{{ $client->budget_max ? number_format($client->budget_max) : '' }}" placeholder="Ej. 5,000,000"></div>
        </div>
        <label>Tipo de inmueble</label>
        <select name="property_type" class="form-input">
            <option value="">Cualquiera</option>
            @foreach($tipos as $t)<option value="{{ $t }}" @selected(\App\Services\InteresadosService::familia($client->property_type) && \App\Services\InteresadosService::familia($client->property_type) === \App\Services\InteresadosService::familia($t) && ($client->property_type === $t || $t !== 'Casa en condominio'))>{{ $t }}</option>@endforeach
        </select>
        <label>Colonias que te interesan</label>
        <input type="text" name="zone_of_interest" class="form-input" value="{{ $client->zone_of_interest }}" placeholder="Ej. Del Valle, Narvarte, Portales">
        <label style="margin-top:.9rem;">Avísame cuando entre algo así</label>
        <label style="display:flex; gap:.5rem; align-items:center; font-weight:500; color:inherit; margin:.2rem 0;"><input type="checkbox" name="avisar_correo" value="1" @checked($avisos['email']) @disabled(! $client->email)> Por correo</label>
        <label style="display:flex; gap:.5rem; align-items:center; font-weight:500; color:inherit; margin:.2rem 0;"><input type="checkbox" name="avisar_whatsapp" value="1" @checked($avisos['whatsapp']) @disabled(! ($client->whatsapp ?: $client->phone))> Por WhatsApp</label>
        <button type="submit" class="btn btn-primary" style="margin-top:.9rem;">Guardar mi búsqueda</button>
    </form>
</div>

{{-- Asesor --}}
<div class="cmp-sec">
    <div class="cmp-body" style="display:flex; align-items:center; gap:.9rem;">
        <div style="width:44px; height:44px; border-radius:50%; background:#0E304B; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700;">{{ $asesor['inicial'] }}</div>
        <div style="flex:1;"><div style="font-weight:700;">{{ $asesor['nombre'] }}</div><div style="font-size:.75rem; color:var(--text-muted);">Tu asesor · Home del Valle</div></div>
        @if($asesor['wa'])<a href="{{ $asesor['wa'] }}" target="_blank" rel="noopener" class="btn" style="background:#16a34a; color:#fff;">WhatsApp</a>@endif
    </div>
</div>
@endsection
