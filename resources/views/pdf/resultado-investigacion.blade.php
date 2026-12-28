@php include(resource_path('views/pdf/_brand_data.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Resultado de la investigación — Renta {{ $rental->id }}</title>
<style>
{!! $brandCssVars ?? '' !!}
@if($brandFontB64)
@font-face {
    font-family: 'Inter';
    font-style: normal;
    font-weight: 100 900;
    font-display: swap;
    src: url('data:font/woff2;base64,{{ $brandFontB64 }}') format('woff2');
}
@endif

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
@page { size: 215.9mm 279.4mm; margin: 0; }

body {
    font-family: 'Inter', Arial, sans-serif;
    background: #fff;
    color: #1e293b;
    font-size: 11px;
    line-height: 1.6;
    width: 215.9mm;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.page {
    width: 215.9mm;
    min-height: 279.4mm;
    display: flex;
    flex-direction: column;
    break-after: page;
    page-break-after: always;
}
.page:last-child { break-after: auto; page-break-after: auto; }
.page-header-inner {
    flex-shrink: 0; background: var(--hdv-navy); border-bottom: 4px solid var(--hdv-accent);
    padding: 10px 52px; display: flex; align-items: center; justify-content: space-between;
}
.page-header-inner img { height: 18px; max-width: 140px; object-fit: contain; display: block; }
.page-header-inner span.phi-text { font-size: 12px; font-weight: 700; color: #fff; }
.page-header-inner .phi-tag { font-size: 8.5px; letter-spacing: 1px; text-transform: uppercase; color: rgba(199,210,254,.7); }
.page-body  { flex: 1; display: flex; flex-direction: column; }
.inner      { flex: 1; padding: 30px 52px 14px; display: flex; flex-direction: column; }
.page-foot  {
    flex-shrink: 0; border-top: 1px solid #e2e8f0; padding: 8px 52px;
    display: flex; justify-content: space-between; align-items: center;
    font-size: 8.5px; color: #94a3b8;
}
.page-foot strong { color: var(--hdv-navy); font-weight: 600; }

.doc-title { font-size: 17px; font-weight: 800; color: var(--hdv-navy); text-align: center; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
.doc-folio { font-size: 9px; color: #94a3b8; text-align: center; margin-bottom: 16px; letter-spacing: .5px; }


.datos { display:grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 16px; margin-bottom:12px; }
.datos .k { font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#64748b; }
.datos .v { font-size:11px; font-weight:600; color:#0f172a; }
.intro { font-size:11px; color:#334155; line-height:1.6; margin-bottom:8px; }
h2 { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.6px; color: var(--hdv-navy); margin: 10px 0 4px; padding-bottom:3px; border-bottom:1px solid #e2e8f0; }
table.lista { width:100%; border-collapse:collapse; }
table.lista td { line-height:1.3; padding:2px 4px; font-size:10.5px; color:#334155; border-bottom:1px solid #f1f5f9; vertical-align:top; }
table.lista td.t { font-weight:700; color:#0f172a; width:150px; }
.pill { display:inline-block; font-size:8.5px; font-weight:800; letter-spacing:.4px; text-transform:uppercase; padding:1px 8px; border-radius:20px; white-space:nowrap; }
.ok { background:#dcfce7; color:#166534; } .pend { background:#fef3c7; color:#92400e; } .info { background:#f1f5f9; color:#475569; }
.ratio { font-size:10.5px; color:#334155; margin-top:6px; }
.ratio strong { font-size:13px; }
.reco { border-left:3px solid var(--hdv-accent); background:#f8fafc; padding:8px 12px; font-size:10.5px; color:#334155; line-height:1.6; }
.conformidad { break-inside: avoid; page-break-inside: avoid; margin-top:12px; border:1.5px solid var(--hdv-navy); border-radius:10px; padding:12px 16px; }
.conformidad p { font-size:10.5px; color:#0f172a; margin-bottom:6px; }
.opc { font-size:10.5px; color:#334155; margin:3px 0; }
.caja { display:inline-block; width:10px; height:10px; border:1px solid #0f172a; margin-right:6px; vertical-align:-1px; }
.sign-row { display:flex; justify-content:space-between; gap:30px; margin-top:22px; }
.sign-col { flex:1; text-align:center; }
.sign-line { border-top:1px solid #0f172a; padding-top:5px; font-size:9.5px; color:#475569; }
.sign-name { font-size:10.5px; font-weight:700; color:#0f172a; }
.privacy-note { font-size:8.5px; color:#94a3b8; line-height:1.5; margin-top:8px; border-top:1px solid #f1f5f9; padding-top:6px; }

.inner { padding: 14px 52px 4px; }
.page-foot { padding: 6px 52px; }
h2 { margin: 8px 0 3px; }
.doc-folio { margin-bottom: 10px; }
</style>
</head>
<body>
@php
    $c = $res['candidato'];
    $pill = fn($ok) => $ok === null ? ['info', 'Al firmar'] : ($ok ? ['ok', 'Comprobado'] : ['pend', 'Pendiente']);
    $dir = trim(($rental->property?->address ?? '') . ($rental->property?->colony ? ', ' . $rental->property->colony : ''));
@endphp
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Confidencial</span>
  </div>
  <div class="page-body"><div class="inner">

    <div class="doc-title">Resultado de la investigación</div>
    <div class="doc-folio">Ciudad de México, a {{ $fecha }}</div>

    <div class="datos">
      <div><div class="k">Propietaria(o)</div><div class="v">{{ $rental->ownerClient?->name ?? '—' }}</div></div>
      <div><div class="k">Inquilino</div><div class="v">{{ $c['nombre'] ?? '—' }}</div></div>
      <div><div class="k">Inmueble</div><div class="v">{{ $dir ?: '—' }}</div></div>
      <div><div class="k">Renta mensual</div><div class="v">{{ $rental->monthly_rent ? '$' . number_format((float) $rental->monthly_rent) : '—' }}</div></div>
    </div>

    <p class="intro">Usted eligió a <strong>{{ $c['nombre'] ?? 'esta persona' }}</strong> para rentar su inmueble. Antes de firmar el contrato revisamos su identidad, sus ingresos, su historial y su garantía. Este es el resultado.</p>

    <h2>Trabajo e ingresos</h2>
    <table class="lista">
      @foreach(['Ocupación' => $c['ocupacion'], 'Empresa' => $c['empresa'], 'Antigüedad' => $c['antiguedad'] !== null ? $c['antiguedad'] . ' ' . ($c['antiguedad'] == 1 ? 'año' : 'años') : null, 'Tipo de ingreso' => $c['tipo_ingreso']] as $k => $v)
        @if($v)<tr><td class="t">{{ $k }}</td><td>{{ $v }}</td></tr>@endif
      @endforeach
    </table>
    @if($res['ratio'] !== null)
    <p class="ratio">La renta equivale al <strong style="color:{{ $res['ratio_color'] }};">{{ $res['ratio'] }}%</strong> de su ingreso: de cada $100 que gana, ${{ round($res['ratio']) }} se irían a la renta. Lo recomendable es hasta 35.</p>
    @endif

    <h2>Lo que comprobamos</h2>
    <table class="lista">
      @foreach($res['puntos'] as $p)
        @php [$cl, $tx] = $pill($p['ok']); @endphp
        <tr><td class="t">{{ $p['titulo'] }}</td><td>{{ $p['detalle'] }}</td><td style="text-align:right;"><span class="pill {{ $cl }}">{{ $tx }}</span></td></tr>
      @endforeach
    </table>

    <h2>{{ $res['garantia']['titulo'] }}</h2>
    <table class="lista">
      @foreach($res['garantia']['lineas'] as $l)
        @php [$cl, $tx] = $pill($l['ok']); @endphp
        <tr><td colspan="2">{{ $l['texto'] }}</td><td style="text-align:right;"><span class="pill {{ $cl }}">{{ $tx }}</span></td></tr>
      @endforeach
    </table>

    @if($inv->asesor_recommendation || $inv->asesor_notes)
    <h2>Nuestra recomendación{{ $inv->asesor_recommendation ? ': ' . $inv->recommendation_label : '' }}</h2>
    @if($inv->asesor_notes)<div class="reco">{{ $inv->asesor_notes }}</div>@endif
    @endif

    <div class="conformidad">
      <p><strong>Su respuesta</strong> (marque una):</p>
      <div class="opc"><span class="caja"></span>Revisé este resultado y estoy de acuerdo en pasar a la firma del contrato.</div>
      <div class="opc"><span class="caja"></span>Tengo una duda que quiero aclarar antes del contrato.</div>
      <div class="opc"><span class="caja"></span>Ya no quiero rentarle a esta persona.</div>
      <div class="sign-row">
        <div class="sign-col"><div class="sign-line"><div class="sign-name">{{ $rental->ownerClient?->name ?? 'Propietaria(o)' }}</div>Nombre, firma y fecha</div></div>
        <div class="sign-col"><div class="sign-line"><div class="sign-name">{{ $asesor ?? 'Asesor' }}</div>Home del Valle Bienes Raíces</div></div>
      </div>
    </div>

    <div class="privacy-note">Documento confidencial: contiene datos personales del inquilino que se le comparten solo para decidir sobre este arrendamiento, conforme a nuestro Aviso de Privacidad. Por favor no lo comparta con terceros.</div>

  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Resultado de la investigación · Renta {{ $rental->id }}</span></div>
</div>
</body>
</html>
