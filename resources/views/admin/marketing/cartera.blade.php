@extends('layouts.app-sidebar')
@section('title', 'Cartera y nutrición')

@section('content')
@php
    $n = fn ($v) => number_format((int) $v);
    $card = 'padding:.8rem 1rem';
    $lbl = 'font-size:.75rem;color:var(--text-muted)';
    $big = 'font-size:1.5rem;font-weight:800';
    $sub = 'font-size:.72rem;color:var(--text-muted)';
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="Cartera y nutrición" sub="Lo que trae de vuelta a quien ya dejó sus datos: permiso para avisarle, artículos de su tema, material de apoyo e inmuebles que le cuadran.">
    <x-slot:derecha>
        <form method="GET" style="margin:0">
            <select name="periodo" onchange="this.form.submit()" style="background:rgba(255,255,255,.1);color:#fff;border:0;border-radius:99px;padding:.4rem .8rem;font-size:.8rem">
                @foreach($periodos as $k => $v)<option value="{{ $k }}" style="color:#0f172a" @selected($periodo === (string) $k)>{{ $v }}</option>@endforeach
            </select>
        </form>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Con permiso para avisarles</div><div class="ui-num sm" style="color:#6ee7b7">{{ $n($cartera['con_permiso']) }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $n($cartera['aceptaron']) }} aceptaron en el periodo</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">En nutrición hoy</div><div class="ui-num sm" style="color:#93c5fd">{{ $n($nutricion['activos']) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">WhatsApp sin registrar</div><div class="ui-num sm" style="color:{{ $whatsapp['sin'] ? '#fcd34d' : '#fff' }}">{{ $n($whatsapp['sin']) }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">de {{ $n($whatsapp['clics']) }} clics</div></div>
    </div>
</x-ui.franja>

<div class="ui-ficha">
@if($modoPrueba)
<div class="card" style="padding:.75rem 1rem;margin-bottom:1rem;border-left:4px solid #6366f1;font-size:.85rem">
    <strong>Modo prueba prendido:</strong> los correos automáticos a leads y clientes se detienen (invitaciones a la cartera, artículos de nutrición, enviar a interesados). Lo que ves aquí por correo es lo que <em>saldría</em>; se activa en Correo → Configuración.
</div>
@endif

{{-- WhatsApp sin registrar --}}
<div class="card" style="padding:1rem;margin-bottom:1rem;border-left:4px solid {{ $whatsapp['sin'] ? '#f59e0b' : '#10b981' }}">
    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <div>
            <div style="font-weight:700">💬 Clics a WhatsApp sin registrar como lead</div>
            <div style="font-size:.82rem;color:var(--text-muted);margin-top:.2rem">Gente que tocó «WhatsApp» en un artículo ({{ $n($whatsapp['blog']['clics']) }}) o en la ficha de un inmueble ({{ $n($whatsapp['ficha']['clics']) }}). Si te escribió, su mensaje trae «ref: …»: pégalo en
                @if(Route::has('movil.whatsapp'))<a href="{{ route('movil.whatsapp') }}" style="color:var(--primary);font-weight:600">📥 Me escribieron por WhatsApp</a>@else la app → 📥 Me escribieron por WhatsApp @endif y queda como lead.
                @if($whatsapp['con_repetidos'])<br><span style="font-size:.76rem">{{ $n($whatsapp['con_repetidos']) }} son de antes del 15 de diciembre, cuando los clics repetidos de una misma persona contaban cada uno: el número real de personas es menor.</span>@endif</div>
        </div>
        <div style="text-align:right">
            <div style="{{ $big }}">{{ $n($whatsapp['sin']) }}</div>
            <div style="{{ $sub }}">de {{ $n($whatsapp['clics']) }} clics</div>
        </div>
    </div>
</div>

<h2 style="font-size:1rem;font-weight:700;margin:1.2rem 0 .5rem">💌 Cartera con permiso — «¿Te aviso de opciones parecidas?»</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem">
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Invitaciones</div><div style="{{ $big }}">{{ $n($cartera['invitaciones']) }}</div><div style="{{ $sub }}">{{ $n($cartera['por_correo']) }} por correo · {{ $n($cartera['por_whatsapp']) }} por WhatsApp</div></div>
    <div class="card" style="{{ $card }};border-left:4px solid #059669"><div style="{{ $lbl }}">Aceptaron</div><div style="{{ $big }};color:#047857">{{ $n($cartera['aceptaron']) }}</div><div style="{{ $sub }}">{{ $n($cartera['no_gracias']) }} dijeron «no, gracias»</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Con permiso hoy</div><div style="{{ $big }}">{{ $n($cartera['con_permiso']) }}</div><div style="{{ $sub }}">salen primero en Enviar a interesados</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">En espera de invitar</div><div style="{{ $big }}">{{ $n($cartera['en_espera']) }}</div><div style="{{ $sub }}">@if($cartera['detenidas']){{ $n($cartera['detenidas']) }} detenidas por modo prueba @else leads contactados de compra o renta @endif</div></div>
</div>

<h2 style="font-size:1rem;font-weight:700;margin:1.2rem 0 .5rem">🌱 Nutrición — un artículo de su tema cada 30 días</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem">
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">En nutrición hoy</div><div style="{{ $big }}">{{ $n($nutricion['activos']) }}</div><div style="{{ $sub }}">{{ $n($nutricion['proximos_7']) }} reciben artículo en 7 días</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Entraron</div><div style="{{ $big }}">{{ $n($nutricion['entraron']) }}</div><div style="{{ $sub }}">en el periodo</div></div>
    <div class="card" style="{{ $card }};border-left:4px solid #059669"><div style="{{ $lbl }}">Volvieron a contestar</div><div style="{{ $big }};color:#047857">{{ $n($nutricion['contestaron']) }}</div><div style="{{ $sub }}">regresan al seguimiento normal</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Bajas / salieron</div><div style="{{ $big }}">{{ $n($nutricion['bajas']) }} / {{ $n($nutricion['salieron_otro']) }}</div><div style="{{ $sub }}">{{ $n($nutricion['articulos']) }} artículos mandados en total</div></div>
</div>

<h2 style="font-size:1rem;font-weight:700;margin:1.2rem 0 .5rem">🏠 Enviar a interesados</h2>
@if(! $interesados['envios'])
<div class="card" style="padding:.9rem 1rem;font-size:.85rem;color:var(--text-muted)">Todavía no lo usas en este periodo. Se manda desde la <strong>ficha de una propiedad → 📣 Enviar a interesados</strong>: el CRM busca a los leads y clientes que le cuadran por operación, tipo y precio, les manda el inmueble por correo y te deja un botón de WhatsApp por persona. Quien lo abre pasa a caliente con tarea para hoy.</div>
@else
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem">
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Envíos</div><div style="{{ $big }}">{{ $n($interesados['envios']) }}</div><div style="{{ $sub }}">inmuebles mandados</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Personas</div><div style="{{ $big }}">{{ $n($interesados['personas']) }}</div><div style="{{ $sub }}">a quienes les llegó</div></div>
    <div class="card" style="{{ $card }};border-left:4px solid #059669"><div style="{{ $lbl }}">Abrieron el inmueble</div><div style="{{ $big }};color:#047857">{{ $n($interesados['clics']) }}</div><div style="{{ $sub }}">pasan a caliente + tarea</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Bajas</div><div style="{{ $big }}">{{ $n($interesados['bajas']) }}</div></div>
</div>
@endif

<h2 style="font-size:1rem;font-weight:700;margin:1.2rem 0 .5rem">📎 Material de apoyo (dueños que deciden la exclusiva)</h2>
<div class="card" style="overflow-x:auto">
    @if(empty($material))
        <div style="padding:1.5rem;text-align:center;color:var(--text-muted)">Todavía no hay artículos marcados como material de apoyo.</div>
    @else
    @if(! collect($material)->sum('enviados'))
        <div style="padding:.75rem 1rem;font-size:.82rem;color:var(--text-muted);border-bottom:1px solid var(--border)">Se manda desde la ficha del lead o del cliente (y en la app) → <strong>📎 Material de apoyo</strong>, cuando ya contestó: una liga personal que te avisa cuando lo abre.</div>
    @endif
    <table style="width:100%;border-collapse:collapse;font-size:.85rem">
        <thead><tr style="text-align:left;color:var(--text-muted);font-size:.75rem"><th style="padding:.6rem 1rem">Artículo</th><th style="padding:.6rem;text-align:right">Mandado</th><th style="padding:.6rem 1rem;text-align:right">Lo abrieron</th></tr></thead>
        <tbody>
        @foreach($material as $m)
            <tr style="border-top:1px solid var(--border)"><td style="padding:.55rem 1rem">{{ $m['titulo'] }}</td><td style="padding:.55rem;text-align:right">{{ $n($m['enviados']) }}</td><td style="padding:.55rem 1rem;text-align:right">{{ $n($m['abiertos']) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
</div>
@endsection
