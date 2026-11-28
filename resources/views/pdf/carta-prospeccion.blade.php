{{--
    Carta de prospección "Al propietario" (docs/funcionalidades/prospeccion-predios.md).
    Una hoja carta por predio; $cartas = [['p' => PredioProspecto, 'qr' => data-uri], ...].
    NUNCA pesos (misma regla que "Analiza tu predio"): el valor se da en la llamada.
--}}
@php
    include resource_path('views/pdf/_brand_data.php');
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : null;
    $titulo = fn ($s) => mb_convert_case(mb_strtolower((string) $s), MB_CASE_TITLE);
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
    .hoja { width: 215.9mm; height: 279.4mm; padding: 13mm 20mm 24mm; position: relative; page-break-after: always; overflow: hidden; }
    .hoja:last-child { page-break-after: auto; }
    .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--hdv-navy); padding-bottom: 5mm; }
    .logo img { height: 13mm; }
    .logo-txt { font-weight: 800; color: var(--hdv-navy); font-size: 14pt; }
    .fecha { font-size: 9pt; color: #6b7280; text-align: right; }
    .dest { margin-top: 6mm; font-size: 10pt; line-height: 1.45; }
    .dest strong { color: var(--hdv-navy); }
    h1 { margin: 6mm 0 3mm; font-size: 18pt; line-height: 1.2; color: var(--hdv-navy); font-weight: 800; }
    p { margin: 0 0 2.6mm; }
    .datos { width: 100%; border-collapse: collapse; margin: 2mm 0 4mm; font-size: 9.8pt; }
    .datos td { padding: 1.7mm 3.5mm; border-bottom: 1px solid #e5e7eb; }
    .datos td:first-child { color: #6b7280; width: 55%; }
    .datos td:last-child { font-weight: 700; text-align: right; color: #111827; }
    .datos tr.destacado td { background: #eff6ff; color: var(--hdv-navy); font-size: 11pt; }
    .cta { display: flex; gap: 6mm; align-items: center; margin-top: 4mm; padding: 4mm 5mm; border: 1.5px solid var(--hdv-accent); border-radius: 3mm; }
    .cta img { width: 27mm; height: 27mm; }
    .cta-t { font-size: 11pt; font-weight: 800; color: var(--hdv-navy); margin-bottom: 1.5mm; }
    .cta-s { font-size: 9.5pt; color: #374151; margin: 0 0 1mm; }
    .firma { margin-top: 5mm; font-size: 9.5pt; }
    .firma strong { display: block; color: var(--hdv-navy); }
    .pie { position: absolute; left: 20mm; right: 20mm; bottom: 10mm; font-size: 7.5pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2.5mm; line-height: 1.4; }
</style>
</head>
<body>
@foreach($cartas as $c)
@php
    $p = $c['p'];
    $calle = $titulo($p->calle);
    $col = $titulo($p->colonia);
@endphp
<div class="hoja">
    <div class="top">
        <div class="logo">@if($brandLogoSrc)<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<span class="logo-txt">{{ $brandLogoFallback }}</span>@endif</div>
        <div class="fecha">Ciudad de México, {{ $fecha }}<br>Ref. {{ strtoupper($p->codigo()) }}</div>
    </div>

    <div class="dest">
        <strong>Al propietario del inmueble</strong><br>
        {{ $calle }} {{ $p->numero }}<br>
        Col. {{ $col }}@if($p->cp), C.P. {{ $p->cp }}@endif<br>
        Alcaldía Benito Juárez, Ciudad de México
    </div>

    <h1>Su predio podría permitir hasta {{ $p->viviendas }} departamentos</h1>

    <p>Estimado propietario:</p>
    <p>En Home del Valle nos dedicamos a predios en Benito Juárez. Revisamos los datos públicos de SEDUVI y catastro de su inmueble; este es un estimado preliminar:</p>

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

    <p>Hay constructoras buscando predios como el suyo en {{ $col }}. Una constructora no paga por la casa: paga por lo que se puede construir. Por eso un predio así puede valer más como terreno que como casa.</p>
    <p>No le pedimos que decida nada. Le ofrecemos, sin costo ni compromiso, una revisión de su predio: confirmamos lo que permite (frente, forma del terreno y restricciones), le decimos cuánto vale como terreno y qué opciones tiene, de contado o a cambio de departamentos en el nuevo edificio. Y si no piensa vender, le sirve para conocer el valor real de su patrimonio.</p>

    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Vea el análisis completo de su predio</div>
            <p class="cta-s">Escanee el código con la cámara de su celular. También puede escribirnos por WhatsApp al <strong>{{ $contacto['whatsapp'] }}</strong> mencionando la referencia {{ strtoupper($p->codigo()) }}.</p>
        </div>
    </div>

    <div class="firma">
        Atentamente,
        <strong>{{ $contacto['nombre'] }}</strong>
        {{ $contacto['puesto'] }} · Home del Valle Bienes Raíces<br>
        {{ $contacto['telefono'] }} · {{ $contacto['email'] }}
    </div>

    <div class="pie">
        Estimado preliminar con datos públicos de SEDUVI y catastro de Benito Juárez (catastro 2021); no considera frente, restricciones ni normas particulares del predio y no sustituye el Certificado Único de Zonificación.
        Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx. Si no desea recibir más correspondencia, escríbanos con la referencia y no volveremos a enviarle.
    </div>
</div>
@endforeach
</body>
</html>
