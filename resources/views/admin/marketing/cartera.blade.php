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
<div class="page-header">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">Cartera y nutrición</h1>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0.25rem">Lo que trae de vuelta a quien ya dejó sus datos: permiso para avisarle, artículos de su tema, material de apoyo e inmuebles que le cuadran.</p>
    </div>
    <form method="GET">
        <select name="periodo" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:8px;padding:.4rem .6rem;font-size:.85rem">
            @foreach($periodos as $k => $v)<option value="{{ $k }}" @selected($periodo === $k)>{{ $v }}</option>@endforeach
        </select>
    </form>
</div>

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
            <div style="font-size:.82rem;color:var(--text-muted);margin-top:.2rem">Gente que tocó «WhatsApp» en un artículo ({{ $n($whatsapp['blog']['clics']) }}) o en la ficha de un inmueble ({{ $n($whatsapp['ficha']['clics']) }}). Su mensaje trae «ref: …»: pégalo en la app → 📥 Me escribieron por WhatsApp y queda como lead.</div>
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
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem">
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Envíos</div><div style="{{ $big }}">{{ $n($interesados['envios']) }}</div><div style="{{ $sub }}">inmuebles mandados</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Personas</div><div style="{{ $big }}">{{ $n($interesados['personas']) }}</div><div style="{{ $sub }}">a quienes les llegó</div></div>
    <div class="card" style="{{ $card }};border-left:4px solid #059669"><div style="{{ $lbl }}">Abrieron el inmueble</div><div style="{{ $big }};color:#047857">{{ $n($interesados['clics']) }}</div><div style="{{ $sub }}">pasan a caliente + tarea</div></div>
    <div class="card" style="{{ $card }}"><div style="{{ $lbl }}">Bajas</div><div style="{{ $big }}">{{ $n($interesados['bajas']) }}</div></div>
</div>

<h2 style="font-size:1rem;font-weight:700;margin:1.2rem 0 .5rem">📎 Material de apoyo (dueños que deciden la exclusiva)</h2>
<div class="card" style="overflow-x:auto">
    @if(empty($material))
        <div style="padding:1.5rem;text-align:center;color:var(--text-muted)">Todavía no hay artículos marcados como material de apoyo.</div>
    @else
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
@endsection
