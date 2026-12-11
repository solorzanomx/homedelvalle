{{--
    Paquete de entrega para el dueño de un DEPARTAMENTO (docs/funcionalidades/paquete-entrega.md, 2026-12-09).
    De «usted». Datos de PaqueteEntrega::datosDepto() = OpinionValorReporte::datos() + inmueble. Nunca nombres de portales.
--}}
@php
    include resource_path('views/pdf/_brand_data.php');
    $m = fn ($v) => $v !== null ? '$' . number_format((float) $v) : '—';
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : '—';
    $rango = fn ($x) => $x ? $m($x['bajo']) . ' a ' . $m($x['alto']) : 'Por confirmar';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    {!! $brandCssVars !!}
    @if($brandFontB64)
    @font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); font-weight: 100 900; }
    @endif
    @page { size: 215.9mm 279.4mm; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1f2937; font-size: 10pt; line-height: 1.5; }
    .hoja { width: 215.9mm; height: 279.4mm; padding: 14mm 18mm 20mm; position: relative; page-break-after: always; overflow: hidden; }
    .hoja:last-child { page-break-after: auto; }
    .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--hdv-navy); padding-bottom: 4mm; margin-bottom: 6mm; }
    .top img { height: 11mm; }
    .top .meta { font-size: 8.5pt; color: #6b7280; text-align: right; }
    h1 { font-size: 22pt; line-height: 1.15; color: var(--hdv-navy); margin: 0 0 2mm; font-weight: 800; }
    h2 { font-size: 15pt; color: var(--hdv-navy); margin: 0 0 4mm; font-weight: 800; }
    h3 { font-size: 11pt; color: var(--hdv-navy); margin: 0 0 1.5mm; }
    .sub { color: #4b5563; font-size: 10.5pt; margin: 0 0 6mm; }
    .cajas { display: flex; gap: 5mm; margin: 5mm 0; }
    .caja { flex: 1; border: 1px solid #e5e7eb; border-radius: 3mm; padding: 5mm; }
    .caja .lbl { font-size: 8.5pt; color: #6b7280; text-transform: uppercase; letter-spacing: .5px; }
    .caja .val { font-size: 15pt; font-weight: 800; color: #111827; margin-top: 1mm; }
    .caja.destacada { border: 2px solid var(--hdv-accent); background: #eff6ff; }
    .caja.destacada .val { color: var(--hdv-navy); }
    .nota { font-size: 8.5pt; color: #6b7280; }
    table.t { width: 100%; border-collapse: collapse; font-size: 9.8pt; margin: 2mm 0 4mm; }
    table.t td { padding: 2.2mm 3mm; border-bottom: 1px solid #e5e7eb; }
    table.t td:first-child { color: #6b7280; width: 55%; }
    table.t td:last-child { font-weight: 700; text-align: right; }
    .ruta { border: 1px solid #e5e7eb; border-radius: 3mm; padding: 4mm 5mm; margin-bottom: 4mm; }
    .ruta.recomendada { border: 2px solid var(--hdv-accent); }
    .ruta .head { display: flex; justify-content: space-between; align-items: baseline; }
    .ruta .monto { font-weight: 800; color: var(--hdv-navy); font-size: 11.5pt; }
    .ruta ul { margin: 1.5mm 0 0 4mm; padding: 0; font-size: 9.3pt; color: #374151; }
    .tag { display: inline-block; font-size: 7.5pt; background: var(--hdv-accent); color: #fff; border-radius: 2mm; padding: .5mm 2mm; margin-left: 2mm; vertical-align: middle; }
    .conf { font-size: 9.3pt; background: #f8fafc; border-left: 3px solid var(--hdv-accent); padding: 3mm 4mm; margin: 4mm 0; }
    .pasos { counter-reset: p; margin: 0; padding: 0; list-style: none; }
    .pasos li { counter-increment: p; position: relative; padding: 0 0 3.5mm 10mm; }
    .pasos li::before { content: counter(p); position: absolute; left: 0; top: 0; width: 6.5mm; height: 6.5mm; border-radius: 50%; background: var(--hdv-navy); color: #fff; font-size: 8.5pt; font-weight: 700; text-align: center; line-height: 6.5mm; }
    .pie { position: absolute; left: 18mm; right: 18mm; bottom: 8mm; font-size: 7.3pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2mm; line-height: 1.35; }
</style>
</head>
<body>
@php
    $top = '<div class="top"><div>' . ($brandLogoSrc ? '<img src="' . e($brandLogoSrc) . '" alt="Home del Valle">' : '<strong>' . e($brandLogoFallback) . '</strong>') . '</div><div class="meta">' . e($fecha) . '<br>Folio ' . e($folio) . ' · Confidencial</div></div>';
    $pie = '<div class="pie">Opinión de valor con el Observatorio de Precios de Home del Valle (anuncios reales de la zona, ajustados a precio de cierre). No es un avalúo ni una oferta de compra: el valor final depende del estado del inmueble, sus documentos y las ofertas reales. Los impuestos (ISR, ISAI) los calcula el notario. Documento confidencial para el propietario. Home del Valle · Heriberto Frías 903-A, Col. del Valle, Benito Juárez, CDMX · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad</div>';
@endphp

{{-- ═══ 1. Resumen ═══ --}}
<div class="hoja">
    {!! $top !!}
    <p class="nota" style="margin:0 0 1mm">Preparado para</p>
    <p style="margin:0 0 6mm;font-size:11pt"><strong>{{ $dueno ?: 'El propietario' }}</strong><br>{{ $direccion }}@if($colonia) · {{ $colonia }}@endif</p>

    <h1>El análisis de su departamento</h1>
    <p class="sub">Cuánto vale, dónde queda frente a los de su colonia y qué le conviene hacer.</p>

    <div class="cajas">
        <div class="caja destacada">
            <div class="lbl">Valor estimado</div>
            <div class="val">{{ $m($valor['medio']) }}</div>
            <div class="nota">Rango: {{ $rango($valor) }}</div>
        </div>
        @if($posicion)
        <div class="caja">
            <div class="lbl">Su precio por m²</div>
            <div class="val">{{ $m($posicion['pm2']) }}</div>
            <div class="nota">{{ $posicion['frase'] }}</div>
        </div>
        @endif
    </div>

    <table class="t">
        @if($m2)<tr><td>Superficie</td><td>{{ $n($m2) }} m²</td></tr>@endif
        @if($recamaras)<tr><td>Recámaras</td><td>{{ $recamaras }}</td></tr>@endif
        @if($banos)<tr><td>Baños</td><td>{{ $banos }}</td></tr>@endif
        @if($cajones !== null)<tr><td>Estacionamiento</td><td>{{ $cajones }} {{ $cajones == 1 ? 'cajón' : 'cajones' }}</td></tr>@endif
    </table>

    @if($posicion)
    <h3>Cómo se compara en {{ $posicion['donde'] }}</h3>
    <p style="margin:0 0 2mm">De {{ $posicion['n'] }} departamentos de su misma antigüedad, la mitad cierra entre <strong>{{ $m($posicion['p25']) }}</strong> y <strong>{{ $m($posicion['p75']) }}</strong> por m² (el de en medio, en {{ $m($posicion['p50']) }}). El suyo queda en {{ $m($posicion['pm2']) }}.</p>
    @endif
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su departamento ni lo mostramos a nadie sin su autorización por escrito.</p>
    {!! $pie !!}
</div>

{{-- ═══ 2. Precio, vender o rentar y lo que le queda ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>Con qué precio salir</h2>
    @foreach($precios as $pp)
        <div class="ruta {{ ! empty($pp['recomendado']) ? 'recomendada' : '' }}">
            <div class="head"><h3>{{ $pp['titulo'] }} @if(! empty($pp['recomendado']))<span class="tag">Recomendado</span>@endif</h3><span class="monto">Publicar en {{ $m($pp['publicar']) }}</span></div>
            <ul><li>{{ $pp['texto'] }}</li><li>Cierre esperado: alrededor de {{ $m($pp['cierre']) }} · tiempo típico: {{ $pp['plazo'] }}.</li></ul>
        </div>
    @endforeach

    @if($renta)
    <h3 style="margin-top:4mm">¿Vender o rentar?</h3>
    <p style="margin:0 0 2mm">Rentado, su departamento daría alrededor de <strong>{{ $m($renta['mensual']) }} al mes</strong> (entre {{ $m($renta['bajo']) }} y {{ $m($renta['alto']) }}): un rendimiento bruto de <strong>{{ $renta['rendimiento'] }} % al año</strong> sobre su valor, antes de mantenimiento, predial e impuestos. Vender le da el capital completo hoy; rentar, un ingreso mensual conservando el inmueble.</p>
    @endif

    @if($neto)
    <h3 style="margin-top:4mm">Lo que le quedaría en mano (al valor estimado)</h3>
    <table class="t">
        <tr><td>Precio estimado</td><td>{{ $m($neto['precio']) }}</td></tr>
        <tr><td>Comisión de Home del Valle (5 %, solo si se vende)</td><td>− {{ $m($neto['comision']) }}</td></tr>
        <tr><td><strong>Le quedaría antes de impuestos</strong></td><td>{{ $m($neto['antes_isr']) }}</td></tr>
    </table>
    <p class="nota">El IVA de la comisión se agrega solo si requiere factura. El ISR lo calcula y retiene el notario: si ha sido su casa habitación, puede quedar exento hasta cierto monto (Ley del ISR, art. 93); le ayudamos a reunir lo necesario para comprobarlo.</p>
    @endif
    {!! $pie !!}
</div>

{{-- ═══ Qué compradores acepta (RequisitosCompradores, 2026-12-11) ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>¿Qué compradores acepta?</h2>
    @include('pdf._requisitos-compradores', ['rcProp' => $p, 'rcUsted' => true])
    {!! $pie !!}
</div>

{{-- ═══ 3. Cómo trabajaríamos ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>Cómo trabajaríamos</h2>
    <ol class="pasos">
        <li><strong>Acuerdo de Representación.</strong> Dice por escrito qué hacemos, por cuánto tiempo y el precio de salida que usted autoriza. Es una garantía de compromiso para los dos.</li>
        <li><strong>Preparación.</strong> Revisamos papeles (escritura, predial, mantenimiento) y preparamos su departamento para fotos profesionales.</li>
        <li><strong>Promoción.</strong> Lo publicamos en los principales portales y se lo presentamos a compradores de nuestra cartera que buscan algo como el suyo.</li>
        <li><strong>Visitas con seguimiento.</strong> Coordinamos cada visita y le compartimos qué opinan los visitantes, para ajustar a tiempo si hace falta.</li>
        <li><strong>Ofertas por escrito y notaría.</strong> Comparamos las ofertas con usted, usted decide y le acompañamos hasta la firma.</li>
    </ol>
    <p class="conf"><strong>Con el precio correcto y los papeles en orden</strong>, se vende en los tiempos de la página anterior. Si en 6 a 8 semanas no hay visitas serias, revisamos el precio juntos: un departamento que se queda mucho tiempo publicado se «quema», por eso empezamos con el precio que dice el mercado, no con el más alto.</p>
    <div style="margin-top:8mm">
        <p style="margin:0">Atentamente,</p>
        <p style="margin:1mm 0 0"><strong style="color:var(--hdv-navy)">{{ $asesor['nombre'] }}</strong> · Home del Valle Bienes Raíces</p>
        <p style="margin:0" class="nota">{{ $asesor['tel'] ? $asesor['tel'] . ' · ' : '' }}{{ $asesor['email'] }}</p>
    </div>
    {!! $pie !!}
</div>
</body>
</html>
