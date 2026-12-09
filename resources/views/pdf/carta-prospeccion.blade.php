{{--
    Carta de prospección "Al propietario" (docs/funcionalidades/prospeccion-predios.md).
    Una hoja carta por predio; $cartas = [['p' => PredioProspecto, 'qr' => data-uri], ...].
    NUNCA pesos (misma regla que "Analiza tu predio"): el valor se da en la llamada.
--}}
@php
    include resource_path('views/pdf/_brand_data.php');
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : null;
    $titulo = fn ($s) => mb_convert_case(mb_strtolower((string) $s), MB_CASE_TITLE);
    // Teléfono escrito igual en toda la carta: 55 1345 0978 (antes salía 5513450978 y +52 55 1345 0978)
    $tel = function ($t) { $d = substr(preg_replace('/\D/', '', (string) $t), -10); return strlen($d) === 10 ? substr($d, 0, 2) . ' ' . substr($d, 2, 4) . ' ' . substr($d, 6) : $t; };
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
    body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1f2937; font-size: 10pt; line-height: 1.45; }
    .hoja { width: 215.9mm; height: 279.4mm; padding: 11mm 20mm 26mm; position: relative; page-break-after: always; overflow: hidden; }
    .hoja:last-child { page-break-after: auto; }
    .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--hdv-navy); padding-bottom: 4mm; }
    .logo img { height: 12mm; }
    .logo-txt { font-weight: 800; color: var(--hdv-navy); font-size: 14pt; }
    .fecha { font-size: 9pt; color: #6b7280; text-align: right; }
    .dest { margin-top: 4.5mm; font-size: 10pt; line-height: 1.4; }
    .dest strong { color: var(--hdv-navy); }
    h1 { margin: 5mm 0 1.2mm; font-size: 16.5pt; line-height: 1.2; color: var(--hdv-navy); font-weight: 800; }
    .sub { margin: 0 0 3mm; font-size: 10.5pt; color: var(--hdv-accent); font-weight: 700; }
    .conf { font-size: 9.3pt; color: #374151; background: #f8fafc; border-left: 3px solid var(--hdv-accent); padding: 2mm 3.5mm; margin: 0 0 2.6mm; }
    .tel { font-size: 13pt; font-weight: 800; color: var(--hdv-navy); white-space: nowrap; }
    p { margin: 0 0 2.2mm; }
    .datos { width: 100%; border-collapse: collapse; margin: 1.5mm 0 3mm; font-size: 9.6pt; }
    .datos td { padding: 1.2mm 3.5mm; border-bottom: 1px solid #e5e7eb; }
    .datos td:first-child { color: #6b7280; width: 55%; }
    .datos td:last-child { font-weight: 700; text-align: right; color: #111827; }
    .datos tr.destacado td { background: #eff6ff; color: var(--hdv-navy); font-size: 11pt; }
    .cta { display: flex; gap: 5mm; align-items: center; margin-top: 3mm; padding: 3mm 5mm; border: 1.5px solid var(--hdv-accent); border-radius: 3mm; }
    .cta img { width: 23mm; height: 23mm; }
    .cta-t { font-size: 11pt; font-weight: 800; color: var(--hdv-navy); margin-bottom: 1.5mm; }
    .cta-s { font-size: 9.5pt; color: #374151; margin: 0 0 1mm; }
    .firma { margin-top: 3mm; font-size: 9.5pt; line-height: 1.4; }
    .firma strong { display: block; color: var(--hdv-navy); }
    .pie { position: absolute; left: 20mm; right: 20mm; bottom: 8mm; font-size: 7pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2.5mm; line-height: 1.4; }
</style>
</head>
<body>
@foreach($cartas as $c)
@php
    $p = $c['p'];
    $calle = $titulo($p->calle);
    $col = $titulo($p->colonia);
    // Lote sin construcción registrada = terreno; si hay construcción, le hablamos de "su casa" (así lo piensa el dueño)
    $loQueTiene = $p->existente ? 'casa' : 'terreno';
@endphp
<div class="hoja">
    <div class="top">
        <div class="logo">@if($brandLogoSrc)<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<span class="logo-txt">{{ $brandLogoFallback }}</span>@endif</div>
        <div class="fecha">Ciudad de México, {{ $fecha }}<br>Ref. {{ strtoupper($p->codigo()) }}</div>
    </div>

    <div class="dest">
        <strong>Al propietario o a la familia propietaria</strong><br>
        {{ $calle }} {{ $p->numero }}<br>
        Col. {{ $col }}@if($p->cp), C.P. {{ $p->cp }}@endif<br>
        Alcaldía Benito Juárez, Ciudad de México
    </div>

    {{-- Título: el valor de SU casa (lo que le importa), y luego el dato que lo explica (2026-12-09) --}}
    <h1>Su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }} podría valer más como terreno</h1>
    <div class="sub">La zonificación de su predio permitiría hasta {{ $p->viviendas }} departamentos</div>

    <p>Estimado propietario:</p>
    <p>Somos Home del Valle, con oficina en Heriberto Frías 903-A, aquí en la colonia Del Valle. Con los datos públicos de SEDUVI y del catastro hicimos este estimado preliminar de su predio:</p>

    <table class="datos">
        <tr><td>Zonificación</td><td>{{ $p->clave }} · hasta {{ $p->niveles }} niveles</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Lo que se podría construir (estimado)</td><td>{{ $n($p->construible) }} m²</td></tr>
        <tr class="destacado"><td>Departamentos (estimado)</td><td>hasta {{ $p->viviendas }}</td></tr>
        @if($p->existente)
        <tr><td>Construcción registrada en catastro</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>
        @endif
        @if($p->multiplo && $p->multiplo >= 1.3)
        <tr><td>Se podría construir</td><td>unas {{ $p->multiplo }} veces lo que hay hoy</td></tr>
        @endif
    </table>

    <p>Hay constructoras buscando predios como el suyo en {{ $col }}. Para ellas, el valor de su propiedad está en el terreno y en lo que permite construir, más que en la construcción actual. Por eso puede valer más como terreno que como {{ $loQueTiene === 'casa' ? 'casa' : 'lote' }}.</p>
    <p>No le pedimos que decida nada. Le ofrecemos, sin costo ni compromiso, una revisión de su predio: confirmamos lo que permite (frente, forma del terreno y restricciones), le decimos cuánto vale como terreno y qué opciones tiene, de contado o a cambio de departamentos en el nuevo edificio. Si no piensa vender, le sirve para conocer el valor real de su patrimonio. Y si la propiedad es de varios familiares o está en sucesión, también le orientamos.</p>
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito.</p>

    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Llámenos o escríbanos por WhatsApp: <span class="tel">{{ $tel($contacto['whatsapp']) }}</span></div>
            <p class="cta-s">Mencione la referencia <strong>{{ strtoupper($p->codigo()) }}</strong>. O escanee el código con la cámara de su celular para ver el análisis completo de su predio.</p>
        </div>
    </div>

    <div class="firma">
        Atentamente, <strong style="display:inline;">{{ $contacto['nombre'] }}</strong> · {{ $contacto['puesto'] }}, Home del Valle Bienes Raíces<br>
        {{ $tel($contacto['telefono']) }} · {{ $contacto['email'] }}
    </div>

    <div class="pie">
        Estimado preliminar con datos públicos de SEDUVI y catastro de Benito Juárez (catastro 2021); no considera frente, restricciones ni normas particulares del predio y no sustituye el Certificado Único de Zonificación.
        Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad. Si no desea recibir más correspondencia, escríbanos con la referencia y no volveremos a enviarle.
    </div>
</div>
@endforeach
</body>
</html>
