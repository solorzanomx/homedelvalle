{{-- Portada de la Opinión de Valor (rediseño 2026-12-15). Documento aparte: App\Support\OpinionValorPdf la imprime sin
     márgenes ni encabezado y la une al cuerpo. Datos: _pdf_datos.php (los mismos del cuerpo). --}}
@php include(resource_path('views/admin/valuations/_pdf_datos.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $folio }} — Portada</title>
<style>
{!! $brandCssVars !!}
@if($b64Inter)
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $b64Inter }}') format('woff2'); }
@endif
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
@page { size: A4 portrait; margin: 0; }
html, body { width: 210mm; height: 297mm; font-family: 'Inter', Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { background: var(--hdv-navy); color: #fff; position: relative; overflow: hidden; }

/* Chevron de la casa (mismo trazo que la franja del CRM), muy tenue */
.chev { position: absolute; right: -40mm; top: 18mm; width: 170mm; opacity: .5; }

.top { position: absolute; top: 18mm; left: 18mm; right: 18mm; display: flex; justify-content: space-between; align-items: center; }
.top img { height: 26px; }
.top .conf { font-size: 8px; letter-spacing: 2.5px; text-transform: uppercase; color: rgba(255,255,255,.55); font-weight: 600; }

.titulo { position: absolute; top: 44mm; left: 18mm; right: 18mm; }
.eyebrow { display: inline-block; font-size: 9px; letter-spacing: 3px; text-transform: uppercase; font-weight: 700; color: #93c5fd; margin-bottom: 9px; }
.eyebrow::before { content: ''; display: inline-block; width: 26px; height: 2px; background: var(--hdv-accent); vertical-align: middle; margin-right: 10px; }
h1 { font-size: 40px; line-height: 1.05; font-weight: 800; letter-spacing: -1.2px; }
.dir { font-size: 15px; font-weight: 600; margin-top: 14px; line-height: 1.35; max-width: 150mm; }
.dir-sub { font-size: 10.5px; color: rgba(255,255,255,.62); margin-top: 4px; }
.para { margin-top: 12px; font-size: 10.5px; color: rgba(255,255,255,.8); }
.para strong { color: #fff; }

.foto { position: absolute; top: 110mm; left: 18mm; right: 18mm; height: 104mm; border-radius: 14px; overflow: hidden; background: var(--hdv-navy-2); box-shadow: 0 20px 40px -20px rgba(0,0,0,.6); }
.foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
.foto .ph { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: rgba(255,255,255,.7); }
.foto .ph b { font-size: 20px; color: #fff; }
.pill { position: absolute; left: 12px; top: 12px; font-size: 9px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; padding: 5px 11px; border-radius: 99px; }

.precio { position: absolute; top: 226mm; left: 18mm; right: 18mm; display: flex; gap: 10mm; align-items: flex-end; }
.precio .lbl { font-size: 8.5px; letter-spacing: 2px; text-transform: uppercase; color: #93c5fd; font-weight: 700; margin-bottom: 6px; }
.precio .num { font-size: 46px; font-weight: 800; letter-spacing: -1.8px; line-height: 1; }
.precio .num small { font-size: 13px; font-weight: 600; color: rgba(255,255,255,.55); letter-spacing: 0; margin-left: 4px; }
.precio .rango { margin-left: auto; text-align: right; font-size: 10px; color: rgba(255,255,255,.7); line-height: 1.6; }
.precio .rango b { color: #fff; font-size: 12px; }

.pie { position: absolute; bottom: 16mm; left: 18mm; right: 18mm; display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; border-top: 1px solid rgba(255,255,255,.14); padding-top: 9mm; }
.pie div { padding-right: 6px; }
.pie .k { font-size: 7.5px; letter-spacing: 1.6px; text-transform: uppercase; color: rgba(255,255,255,.5); font-weight: 700; margin-bottom: 4px; }
.pie .v { font-size: 10.5px; font-weight: 700; line-height: 1.35; }
.pie .v span { display: block; font-weight: 400; color: rgba(255,255,255,.62); font-size: 9.5px; }
</style>
</head>
<body>
<svg class="chev" viewBox="0 0 200 160" fill="none"><path d="M10 150 V70 L100 12 L190 70 V150" stroke="#2563eb" stroke-opacity=".35" stroke-width="16"/><path d="M48 150 V88 L100 54 L152 88 V150" stroke="#2563eb" stroke-opacity=".18" stroke-width="10"/></svg>

<div class="top">
    @if($logoSrcLight)<img src="{{ $logoSrcLight }}" alt="{{ $siteName }}">@elseif($logoSrc)<img src="{{ $logoSrc }}" alt="{{ $siteName }}">@else<strong>Home del Valle</strong>@endif
    <span class="conf">Documento confidencial</span>
</div>

<div class="titulo">
    <div class="eyebrow">Opinión de valor</div>
    <h1>¿Cuánto vale<br>tu inmueble hoy?</h1>
    <div class="dir">{{ $addressDisplay }}</div>
    <div class="dir-sub">{{ $typeLabel }} · {{ $colonia }} · Benito Juárez, CDMX</div>
    @if($propietarioNombre)<div class="para">Preparada para <strong>{{ $propietarioNombre }}</strong></div>@endif
</div>

<div class="foto">
    @if($fotoPortada)
        <img src="{{ $fotoPortada }}" alt="">
    @elseif($mapUrl)
        <img src="{{ $mapUrl }}" alt="">
    @else
        <div class="ph"><b>{{ $colonia }}</b>Benito Juárez · CDMX</div>
    @endif
    @if($diagLabel)<span class="pill" style="background:{{ $diagColor[0] }};color:{{ $diagColor[1] }}">{{ $diagLabel }}</span>@endif
</div>

@if($sug)
<div class="precio">
    <div>
        <div class="lbl">Precio de salida recomendado</div>
        <div class="num">{{ $fmt($sug) }}<small>MXN</small></div>
    </div>
    @if($low && $high)
    <div class="rango">Valor de mercado estimado<br><b>{{ $fmt($low) }} – {{ $fmt($high) }}</b></div>
    @endif
</div>
@endif

<div class="pie">
    <div><div class="k">Folio</div><div class="v">{{ $folio }}</div></div>
    <div><div class="k">Fecha</div><div class="v">{{ $today }}</div></div>
    <div><div class="k">Vigencia</div><div class="v">90 días<span>hasta el {{ $validity }}</span></div></div>
    <div><div class="k">Tu asesor</div><div class="v">{{ $asesor['nombre'] }}<span>{{ $asesor['tel'] }}</span></div></div>
</div>
</body>
</html>
