@php include(resource_path('views/pdf/_brand_data.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Pagarés — {{ $folio }}</title>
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
/* Diseño de impresión (2026-12-29, igual que el contrato): sin barras de color a la orilla, texto negro, líneas en el azul
   del logo y nada a menos de 12 mm del borde (la impresora no corta firmas ni folio). Media carta, un pagaré por hoja. */
@page { size: 215.9mm 139.7mm; margin: 0; }
body { font-family: 'Inter', Arial, sans-serif; background: #fff; color: #111; width: 215.9mm; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.page { width: 215.9mm; height: 139.7mm; padding: 14mm 18mm 14mm 20mm; display: flex; flex-direction: column; break-after: page; page-break-after: always; overflow: hidden; }
.page:last-child { break-after: auto; page-break-after: auto; }
.cab { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 1.8mm; border-bottom: .75pt solid #2588C6; margin-bottom: 3mm; }
.cab img { height: 5.5mm; display: block; }
.cab .t { font-size: 6.5pt; letter-spacing: 1.5px; color: #09294D; text-align: right; }
.cab .t b { font-size: 9pt; letter-spacing: 2px; display: block; }
.fila { display: flex; justify-content: space-between; align-items: center; gap: 6mm; margin-bottom: 2.5mm; }
.lugar { font-size: 7.4pt; color: #111; }
.bueno-por { border: .75pt solid #2588C6; border-radius: 1.5mm; padding: 1.5mm 4mm; text-align: right; white-space: nowrap; }
.bueno-por .label { font-size: 6pt; letter-spacing: 2px; color: #09294D; font-weight: 700; }
.bueno-por .monto { font-size: 11.5pt; font-weight: 700; color: #09294D; }
.bueno-por .letras { font-size: 6.3pt; color: #374151; }
p { color: #111; font-size: 7.6pt; line-height: 1.4; margin-bottom: 1.8mm; text-align: justify; font-weight: 600; }
.clauses p { font-weight: 400; color: #222; font-size: 6.3pt; line-height: 1.35; margin-bottom: 1.1mm; }
.sign-block { margin-top: auto; display: flex; justify-content: space-between; gap: 6mm; }
.sign-col { flex: 1; text-align: center; }
.sign-line { border-top: .6pt solid #111; margin-top: 11mm; padding-top: 1mm; }
.sign-name { font-size: 7.4pt; font-weight: 700; color: #111; }
.sign-rol { font-size: 5.8pt; letter-spacing: 1.5px; color: #4E5E6C; margin-top: .4mm; text-transform: uppercase; }
.sign-addr { font-size: 5.8pt; color: #4E5E6C; margin-top: .3mm; }
</style>
</head>
<body>

@foreach($pagares as $p)
<div class="page">
  <div class="cab">
    @if(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<b style="font-size:9pt;color:#09294D;">Home del Valle</b>@endif
    <div class="t"><b>PAGARÉ {{ $p['numero'] }} DE {{ $total }}</b>FOLIO {{ $folio }}-{{ str_pad($p['numero'], 2, '0', STR_PAD_LEFT) }} &nbsp;·&nbsp; NO NEGOCIABLE</div>
  </div>
  <div class="fila">
    <div class="lugar">Ciudad de México, a {{ $fechaFirma }}.</div>
    <div class="bueno-por">
      <div class="label">BUENO POR</div>
      <div class="monto">{{ $montoNumero }} M.N.</div>
      <div class="letras">({{ $montoLetras }})</div>
    </div>
  </div>
  @if($deudorEsPlural)
  {{-- «solidariamente», no «mancomunadamente»: mancomunada = cada quien solo su parte (CC CDMX 1984-1985), 2026-12-29 --}}
  <p>DEBEMOS Y PAGAREMOS INCONDICIONAL Y SOLIDARIAMENTE, EN UNA SOLA EXHIBICIÓN EL DÍA {{ mb_strtoupper($p['fechaVencimiento']) }}, A {{ mb_strtoupper($acreedorNombre) }}, EN SU DOMICILIO UBICADO EN {{ mb_strtoupper($acreedorDomicilio) }}, LA CANTIDAD DE {{ $montoNumero }} M.N. ({{ mb_strtoupper($montoLetras) }}), CORRESPONDIENTES A LA RENTA DEL INMUEBLE UBICADO EN {{ mb_strtoupper($inmuebleDireccion) }}.</p>
  @else
  <p>DEBO Y PAGARÉ INCONDICIONALMENTE, EN UNA SOLA EXHIBICIÓN EL DÍA {{ mb_strtoupper($p['fechaVencimiento']) }}, A {{ mb_strtoupper($acreedorNombre) }}, EN SU DOMICILIO UBICADO EN {{ mb_strtoupper($acreedorDomicilio) }}, LA CANTIDAD DE {{ $montoNumero }} M.N. ({{ mb_strtoupper($montoLetras) }}), CORRESPONDIENTES A LA RENTA DEL INMUEBLE UBICADO EN {{ mb_strtoupper($inmuebleDireccion) }}.</p>
  @endif
  <div class="clauses">
    @foreach($clauses as $c)
      <p data-clause="{{ $c['key'] }}">{!! $c['body'] !!}</p>
    @endforeach
  </div>
  <div class="sign-block">
    @foreach($firmantes as $f)
    <div class="sign-col">
      <div class="sign-line">
        <div class="sign-name">{{ $f['nombre'] }}</div>
        <div class="sign-rol">Suscriptor(a)</div>
        <div class="sign-addr">{{ $inmuebleDireccion }}</div>
      </div>
    </div>
    @endforeach
    @if(!empty($avalNombre))
    {{-- El aval consta en el mismo pagaré y dice por quién avala (LGTOC arts. 109-116): queda obligado solidariamente --}}
    <div class="sign-col">
      <div class="sign-line">
        <div class="sign-name">{{ $avalNombre }}</div>
        <div class="sign-rol">Por aval de {{ $deudorNombre }}</div>
        @if(!empty($avalDomicilio))<div class="sign-addr">{{ $avalDomicilio }}</div>@endif
      </div>
    </div>
    @endif
  </div>
</div>
@endforeach

</body>
</html>
