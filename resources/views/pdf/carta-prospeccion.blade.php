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
    /* Carta v3 (2026-12-30): dos datos en grande en vez de la tabla técnica, ventajas, posdata */
    .claves { display: flex; gap: 4mm; margin: 2mm 0 1.5mm; }
    .clave { flex: 1; background: #eff6ff; border-radius: 2.5mm; padding: 2.6mm 4mm; }
    .clave b { display: block; font-size: 17pt; line-height: 1.1; color: var(--hdv-navy); font-weight: 800; }
    .clave span { font-size: 8.8pt; color: #374151; }
    .tecnico { font-size: 8.4pt; color: #6b7280; margin: 0 0 2.6mm; }
    ul.ventajas { margin: 0 0 2.4mm; padding-left: 4.5mm; }
    ul.ventajas li { margin-bottom: .9mm; }
    .pd { font-size: 9.4pt; margin-top: 2.4mm; color: #1f2937; }
    .cta-t .tel { font-size: 15pt; }
    .ficha td { padding: 2mm 3.5mm; }
    .ficha .exp { font-size: 8pt; color: #9ca3af; }
    .h2f { font-size: 11.5pt; color: var(--hdv-navy); margin: 4mm 0 1.5mm; }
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
         1 = valor como terreno · 2 = quedarse en la colonia (permuta) · 3 = familia / sucesión · 4 = despedida.
         v3 (2026-12-30, revisión con Alejandro): dos datos en grande (no la tabla técnica, que es jerga para el dueño),
         POR QUÉ con nosotros, WhatsApp como contacto principal, firma de una persona y posdata. Nada inventado. --}}
    @php
        $multiplo = $p->multiplo && $p->multiplo >= 1.3 ? $p->multiplo : null;
        // Sin densidad oficial (Nápoles, Programa Parcial): m² de construcción en vez de departamentos; nunca se inventan
        $loQueCabe = $p->viviendas ? 'hasta ' . $p->viviendas . ' departamentos' : 'hasta ' . $n($p->construible) . ' m² de construcción';
        $tecnico = 'Terreno de ' . $n($p->terreno) . ' m² · zonificación ' . $p->clave . ' (lo que la Ciudad permite construir: hasta ' . $p->niveles . ' niveles)'
            . ($p->existente ? ' · construcción actual ' . $n($p->existente) . ' m²' . ($p->anio ? ', de ' . $p->anio : '') : '') . '.';
    @endphp
    @switch($numeroCarta ?? 1)
    @case(2)
    {{-- v4 (2026-12-30): «¿Ya le hicieron una oferta?» + las condiciones del dueño (contado, departamentos o mixto). Misma
         carta 2 de la secuencia para no desordenar a quien ya va a la mitad. --}}
    <h1>¿Ya le hicieron una oferta por su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }}?</h1>
    <div class="sub">Antes de aceptarla, permítanos revisarla sin costo</div>
    <p>Estimado propietario:</p>
    <p>Hace unas semanas le escribimos sobre su {{ $loQueTiene }}, donde se podrían construir {{ $loQueCabe }}. Si alguien ya le hizo una oferta por ella, o se la hace pronto, antes de aceptarla permítanos revisarla.</p>
    <p>Quien le hace una oferta ya calculó cuánto le dejará el edificio que construiría en su terreno. <strong>Nosotros hacemos ese mismo cálculo, del lado de usted</strong>, y le decimos si la oferta es justa.</p>
    <ul class="ventajas">
        <li><strong>Usted pone las condiciones:</strong> solo de contado, o una parte en departamentos nuevos en el mismo edificio (así no tiene que irse de su colonia), o una mezcla de las dos.</li>
        <li><strong>Solo le presentamos ofertas que respeten esas condiciones</strong>, de las constructoras de nuestra cartera que revisan predios como el suyo.</li>
        <li><strong>Usted decide:</strong> nada se ofrece a nadie sin su autorización por escrito.</li>
    </ul>
    <p class="tecnico">{{ $tecnico }}</p>
    @break
    @case(3)
    <h1>Si la {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }} es de la familia o está en sucesión</h1>
    <div class="sub">Lo primero es saber cuánto vale y qué papeles faltan</div>
    <p>Estimado propietario:</p>
    <p>Muchas casas como la suya son hoy de varios hermanos o siguen a nombre de un familiar que ya falleció. Antes de decidir nada, a la familia le sirve tener claro tres cosas:</p>
    <ul class="ventajas">
        <li><strong>Cuánto vale</strong> la propiedad como casa y como terreno (en su terreno se podrían construir {{ $loQueCabe }}).</li>
        <li><strong>Qué papeles faltan</strong>: sucesión, escrituras, predial, y qué pediría el notario.</li>
        <li><strong>Qué opciones hay</strong> para que nadie salga perdiendo: vender de contado, a cambio de departamentos o conservarla.</li>
    </ul>
    <p>Se lo revisamos sin costo ni compromiso, con 30 años de experiencia en lo legal y lo inmobiliario. Usted y su familia deciden.</p>
    <p class="tecnico">{{ $tecnico }}</p>
    @break
    @case(4)
    <h1>Esta es nuestra última carta sobre su {{ $loQueTiene }} en {{ $calle }} {{ $p->numero }}</h1>
    <div class="sub">Su referencia sigue activa</div>
    <p>Estimado propietario:</p>
    <p>Le escribimos en las últimas semanas porque en su terreno se podrían construir {{ $loQueCabe }}, y eso puede cambiar mucho lo que vale. No queremos insistir: después de esta carta no volveremos a escribirle.</p>
    <p>Si algún día quiere saber cuánto vale su {{ $loQueTiene }}, para vender, para heredar o solo para conocer su patrimonio, una llamada basta. La revisión sigue siendo sin costo ni compromiso.</p>
    <p class="tecnico">{{ $tecnico }}</p>
    @break
    @default
    {{-- Título: el valor de SU casa (lo que le importa), y luego el dato que lo explica (2026-12-09) --}}
    <h1>@if($loQueTiene === 'casa')Su casa en {{ $calle }} {{ $p->numero }} podría valer más como terreno @else Lo que permite construir su terreno en {{ $calle }} {{ $p->numero }} @endif</h1>
    <div class="sub">Un estimado preliminar con los datos oficiales de la Ciudad</div>
    <p>Estimado propietario:</p>
    <p>Somos Home del Valle, con 30 años en el mercado inmobiliario y oficina en Heriberto Frías 903-A, aquí en la colonia Del Valle. Revisamos los datos oficiales de su predio:</p>
    <div class="claves">
        @if($p->viviendas)<div class="clave"><b>hasta {{ $p->viviendas }}</b><span>departamentos se podrían construir en su terreno</span></div>
        @else<div class="clave"><b>{{ $n($p->construible) }} m²</b><span>de construcción se podrían hacer en su terreno</span></div>@endif
        @if($multiplo)<div class="clave"><b>{{ $multiplo }} veces</b><span>lo que hay construido hoy</span></div>
        @else<div class="clave"><b>{{ $n($p->terreno) }} m²</b><span>de terreno</span></div>@endif
    </div>
    <p class="tecnico">El detalle de estos datos va en la <strong>Ficha de su predio</strong>, en la hoja anexa.</p>
    <p>Para una constructora, el valor de su {{ $loQueTiene }} está en lo que permite construir. Por eso a veces vale más como terreno, y a veces no: <strong>antes de que alguien le haga una oferta</strong>, le decimos sin costo si le conviene más vender como {{ $loQueTiene === 'casa' ? 'casa' : 'lote' }} o como terreno.</p>
    <ul class="ventajas">
        <li><strong>Hacemos los números del lado de usted.</strong> Una constructora calcula cuánto le dejará el edificio que hará en su terreno; nosotros también, para defender su precio y llegar a uno justo que sí se cierre.</li>
        <li><strong>Presentamos su predio a varias constructoras de nuestra cartera</strong> que revisan predios como el suyo, con sus condiciones: solo de contado o una parte en departamentos nuevos.</li>
        <li><strong>Nos encargamos de lo legal y lo fiscal:</strong> escrituras, sucesión, impuestos y el contrato.</li>
    </ul>
    @endswitch
    <p class="conf"><strong>Todo es confidencial y seguro:</strong> no publicamos su {{ $loQueTiene }} ni la ofrecemos a nadie sin su autorización por escrito. Nunca le pediremos documentos ni dinero por carta o por teléfono; puede visitarnos en Heriberto Frías 903-A. Los datos de su predio son públicos (zonificación y catastro de la Ciudad).</p>

    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Escríbanos por WhatsApp o llámenos: <span class="tel">{{ $tel($contacto['whatsapp']) }}</span></div>
            <p class="cta-s">Solo mencione su referencia <strong>{{ strtoupper($p->codigo()) }}</strong>. Si prefiere verlo antes, escanee el código con su celular o entre a <strong>homedelvalle.mx/c/{{ strtoupper($p->codigo()) }}</strong>.</p>
        </div>
    </div>

    <div class="firma">
        Atentamente,<br><strong style="display:inline;">{{ $contacto['nombre'] }}</strong> · {{ $contacto['puesto'] }}, Home del Valle Bienes Raíces · {{ $tel($contacto['telefono']) }} · {{ $contacto['email'] }}
    </div>
    <p class="pd"><strong>P.D.</strong> @switch($numeroCarta ?? 1)
        @case(2) Si ya tiene una oferta por escrito, mándenos una foto por WhatsApp con su referencia: se la revisamos sin costo. @break
        @case(3) La primera plática es solo para orientarles: no tienen que decidir nada ni traer papeles. @break
        @case(4) Su referencia no vence: si nos escribe dentro de un año, la seguimos teniendo. @break
        @default Si la propiedad es de varios hermanos o está en sucesión, empezamos por ahí: es muy común y tiene solución.
    @endswitch</p>

    <div class="pie">
        @if(($numeroCarta ?? 1) === 1)Estimado preliminar con la zonificación oficial de la Ciudad (antes SEDUVI) y el catastro de Benito Juárez (2021); detalle y alcance en la ficha anexa.
        @else Estimado preliminar con la zonificación oficial de la Ciudad (antes SEDUVI) y el catastro de Benito Juárez (2021). Los departamentos salen de la densidad que permite su zonificación; lo construible, del terreno sin el área libre por los niveles. No considera frente, restricciones ni normas particulares del predio y no sustituye el Certificado Único de Zonificación.@endif
        Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad. Si no desea recibir más correspondencia, escríbanos con la referencia y no volveremos a enviarle.
    </div>
</div>
{{-- Ficha de su predio (v4, 2026-12-30): hoja aparte que acompaña a la carta 1. La carta es personal y corta; la ficha
     es lo técnico, explicado, para guardarla y enseñarla a la familia. Nunca pesos. --}}
@if(($numeroCarta ?? 1) === 1)
<div class="hoja">
    <div class="top">
        <div class="logo">@if($brandLogoSrc)<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<span class="logo-txt">{{ $brandLogoFallback }}</span>@endif</div>
        <div class="fecha">Ficha de su predio<br>Ref. {{ strtoupper($p->codigo()) }}</div>
    </div>
    <h1 style="margin-top:7mm;">Ficha de su predio: {{ $calle }} {{ $p->numero }}</h1>
    <div class="sub">Col. {{ $col }} · estimado preliminar con los datos oficiales de la Ciudad</div>
    <table class="datos ficha">
        <tr><td>Superficie de terreno</td><td>{{ $n($p->terreno) }} m²</td></tr>
        <tr><td>Zonificación<br><span class="exp">Uso permitido (H = habitacional, HM = habitacional mixto), niveles y porcentaje del terreno que debe quedar libre</span></td><td>{{ $p->clave }}</td></tr>
        <tr><td>Niveles que se pueden construir</td><td>hasta {{ $p->niveles }}</td></tr>
        @if($p->area_libre)<tr><td>Terreno que debe quedar libre</td><td>{{ $p->area_libre }}%</td></tr>@endif
        <tr><td>Construcción total permitida (estimado)<br><span class="exp">Terreno sin el área libre, por los niveles</span></td><td>{{ $n($p->construible) }} m²</td></tr>
        @if($p->viviendas)<tr class="destacado"><td>Departamentos (estimado)<br><span class="exp">Según la densidad que permite su zonificación</span></td><td>hasta {{ $p->viviendas }}</td></tr>
        @else<tr class="destacado"><td>Departamentos<br><span class="exp">Su colonia tiene normas propias de densidad: el número lo confirmamos en la visita</span></td><td>por confirmar</td></tr>@endif
        @if($p->existente)<tr><td>Construcción actual (catastro)</td><td>{{ $n($p->existente) }} m²@if($p->anio), de {{ $p->anio }}@endif</td></tr>@endif
        @if($multiplo)<tr><td>Se podría construir</td><td>unas {{ $multiplo }} veces lo que hay hoy</td></tr>@endif
    </table>
    <h2 class="h2f">Qué significa para usted</h2>
    <p>Con estos datos, una constructora calcula cuántos departamentos podría vender en su terreno y, con eso, cuánto puede pagar por él. <strong>Nosotros hacemos ese mismo cálculo del lado de usted</strong>, para que su precio no se quede corto y llegue a uno justo que sí se cierre.</p>
    <h2 class="h2f">Qué confirmamos en la visita</h2>
    <ul class="ventajas">
        <li>El frente y la forma del terreno, y si hay restricciones o normas particulares que cambien lo que se puede construir.</li>
        <li>Los papeles: escritura, predial y, si aplica, la sucesión.</li>
        <li>Sus condiciones: si prefiere solo contado, departamentos nuevos en el mismo edificio o una mezcla.</li>
        <li>Cuánto vale su {{ $loQueTiene }} como {{ $loQueTiene === 'casa' ? 'casa' : 'lote' }} y como terreno, y cuál le conviene más.</li>
    </ul>
    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Escríbanos por WhatsApp o llámenos: <span class="tel">{{ $tel($contacto['whatsapp']) }}</span></div>
            <p class="cta-s">Mencione su referencia <strong>{{ strtoupper($p->codigo()) }}</strong>, o entre a <strong>homedelvalle.mx/c/{{ strtoupper($p->codigo()) }}</strong>.</p>
        </div>
    </div>
    <div class="pie">
        Estimado preliminar con la zonificación oficial de la Ciudad (antes SEDUVI) y el catastro de Benito Juárez (2021). No considera frente, restricciones ni normas particulares del predio y no sustituye el Certificado Único de Zonificación. Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx
    </div>
</div>
@endif
@endforeach
</body>
</html>
