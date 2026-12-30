{{--
    Carta «Al propietario» de CASA COMO RESIDENCIA o de DEPARTAMENTO (2026-12-14, docs/funcionalidades/prospeccion-predios.md).
    Mismo diseño que carta-prospeccion (constructora). Una hoja carta por inmueble.
    $cartas = [['n','ref','qr','calle','numero','interior','colonia','cp','alcaldia','m2','anio','terreno','precio'], ...]; $tipo = residencia|departamento.
    NUNCA el valor de SU inmueble: solo el rango publicado de $/m² de su colonia (Observatorio), y si no hay dato, nada.
--}}
@php
    include resource_path('views/pdf/_brand_data.php');
    $fmt = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : null;
    $tel = function ($t) { $d = substr(preg_replace('/\D/', '', (string) $t), -10); return strlen($d) === 10 ? substr($d, 0, 2) . ' ' . substr($d, 2, 4) . ' ' . substr($d, 6) : $t; };
    $esDepto = $tipo === 'departamento';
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
    ul { margin: 0 0 2.4mm; padding-left: 5mm; }
    li { margin-bottom: 1mm; }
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
    /* v3 (2026-12-30): posdata, aviso al inquilino y plusvalía oficial */
    .pd { font-size: 9.4pt; margin-top: 2.4mm; color: #1f2937; }
    .inquilino { font-size: 8.6pt; color: #6b7280; font-style: italic; margin-top: 1.2mm; }
    .shf { font-size: 9.4pt; background: #f0fdf4; border-radius: 2mm; padding: 1.8mm 3.5mm; margin: 0 0 2.4mm; color: #14532d; }
    .cta-t .tel { font-size: 15pt; }
    .pie { position: absolute; left: 20mm; right: 20mm; bottom: 8mm; font-size: 7.5pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2.5mm; line-height: 1.4; }
</style>
</head>
<body>
@foreach($cartas as $c)
@php
    $dir = trim($c['calle'] . ' ' . $c['numero']);
    $su = $esDepto ? 'su departamento' : 'su casa';
    $suLargo = $esDepto ? 'su departamento ' . $c['interior'] . ' en ' . $dir : 'su casa en ' . $dir;
    $pr = $c['precio'];
@endphp
<div class="hoja">
    <div class="top">
        <div class="logo">@if($brandLogoSrc)<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<span class="logo-txt">{{ $brandLogoFallback }}</span>@endif</div>
        <div class="fecha">Ciudad de México, {{ $fecha }}<br>Ref. {{ $c['ref'] }}</div>
    </div>

    <div class="dest">
        <strong>{{ $esDepto ? 'Al propietario del departamento ' . $c['interior'] : 'Al propietario o a la familia propietaria' }}</strong><br>
        {{ $dir }}@if($esDepto), depto. {{ $c['interior'] }}@endif<br>
        {{ trim(($c['colonia'] ? 'Col. ' . $c['colonia'] : '') . ($c['cp'] ? ', C.P. ' . $c['cp'] : ''), ', ') }}<br>
        Alcaldía {{ $c['alcaldia'] }}, Ciudad de México
        {{-- Muchas veces lo recibe quien renta, no el dueño (2026-12-30) --}}
        @if($esDepto)<div class="inquilino">Si usted renta este departamento, le agradeceremos hacerle llegar esta carta a su propietario.</div>@endif
    </div>

    {{-- Tabla de datos públicos: lo que dice catastro de su inmueble + el rango publicado de $/m² de su colonia --}}
    @php
        $tabla = function () use ($c, $esDepto, $fmt, $pr) {
            $f = [];
            if ($c['m2']) $f[] = [$esDepto ? 'Superficie de su departamento (catastro)' : 'Construcción registrada en catastro', $fmt($c['m2']) . ' m²' . ($c['anio'] ? ', de ' . $c['anio'] : '')];
            if (! $esDepto && $c['terreno']) $f[] = ['Superficie de terreno', $fmt($c['terreno']) . ' m²'];
            if ($pr) $f[] = ['Precio por m² de ' . $pr['tipo'] . ' ' . $pr['edad'] . ' en ' . $pr['colonia'], '$' . $fmt($pr['bajo']) . ' a $' . $fmt($pr['alto']), true];
            return $f;
        };
    @endphp

    @php
        // Plusvalía oficial de la SHF (avalúos): solo inmuebles de Benito Juárez; BJ a 5 años, nunca el nacional (2026-12-30)
        $shf = str_contains(mb_strtolower((string) $c['alcaldia']), 'benito') ? \App\Support\IndiceShfDatos::paraClientes() : null;
    @endphp
    @switch($c['n'])
    @case(2)
        @if($esDepto)
        <h1>¿Y si renta su departamento en {{ $dir }}?</h1>
        <div class="sub">Rentarlo bien también es cuidar su patrimonio</div>
        <p>Estimado propietario:</p>
        <p>Hace unas semanas le escribimos sobre el valor de su departamento. Muchos propietarios no quieren vender: prefieren rentarlo. Si es su caso, también le ayudamos:</p>
        <ul>
            <li><strong>Precio de renta con fundamento</strong>, según lo que se renta en su colonia.</li>
            <li><strong>Inquilino revisado</strong>: identidad, ingresos y referencias, antes de entregar llaves.</li>
            <li><strong>Contrato con garantía</strong> (póliza jurídica o aval) e inventario con fotos el día de la entrega.</li>
            <li>Si lo prefiere, <strong>administración</strong>: cobranza, mantenimiento e incidencias, sin que usted se ocupe.</li>
        </ul>
        <p>Se lo revisamos sin costo ni compromiso: le decimos cuánto podría rentar y cuánto vale hoy, para que decida qué le conviene más.</p>
        @else
        <h1>Vender su casa en {{ $dir }} sin abrirle la puerta a cualquiera</h1>
        <div class="sub">Compradores revisados, visitas acompañadas y un precio con fundamento</div>
        <p>Estimado propietario:</p>
        <p>Hace unas semanas le escribimos sobre el valor de su casa. Una de las cosas que más preocupa a quien piensa vender es meter a desconocidos a su casa. Así lo hacemos nosotros:</p>
        <ul>
            <li><strong>Solo entran compradores revisados</strong>: identificación y capacidad de pago antes de la visita.</li>
            <li><strong>Siempre acompañados</strong> por alguien de nuestro equipo, en el horario que usted elija.</li>
            <li><strong>Un precio con fundamento</strong>: comparamos su casa con las que se ofrecen en su colonia, para no regalarla ni quedarse sin compradores.</li>
            <li><strong>Usted decide todo</strong>: nada se publica ni se ofrece sin su autorización por escrito.</li>
        </ul>
        <p>Y si no quiere vender, también le ayudamos a rentarla bien. Se lo revisamos sin costo ni compromiso.</p>
        @endif
        <p class="conf"><strong>Todo es confidencial y seguro:</strong> no publicamos {{ $su }} ni lo ofrecemos a nadie sin su autorización por escrito. Nunca le pediremos documentos ni dinero por carta o por teléfono; puede visitarnos en Heriberto Frías 903-A.</p>
    @break
    @case(3)
        <h1>Esta es nuestra última carta sobre {{ $suLargo }}</h1>
        <div class="sub">Su referencia sigue activa</div>
        <p>Estimado propietario:</p>
        <p>Le escribimos en las últimas semanas porque conocemos bien su colonia y sabemos lo que vale un inmueble como el suyo. No queremos insistir: después de esta carta no volveremos a escribirle.</p>
        @php $filas = $tabla(); @endphp
        @if($filas)
        <table class="datos">
            @foreach($filas as $f)<tr @if($f[2] ?? false) class="destacado" @endif><td>{{ $f[0] }}</td><td>{{ $f[1] }}</td></tr>@endforeach
        </table>
        @endif
        <p>Si algún día quiere saber cuánto vale {{ $su }} para vender, rentar, heredar o solo conocer su patrimonio, una llamada basta. La opinión de valor sigue siendo sin costo ni compromiso.</p>
        <p class="conf"><strong>Todo es confidencial y seguro:</strong> no publicamos {{ $su }} ni lo ofrecemos a nadie sin su autorización por escrito. Nunca le pediremos documentos ni dinero por carta o por teléfono; puede visitarnos en Heriberto Frías 903-A.</p>
    @break
    @default
        <h1>¿Sabe cuánto vale hoy {{ $suLargo }}?</h1>
        <div class="sub">@if($pr)En {{ $pr['colonia'] }}, {{ str_starts_with($pr['tipo'], 'casa') ? 'las' : 'los' }} {{ $pr['tipo'] }} {{ $pr['edad'] }} se ofrecen entre ${{ $fmt($pr['bajo']) }} y ${{ $fmt($pr['alto']) }} por m²@else Se lo decimos sin costo ni compromiso @endif</div>
        <p>Estimado propietario:</p>
        <p>Somos Home del Valle, con 30 años en el mercado inmobiliario y oficina en Heriberto Frías 903-A, aquí en la colonia Del Valle. Seguimos cada mes los precios de {{ $esDepto ? 'departamentos' : 'casas' }} de la zona. Estos son los datos públicos de {{ $su }}:</p>
        @php $filas = $tabla(); @endphp
        @if($filas)
        <table class="datos">
            @foreach($filas as $f)<tr @if($f[2] ?? false) class="destacado" @endif><td>{{ $f[0] }}</td><td>{{ $f[1] }}</td></tr>@endforeach
        </table>
        @endif
        @if($shf)<p class="shf">Según la Sociedad Hipotecaria Federal, el valor de la vivienda en Benito Juárez <strong>subió {{ number_format($shf['bj5'], 1) }}% en cinco años</strong> ({{ number_format($shf['bj1'], 1) }}% en el último).</p>@endif
        <p>El valor de {{ $su }} no es solo el precio por m²: {{ $esDepto ? 'el piso, la vista, el estado, el estacionamiento y las amenidades del edificio' : 'el estado de la casa, el terreno, la luz, el estacionamiento y la calle' }} lo mueven hacia arriba o hacia abajo.</p>
        <p>Le ofrecemos, sin costo ni compromiso, una <strong>opinión de valor</strong> de {{ $su }}: cuánto vale hoy, a qué precio conviene salir y cuánto le quedaría en mano si vende{{ $esDepto ? ', y cuánto podría rentar' : '; y si su terreno tuviera más valor para una constructora, también se lo decimos' }}. Si no piensa vender, le sirve para conocer el valor real de su patrimonio.</p>
        <p class="conf"><strong>Todo es confidencial y seguro:</strong> no publicamos {{ $su }} ni lo ofrecemos a nadie sin su autorización por escrito. Nunca le pediremos documentos ni dinero por carta o por teléfono; puede visitarnos en Heriberto Frías 903-A.</p>
    @endswitch

    <div class="cta">
        <img src="{{ $c['qr'] }}" alt="Código QR">
        <div>
            <div class="cta-t">Escríbanos por WhatsApp o llámenos: <span class="tel">{{ $tel($contacto['whatsapp']) }}</span></div>
            <p class="cta-s">Solo mencione su referencia <strong>{{ $c['ref'] }}</strong>. Si prefiere verlo antes, escanee el código con su celular o entre a <strong>homedelvalle.mx/c/{{ $c['ref'] }}</strong>: ya cargamos los m² de {{ $su }} para un primer cálculo.</p>
        </div>
    </div>

    <div class="firma">
        Atentamente,<br><strong style="display:inline;">{{ $contacto['nombre'] }}</strong> · {{ $contacto['puesto'] }}, Home del Valle Bienes Raíces · {{ $tel($contacto['telefono']) }} · {{ $contacto['email'] }}
    </div>
    <p class="pd"><strong>P.D.</strong> @if($c['n'] >= 3) Su referencia no vence: si nos escribe dentro de un año, la seguimos teniendo.
        @elseif($esDepto) El 19 de junio de 2027 entra en vigor la Ley de Rentas Justas de la Ciudad de México. Si lo tiene rentado o piensa rentarlo, con gusto le explicamos qué cambia para usted.
        @elseif($c['n'] === 2) Si prefiere no vender, también le decimos cuánto podría rentar su casa.
        @else Si la casa es de varios hermanos o sigue a nombre de un familiar que falleció, también les orientamos: es muy común y tiene solución.
    @endif</p>

    <div class="pie">
        Superficie según catastro (puede no coincidir con la escritura). El precio por m² es el rango publicado de la oferta en su colonia (Observatorio de precios de Home del Valle); no es el valor de su inmueble.
        Home del Valle · {{ $contacto['direccion'] }} · homedelvalle.mx · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad. Si no desea recibir más correspondencia, escríbanos con la referencia y no volveremos a enviarle.
    </div>
</div>
@endforeach
</body>
</html>
