{{-- Recibo de pago de un trato de renta (depósito, primer mes…) — 2026-11-29, docs/funcionalidades/trato-renta-pendientes-y-cobros.md --}}
@php include(resource_path('views/pdf/_brand_data.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $folio }} — Recibo de pago</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $brandFontB64 }}') format('woff2'); }
@endif
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
@page { size: 215.9mm 279.4mm; margin: 0; }
html, body { font-family: 'Inter', -apple-system, Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.6; }
* { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
.hd { background: var(--hdv-navy); padding: 0 48px; height: 52px; display: flex; align-items: center; justify-content: space-between; border-bottom: 4px solid var(--hdv-accent); }
.hd img { height: 19px; display: block; }
.hd-tag { font-size: 8px; text-transform: uppercase; letter-spacing: 1.5px; color: rgba(199,210,254,.75); font-weight: 600; text-align: right; }
.hd-folio { font-size: 8px; color: rgba(255,255,255,.45); margin-top: 2px; text-align: right; }
.wrap { padding: 36px 48px; }
h1 { font-size: 20px; font-weight: 800; color: var(--hdv-navy); letter-spacing: -.3px; }
.monto { margin: 22px 0; border: 1px solid #E2E8F0; border-radius: 8px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; }
.monto .n { font-size: 26px; font-weight: 800; color: var(--hdv-navy); font-feature-settings: "tnum"; }
.monto .l { font-size: 10px; color: #64748B; max-width: 55%; text-align: right; }
.texto { font-size: 11.5px; line-height: 1.8; text-align: justify; }
.datos { margin-top: 20px; border: 1px solid #E2E8F0; border-radius: 8px; display: grid; grid-template-columns: 1fr 1fr; }
.dato { padding: 10px 14px; border-bottom: 1px solid #E2E8F0; }
.dato:nth-child(odd) { border-right: 1px solid #E2E8F0; }
.dato:nth-last-child(-n+2) { border-bottom: none; }
.lbl { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1.3px; color: #94A3B8; font-weight: 700; }
.val { font-size: 10.5px; font-weight: 600; color: var(--hdv-navy); }
.firma { width: 300px; margin: 90px auto 0; text-align: center; }
.firma .linea { border-top: 1px solid #1e293b; padding-top: 6px; font-weight: 700; color: var(--hdv-navy); }
.firma .rol { font-size: 8px; text-transform: uppercase; letter-spacing: 1.2px; color: #94A3B8; }
.pie { position: absolute; bottom: 24px; left: 48px; right: 48px; border-top: 1px solid #E2E8F0; padding-top: 8px; font-size: 8px; color: #94A3B8; display: flex; justify-content: space-between; }
</style>
</head>
<body>
<div class="hd">
    <div>@if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">@else<span style="color:#fff;font-weight:800;">Home del Valle</span>@endif</div>
    <div><div class="hd-tag">Recibo de pago · Arrendamiento</div><div class="hd-folio">{{ $folio }} · {{ $cobro->fecha->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div></div>
</div>
<div class="wrap">
    <h1>Recibo de pago</h1>

    <div class="monto">
        <div class="n">${{ number_format((float) $cobro->monto, 2) }} <span style="font-size:11px;color:#64748B;">MXN</span></div>
        <div class="l">{{ $montoLetras }}</div>
    </div>

    <p class="texto">
        Recibí de <strong>{{ $paga }}</strong> la cantidad de <strong>${{ number_format((float) $cobro->monto, 2) }}</strong>
        ({{ $montoLetras }}) por concepto de <strong>{{ mb_strtolower($concepto) }}</strong> del arrendamiento del inmueble ubicado en
        {{ $inmueble }}, pagada mediante {{ mb_strtolower($metodo) }} el {{ $cobro->fecha->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}.
        @if($cobro->nota) {{ $cobro->nota }} @endif
    </p>

    <div class="datos">
        <div class="dato"><div class="lbl">Concepto</div><div class="val">{{ $concepto }}</div></div>
        <div class="dato"><div class="lbl">Forma de pago</div><div class="val">{{ $metodo }}</div></div>
        <div class="dato"><div class="lbl">Paga</div><div class="val">{{ $paga }}</div></div>
        <div class="dato"><div class="lbl">Recibe</div><div class="val">{{ $recibeNombre }}</div></div>
    </div>

    <div class="firma"><div class="linea">{{ $recibeNombre }}</div><div class="rol">{{ $recibeRol }}</div></div>
</div>
<div class="pie"><span><strong style="color:var(--hdv-navy)">Home del Valle</strong> · Bienes Raíces · homedelvalle.mx</span><span>{{ $folio }}</span></div>
</body>
</html>
