{{--
    Paquete de entrega para el dueño (docs/funcionalidades/paquete-entrega.md). Se entrega EN PERSONA, impreso, en la
    visita 2. De «usted». Datos de PaqueteEntrega::datos(). Nunca el análisis interno de la constructora (ROI, oferta
    máxima, incidencia): solo lo que el dueño necesita para decidir.
--}}
@php
    include resource_path('views/pdf/_brand_data.php');
    $m = fn ($v) => $v !== null ? '$' . number_format((float) $v) : '—';
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : '—';
    $rango = fn ($x) => $x ? $m($x['bajo']) . ' a ' . $m($x['alto']) : 'Por confirmar';
    $pr = $predio;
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
    $pie = '<div class="pie">Estimado preliminar con la zonificación oficial (antes SEDUVI) y el catastro de Benito Juárez y con el Observatorio de Precios de Home del Valle (anuncios reales de la zona). No es un avalúo ni una oferta de compra: el valor final depende de la revisión de documentos y de las ofertas reales. Los impuestos (ISR, ISAI) los calcula el notario. Documento confidencial para el propietario. Home del Valle · Heriberto Frías 903-A, Col. del Valle, Benito Juárez, CDMX · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad</div>';
@endphp

{{-- ═══ 1. Resumen ═══ --}}
<div class="hoja">
    {!! $top !!}
    <p class="nota" style="margin:0 0 1mm">Preparado para</p>
    <p style="margin:0 0 6mm;font-size:11pt"><strong>{{ $dueno ?: 'El propietario' }}</strong><br>{{ $direccion }}@if($pr['colonia']) · {{ $pr['colonia'] }}@endif</p>

    <h1>El análisis de su propiedad</h1>
    <p class="sub">Lo que permite su predio, cuánto vale como casa y como terreno, y qué opciones tiene.</p>

    <div class="cajas">
        <div class="caja {{ $mejor === 'casa' ? 'destacada' : '' }}">
            <div class="lbl">Como casa</div>
            <div class="val">{{ $casa ? $m($casa['medio']) : 'No aplica' }}</div>
            <div class="nota">{{ $casa ? 'Rango: ' . $rango($casa) : 'Se valúa por el terreno.' }}</div>
        </div>
        <div class="caja {{ $mejor === 'terreno' ? 'destacada' : '' }}">
            <div class="lbl">Como terreno {{ $condominio ? '(su parte)' : '' }}</div>
            <div class="val">{{ $terreno ? $m($terreno['medio']) : 'Por confirmar' }}</div>
            <div class="nota">{{ $terreno ? 'Rango: ' . $rango($terreno) : 'Falta revisar el predio.' }}</div>
        </div>
    </div>

    @if($diferencia !== null && $diferencia > 0)
        <p style="font-size:11pt;margin:2mm 0 5mm">Para una constructora, su propiedad podría valer <strong>{{ $m($diferencia) }} más</strong> como terreno que como casa ({{ $diferencia_pct }} % más).</p>
    @elseif($diferencia !== null)
        <p style="font-size:11pt;margin:2mm 0 5mm">Hoy su propiedad vale más como casa que como terreno: la opción natural es venderla como vivienda.</p>
    @endif

    <table class="t">
        <tr><td>Zonificación</td><td>{{ $pr['clave'] ?? '—' }}@if($pr['niveles']) · hasta {{ $pr['niveles'] }} niveles @endif</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($pr['terreno']) }} m²</td></tr>
        <tr><td>Departamentos que permite (estimado)</td><td>{{ $viviendas ? 'hasta ' . $viviendas : '—' }}</td></tr>
        <tr><td>Construcción actual</td><td>{{ $n($pr['construccion_existente']) }} m²@if($pr['anio_existente']), de {{ $pr['anio_existente'] }}@endif</td></tr>
    </table>

    @if($condominio)
        <p class="conf"><strong>Su propiedad está en condominio:</strong> venderla como terreno requiere el acuerdo de todos los condóminos. El valor como terreno corresponde a su parte (indiviso) y es informativo.</p>
    @endif
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su propiedad ni la presentamos a nadie sin su autorización por escrito.</p>
    {!! $pie !!}
</div>

{{-- ═══ 2. Lo que permite su predio ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>Lo que permite su predio</h2>
    <p class="sub">Una constructora no compra la casa: compra lo que se puede construir en el terreno. Estos son los datos oficiales de su predio.</p>
    <table class="t">
        <tr><td>Uso de suelo y zonificación</td><td>{{ $pr['clave'] ?? '—' }}</td></tr>
        <tr><td>Niveles permitidos</td><td>{{ $pr['niveles'] ?? '—' }}</td></tr>
        <tr><td>Área libre (sin construir)</td><td>{{ $pr['area_libre'] !== null ? $pr['area_libre'] . ' %' : '—' }}</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($pr['terreno']) }} m²</td></tr>
        @if($pr['frente'])<tr><td>Frente{{ $pr['fondo'] ? ' y fondo' : '' }}</td><td>{{ $pr['frente'] }} m{{ $pr['fondo'] ? ' × ' . $pr['fondo'] . ' m' . ($pr['fondo_aprox'] ? ' (aprox.)' : '') : '' }}</td></tr>@endif
        <tr><td>Superficie que se podría construir</td><td>{{ $n($pr['construible']) }} m²</td></tr>
        <tr><td>Departamentos que permite la densidad</td><td>{{ $viviendas ? 'hasta ' . $viviendas : '—' }}</td></tr>
        <tr><td>Construcción actual (catastro)</td><td>{{ $n($pr['construccion_existente']) }} m²@if($pr['anio_existente']), de {{ $pr['anio_existente'] }}@endif</td></tr>
    </table>
    <h3>Qué significa para usted</h3>
    <p>Con {{ $pr['niveles'] ?? 'los' }} niveles y {{ $n($pr['terreno']) }} m² de terreno, en su predio cabría un edificio de {{ $viviendas ? 'hasta ' . $viviendas . ' departamentos' : 'varios departamentos' }}. Mientras más se pueda construir respecto de lo que hay hoy, más le interesa a una constructora, y más puede valer como terreno.</p>
    <p class="nota">Fuente: zonificación oficial de la CDMX (antes SEDUVI{{ $pr['seduvi_fecha'] ? ', consulta del ' . \Illuminate\Support\Carbon::parse($pr['seduvi_fecha'])->format('d/m/Y') : '' }}) y catastro de Benito Juárez. Lo que se puede construir es un estimado: lo confirma el Certificado Único de Zonificación y puede cambiar por restricciones particulares del predio.</p>
    {!! $pie !!}
</div>

{{-- ═══ 3. Sus opciones y lo que le quedaría ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>Sus tres opciones</h2>
    <div class="ruta {{ $mejor === 'casa' ? 'recomendada' : '' }}">
        <div class="head"><h3>1. Venderla como casa @if($mejor === 'casa')<span class="tag">Más conveniente hoy</span>@endif</h3><span class="monto">{{ $casa ? $rango($casa) : 'No aplica' }}</span></div>
        <ul><li>La compra una familia para vivir. Se publica y se muestra.</li><li>Suele tomar de 60 a 120 días con el precio correcto.</li><li>Conviene cuando la casa está en buen estado o la zonificación permite poco.</li></ul>
    </div>
    <div class="ruta {{ $mejor === 'terreno' ? 'recomendada' : '' }}">
        <div class="head"><h3>2. Venderla de contado a una constructora @if($mejor === 'terreno')<span class="tag">Más conveniente hoy</span>@endif</h3><span class="monto">{{ $terreno ? $rango($terreno) : 'Por confirmar' }}</span></div>
        <ul>@if($condominio)<li><strong>Requiere el acuerdo de todos los condóminos</strong>: el monto mostrado es su parte (indiviso). Solo procede si todos quieren vender juntos.</li>@endif<li>La presentamos de forma confidencial a varias constructoras de nuestra cartera, que compiten por ella con ofertas por escrito.</li><li>Se vende tal como está: sin remodelar ni mostrarla al público.</li><li>La constructora revisa papeles y zonificación antes de firmar; tener la documentación en orden acelera todo.</li></ul>
    </div>
    <div class="ruta">
        <div class="head"><h3>3. Permuta: departamentos nuevos en el mismo lugar</h3><span class="monto">{{ $permuta_m2 ? 'unos ' . $n($permuta_m2) . ' m² de depto. nuevo' : 'Se negocia' }}</span></div>
        <ul><li>En lugar de dinero (o además de una parte en efectivo), recibe uno o más departamentos en el edificio que se construya en su terreno. Se queda en su colonia.</li><li>Referencia: el valor de su terreno equivale a {{ $permuta_m2 ? 'unos ' . $n($permuta_m2) . ' m²' : 'cierta superficie' }} de departamento nuevo{{ $precio_nuevo_m2 ? ' al precio de obra nueva de su zona (' . $m($precio_nuevo_m2) . ' por m²)' : '' }}. Lo que le toque se negocia y queda por escrito, con garantías.</li><li>Hay que esperar la obra: conviene a quien no necesita el dinero de inmediato.</li></ul>
    </div>

    @if($neto)
    <h3 style="margin-top:5mm">Lo que le quedaría en mano ({{ $mejor === 'terreno' ? 'venta a constructora' : 'venta como casa' }}, valor medio)</h3>
    <table class="t">
        <tr><td>Precio estimado</td><td>{{ $m($neto['precio']) }}</td></tr>
        <tr><td>Comisión de Home del Valle (5 %, solo si se vende)</td><td>− {{ $m($neto['comision']) }}</td></tr>
        <tr><td><strong>Le quedaría antes de impuestos</strong></td><td>{{ $m($neto['antes_isr']) }}</td></tr>
    </table>
    <p class="nota">El IVA de la comisión se agrega solo si requiere factura. El ISR de la venta lo calcula y retiene el notario: si la casa ha sido su casa habitación, puede quedar exento hasta cierto monto (Ley del ISR, art. 93); le ayudamos a reunir lo necesario para comprobarlo.</p>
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

{{-- ═══ 4. Cómo trabajaríamos ═══ --}}
<div class="hoja">
    {!! $top !!}
    <h2>Cómo trabajaríamos</h2>
    <ol class="pasos">
        <li><strong>Acuerdo de Representación.</strong> Dice por escrito qué hacemos, por cuánto tiempo y que nada se presenta sin su autorización. Es una garantía de compromiso para los dos.</li>
        <li><strong>Revisión de papeles.</strong> Escritura, predial y, si aplica, la sucesión. Le decimos qué falta y le ayudamos a ordenarlo.</li>
        <li><strong>Presentación confidencial.</strong> Preparamos la ficha técnica de su predio (sin su dirección exacta) y la presentamos solo a las constructoras de nuestra cartera que buscan predios como el suyo.</li>
        <li><strong>Ofertas por escrito.</strong> Recibimos y comparamos las ofertas con usted: precio, forma de pago, plazos y garantías. Usted decide.</li>
        <li><strong>Firma ante notario.</strong> Le acompañamos hasta la escritura y el pago.</li>
    </ol>
    <p class="conf"><strong>Por qué con un solo representante:</strong> un predio que ofrecen varias inmobiliarias a la vez «anda rodando» y las constructoras bajan su oferta. Con un solo representante, confidencial y con varias ofertas por escrito, compiten por su terreno.</p>
    <div style="margin-top:8mm">
        <p style="margin:0">Atentamente,</p>
        <p style="margin:1mm 0 0"><strong style="color:var(--hdv-navy)">{{ $asesor['nombre'] }}</strong> · Home del Valle Bienes Raíces</p>
        <p style="margin:0" class="nota">{{ $asesor['tel'] ? $asesor['tel'] . ' · ' : '' }}{{ $asesor['email'] }}</p>
    </div>
    {!! $pie !!}
</div>
</body>
</html>
