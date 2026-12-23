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
    .pie { position: absolute; left: 20mm; right: 20mm; bottom: 8mm; font-size: 7.5pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2.5mm; line-height: 1.4; }
</style>
</head>
<body>
@foreach($cartas as $c)
@php
    $p = $c['p'];
    // «Mier Y Pesado» → «Mier y Pesado»: conectores en minúscula dentro del nombre de la calle (2026-12-14)
    $calle = preg_replace_callback('/(?<=\s)(Y|E|De|Del|La|Las|Los|El)(?=\s)/u', fn ($m) => mb_strtolower($m[0]), $titulo($p->calle));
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

    {{-- Secuencia de 4 cartas (manual «Captar exclusivas por carta», 2026-12-09): mismo predio y referencia, distinto ángulo.
         1 = valor como terreno · 2 = quedarse en la colonia (permuta) · 3 = familia / sucesión · 4 = despedida. --}}
    @switch($numeroCarta ?? 1)
    @case(2)
    <h1>¿Y si se quedara en su colonia, en un departamento nuevo?</h1>
    <div class="sub">Su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }} permitiría hasta {{ $p->viviendas }} departamentos</div>
    <p>Estimado propietario:</p>
    <p>Hace unas semanas le escribimos sobre su {{ $loQueTiene }}. Hoy le escribimos por algo que nos dicen muchos propietarios: «no me quiero ir de la colonia». Estos son los datos públicos de su predio:</p>
    <table class="datos">
        <tr><td>Zonificación</td><td>{{ $p->clave }} · hasta {{ $p->niveles }} niveles</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Lo que se podría construir en total (estimado)</td><td>{{ $n($p->construible) }} m²</td></tr>
        <tr class="destacado"><td>Departamentos (estimado)</td><td>hasta {{ $p->viviendas }}</td></tr>
        @if($p->existente)
        <tr><td>Construcción registrada en catastro</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>
        @endif
        @if($p->multiplo && $p->multiplo >= 1.3)
        <tr><td>Se podría construir</td><td>unas {{ $p->multiplo }} veces lo que hay hoy</td></tr>
        @endif
    </table>
    <p>Hay una forma de vender sin irse: la <strong>permuta</strong>. Usted aporta su terreno y la constructora le paga con uno o más departamentos nuevos en el edificio que se construya ahí mismo y, según el caso, con una parte en efectivo. Cuántos le tocarían depende del valor de su terreno y del proyecto.</p>
    <p>Se lo revisamos sin costo ni compromiso: confirmamos lo que permite su predio, cuánto vale como terreno y cuánto le tocaría de contado o en departamentos. Usted decide si le interesa. Somos Home del Valle, con oficina en Heriberto Frías 903-A, en la colonia Del Valle.</p>
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito.</p>
    @break
    @case(3)
    <h1>Si la {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }} es de la familia o está en sucesión</h1>
    <div class="sub">Lo primero es saber cuánto vale y qué papeles faltan</div>
    <p>Estimado propietario:</p>
    <p>Muchas casas como la suya son hoy de varios hermanos o siguen a nombre de un familiar que ya falleció. Antes de decidir nada, a la familia le sirve tener claro cuánto vale la propiedad como terreno, qué trámites faltan (sucesión, escrituras) y qué opciones hay para que nadie salga perdiendo. Estos son los datos públicos de su predio:</p>
    <table class="datos">
        <tr><td>Zonificación</td><td>{{ $p->clave }} · hasta {{ $p->niveles }} niveles</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Lo que se podría construir en total (estimado)</td><td>{{ $n($p->construible) }} m²</td></tr>
        <tr class="destacado"><td>Departamentos (estimado)</td><td>hasta {{ $p->viviendas }}</td></tr>
        @if($p->existente)
        <tr><td>Construcción registrada en catastro</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>
        @endif
        @if($p->multiplo && $p->multiplo >= 1.3)
        <tr><td>Se podría construir</td><td>unas {{ $p->multiplo }} veces lo que hay hoy</td></tr>
        @endif
    </table>
    <p>Le ayudamos sin costo ni compromiso: revisamos su predio, le decimos qué documentos pediría el notario y qué opciones tiene la familia, de contado o a cambio de departamentos en el nuevo edificio. Somos Home del Valle, con oficina en Heriberto Frías 903-A, en la colonia Del Valle.</p>
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito.</p>
    @break
    @case(4)
    <h1>Esta es nuestra última carta sobre su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }}</h1>
    <div class="sub">Su predio permitiría hasta {{ $p->viviendas }} departamentos</div>
    <p>Estimado propietario:</p>
    <p>Le escribimos en las últimas semanas porque su predio es de los que buscan las constructoras en {{ $col }}. No queremos insistir: después de esta carta no volveremos a escribirle.</p>
    <table class="datos">
        <tr><td>Zonificación</td><td>{{ $p->clave }} · hasta {{ $p->niveles }} niveles</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Lo que se podría construir en total (estimado)</td><td>{{ $n($p->construible) }} m²</td></tr>
        <tr class="destacado"><td>Departamentos (estimado)</td><td>hasta {{ $p->viviendas }}</td></tr>
        @if($p->existente)
        <tr><td>Construcción registrada en catastro</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>
        @endif
        @if($p->multiplo && $p->multiplo >= 1.3)
        <tr><td>Se podría construir</td><td>unas {{ $p->multiplo }} veces lo que hay hoy</td></tr>
        @endif
    </table>
    <p>Si algún día quiere saber cuánto vale su {{ $loQueTiene }} como terreno, para vender, para heredar o solo para conocer su patrimonio, su referencia sigue activa. Una llamada basta, y la revisión sigue siendo sin costo ni compromiso.</p>
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito.</p>
    @break
    @default
    {{-- Título: el valor de SU casa (lo que le importa), y luego el dato que lo explica (2026-12-09) --}}
    <h1>Su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }} podría valer más como terreno</h1>
    <div class="sub">La zonificación de su predio permitiría hasta {{ $p->viviendas }} departamentos</div>

    <p>Estimado propietario:</p>
    <p>Somos Home del Valle, con oficina en Heriberto Frías 903-A, aquí en la colonia Del Valle. Con la zonificación oficial de la Ciudad y el catastro hicimos este estimado preliminar de su predio:</p>

    <table class="datos">
        <tr><td>Zonificación</td><td>{{ $p->clave }} · hasta {{ $p->niveles }} niveles</td></tr>
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Lo que se podría construir en total (estimado)</td><td>{{ $n($p->construible) }} m²</td></tr>
        <tr class="destacado"><td>Departamentos (estimado)</td><td>hasta {{ $p->viviendas }}</td></tr>
        @if($p->existente)
        <tr><td>Construcción registrada en catastro</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>
        @endif
        @if($p->multiplo && $p->multiplo >= 1.3)
        <tr><td>Se podría construir</td><td>unas {{ $p->multiplo }} veces lo que hay hoy</td></tr>
        @endif
    </table>

    <p>Las constructoras con las que trabajamos buscan predios en {{ $col }}. Para ellas, el valor de una propiedad como la suya está en el terreno y en lo que permite construir, más que en la construcción actual. Por eso puede valer más como terreno que como {{ $loQueTiene === 'casa' ? 'casa' : 'lote' }}, aunque no siempre es así.</p>
    <p>No le pedimos que decida nada. Le ofrecemos, sin costo ni compromiso, una revisión de su predio: confirmamos lo que permite (frente, forma del terreno y restricciones) y <strong>le decimos si le conviene más venderla como {{ $loQueTiene === 'casa' ? 'casa' : 'lote' }} o como terreno</strong>, y qué opciones tiene, de contado o a cambio de departamentos en el nuevo edificio. Si no piensa vender, le sirve para conocer el valor real de su patrimonio. Y si la propiedad es de varios familiares o está en sucesión, también le orientamos.</p>
    <p class="conf"><strong>Todo es confidencial:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito.</p>

    @endswitch

    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Llámenos o escríbanos por WhatsApp: <span class="tel">{{ $tel($contacto['whatsapp']) }}</span></div>
            <p class="cta-s">Mencione la referencia <strong>{{ strtoupper($p->codigo()) }}</strong>. O escanee el código con la cámara de su celular para ver el análisis completo de su predio, o entre a <strong>homedelvalle.mx/c/{{ strtoupper($p->codigo()) }}</strong></p>
        </div>
    </div>

    <div class="firma">
        Atentamente, <strong style="display:inline;">{{ $contacto['nombre'] }}</strong> · {{ $contacto['puesto'] }}, Home del Valle Bienes Raíces<br>
        {{ $tel($contacto['telefono']) }} · {{ $contacto['email'] }}
    </div>

    <div class="pie">
        Estimado preliminar con la zonificación oficial de la Ciudad (antes SEDUVI) y el catastro de Benito Juárez (2021). Los departamentos salen de la densidad que permite su zonificación; lo construible, del terreno sin el área libre por los niveles. No considera frente, restricciones ni normas particulares del predio y no sustituye el Certificado Único de Zonificación.
        Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad. Si no desea recibir más correspondencia, escríbanos con la referencia y no volveremos a enviarle.
    </div>
</div>
@endforeach
</body>
</html>
