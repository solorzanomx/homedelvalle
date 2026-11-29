{{-- Inventario fotográfico de entrega (renta) — 2026-11-29, docs/funcionalidades/inventario-fotografico.md
     Anexo del Inventario de Entrega. Firman propietario e inquilino directamente (como el inventario escrito). --}}
@php
    include(resource_path('views/pdf/_brand_data.php'));
    $fecha = $inv->closed_at ?? now();
    $fechaTxt = $fecha->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    $borrador = ! $inv->cerrado();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $inv->folio() }} — Inventario fotográfico</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $brandFontB64 }}') format('woff2'); }
@endif
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
@page { size: 215.9mm 279.4mm; margin: 14mm 0 18mm 0; }
@page :first { margin-top: 0; }
html, body { font-family: 'Inter', -apple-system, Arial, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.5; }
* { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

.doc-hd { background: var(--hdv-navy); padding: 0 40px; height: 52px; display: flex; align-items: center; justify-content: space-between; border-bottom: 4px solid var(--hdv-accent); }
.doc-hd img { height: 19px; width: auto; display: block; }
.doc-hd-tag { font-size: 8px; text-transform: uppercase; letter-spacing: 1.5px; color: rgba(199,210,254,.75); font-weight: 600; text-align: right; }
.doc-hd-folio { font-size: 8px; color: rgba(255,255,255,.45); margin-top: 2px; text-align: right; }

.wrap { padding: 18px 40px 0; }
.titulo { font-size: 19px; font-weight: 800; color: var(--hdv-navy); letter-spacing: -.3px; }
.sub { font-size: 10px; color: #64748B; margin-top: 2px; }
.borrador { display: inline-block; margin-top: 8px; border: 1px solid #f59e0b; color: #b45309; font-size: 9px; font-weight: 700; padding: 3px 8px; border-radius: 4px; letter-spacing: 1px; text-transform: uppercase; }

.partes { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #E2E8F0; border-radius: 8px; margin-top: 14px; }
.parte { padding: 10px 14px; border-right: 1px solid #E2E8F0; border-bottom: 1px solid #E2E8F0; }
.parte:nth-child(2n) { border-right: none; }
.parte.full { grid-column: 1 / -1; border-right: none; }
.parte:last-child, .parte.last { border-bottom: none; }
.lbl { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1.3px; color: #94A3B8; font-weight: 700; }
.val { font-size: 10.5px; font-weight: 600; color: var(--hdv-navy); margin-top: 1px; }

.intro { font-size: 9.5px; color: #475569; margin-top: 12px; line-height: 1.6; }

.esp { margin-top: 18px; break-inside: auto; }
.esp-hd { display: flex; justify-content: space-between; align-items: baseline; border-bottom: 2px solid var(--hdv-navy); padding-bottom: 4px; margin-bottom: 8px; break-after: avoid; }
.esp-nom { font-size: 12px; font-weight: 800; color: var(--hdv-navy); }
.esp-cnt { font-size: 8.5px; color: #94A3B8; }
.esp-nota { font-size: 9.5px; color: #334155; background: #F8FAFC; border-left: 3px solid var(--hdv-accent); padding: 6px 10px; margin-bottom: 8px; break-after: avoid; }
.adenda { font-size: 8px; font-weight: 700; color: #b45309; text-transform: uppercase; letter-spacing: 1px; margin-left: 6px; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.foto { break-inside: avoid; border: 1px solid #E2E8F0; border-radius: 6px; overflow: hidden; }
.foto .img { height: 210px; background: #F1F5F9 center/cover no-repeat; }
.foto .pie { padding: 5px 8px; font-size: 8.5px; color: #475569; display: flex; gap: 6px; }
.foto .num { font-weight: 800; color: var(--hdv-navy); white-space: nowrap; }

.firmas-pag { break-before: page; padding: 10px 40px 0; }
.firmas { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 70px; }
.firma { text-align: center; }
.firma .linea { border-top: 1px solid #1e293b; padding-top: 6px; font-size: 9.5px; font-weight: 700; color: var(--hdv-navy); }
.firma .rol { font-size: 8px; text-transform: uppercase; letter-spacing: 1.2px; color: #94A3B8; margin-top: 2px; }
.legal { font-size: 9px; color: #475569; line-height: 1.65; }
.review { margin-top: 18px; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px 14px; font-size: 9.5px; }

</style>
</head>
<body>


<div class="doc-hd">
    <div>@if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">@else<span style="color:#fff;font-weight:800;">Home del Valle</span>@endif</div>
    <div><div class="doc-hd-tag">Inventario fotográfico de entrega</div><div class="doc-hd-folio">{{ $inv->folio() }} · {{ $fechaTxt }}</div></div>
</div>

<div class="wrap">
    <div class="titulo">Anexo fotográfico del Inventario de Entrega</div>
    <div class="sub">{{ $inmueble }}</div>
    @if($borrador)<div class="borrador">Borrador — sin cerrar</div>@endif

    <div class="partes">
        <div class="parte"><div class="lbl">Arrendador</div><div class="val">{{ $arrendador }}</div></div>
        <div class="parte"><div class="lbl">Arrendatario</div><div class="val">{{ $arrendatario }}</div></div>
        @if($coArrendatario)
        <div class="parte full"><div class="lbl">Co-arrendatario</div><div class="val">{{ $coArrendatario }}</div></div>
        @endif
        <div class="parte last"><div class="lbl">Fecha del inventario</div><div class="val">{{ $fechaTxt }}</div></div>
        <div class="parte last"><div class="lbl">Contenido</div><div class="val">{{ count($espacios) }} espacios · {{ $totalFotos }} fotografías</div></div>
    </div>

    <p class="intro">
        Las fotografías siguientes registran el estado en que se entrega el inmueble al arrendatario en la fecha indicada, como
        complemento del Inventario de Entrega. Cada fotografía está numerada; las notas describen el estado observado en el recorrido.
        @if($inv->notas) {{ $inv->notas }} @endif
    </p>

    @foreach($espacios as $e)
    <div class="esp">
        <div class="esp-hd">
            <span class="esp-nom">{{ $e['nombre'] }}@if($e['es_adenda'])<span class="adenda">Adenda</span>@endif</span>
            <span class="esp-cnt">{{ count($e['fotos']) }} {{ count($e['fotos']) == 1 ? 'foto' : 'fotos' }}</span>
        </div>
        @if($e['nota'])<div class="esp-nota">{{ $e['nota'] }}</div>@endif
        @if(count($e['fotos']))
        <div class="grid">
            @foreach($e['fotos'] as $f)
            <div class="foto">
                <div class="img" style="background-image:url('{{ $f['src'] }}')"></div>
                <div class="pie"><span class="num">Foto {{ $f['n'] }}</span><span>{{ $f['nota'] }}@if($f['adenda']) <span class="adenda">Adenda {{ $f['adenda'] }}</span>@endif</span></div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endforeach
</div>

<div class="firmas-pag">
    <div class="esp-hd"><span class="esp-nom">Conformidad</span></div>
    <p class="legal">
        Las partes reconocen que las {{ $totalFotos }} fotografías de este anexo corresponden al inmueble ubicado en {{ $inmueble }}
        y reflejan el estado en que se entrega al arrendatario el {{ $fechaTxt }}. Este anexo forma parte del Inventario de Entrega
        y servirá como referencia al término del arrendamiento, salvo el desgaste natural por el uso normal del inmueble.
    </p>

    @if($inv->reviewed_at)
    <div class="review">
        <div class="lbl">Revisión del arrendatario en su Portal</div>
        <div class="val">{{ \App\Models\RentalInventory::REVIEW[$inv->review_status] ?? $inv->review_status }} · {{ $inv->reviewed_at->format('d/m/Y H:i') }}</div>
        @if($inv->review_notes)<div style="margin-top:4px;color:#334155;">{{ $inv->review_notes }}</div>@endif
    </div>
    @endif

    <div class="firmas">
        <div class="firma"><div class="linea">{{ $arrendador }}</div><div class="rol">Arrendador</div></div>
        <div class="firma"><div class="linea">{{ $arrendatario }}</div><div class="rol">Arrendatario</div></div>
        @if($coArrendatario)
        <div class="firma"><div class="linea">{{ $coArrendatario }}</div><div class="rol">Co-arrendatario</div></div>
        @endif
    </div>
</div>

</body>
</html>
