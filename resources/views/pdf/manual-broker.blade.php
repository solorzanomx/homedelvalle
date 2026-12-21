@php include(resource_path('views/pdf/_brand_data.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Manual del Broker — Proceso de Captación</title>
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
    font-size: 13px;
    line-height: 1.6;
    width: 215.9mm;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.page {
    width: 215.9mm;
    height: 279.4mm;
    display: flex;
    flex-direction: column;
    overflow: hidden;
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
.page-body  { flex: 1; overflow: hidden; display: flex; flex-direction: column; }
.inner      { flex: 1; padding: 40px 52px 16px; display: flex; flex-direction: column; overflow: hidden; }
.page-foot  {
    flex-shrink: 0; border-top: 1px solid #e2e8f0; padding: 8px 52px;
    display: flex; justify-content: space-between; align-items: center;
    font-size: 9.5px; color: #94a3b8;
}
.page-foot strong { color: var(--hdv-navy); font-weight: 600; }

.cover-body { flex: 1; background: var(--hdv-navy); padding: 60px 52px; display: flex; flex-direction: column; }
.cover-foot { flex-shrink: 0; background: #17154a; padding: 12px 52px; display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: rgba(199,210,254,.55); border-top: 1px solid rgba(255,255,255,.08); }
.cover-foot strong { color: rgba(199,210,254,.85); }
.cover-logo { height: 44px; max-width: 200px; object-fit: contain; object-position: left; margin-bottom: 40px; }
.cover-logo-text { font-size: 12px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: rgba(199,210,254,.5); margin-bottom: 40px; }
.cover-tag { display: inline-block; background: rgba(37,99,235,.18); border: 1px solid rgba(37,99,235,.4); color: #93c5fd; font-size: 9px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 3px 11px; border-radius: 20px; margin-bottom: 16px; }
.cover-title { font-size: 34px; font-weight: 800; color: #fff; line-height: 1.15; letter-spacing: -.4px; margin-bottom: 10px; }
.cover-sub   { font-size: 15px; font-weight: 300; color: rgba(199,210,254,.8); max-width: 420px; }
.cover-spacer { flex: 1; min-height: 10px; }
.cover-index { border-top: 1px solid rgba(255,255,255,.1); padding-top: 20px; }
.cover-index .label { font-size: 8px; letter-spacing: 2px; text-transform: uppercase; color: rgba(199,210,254,.35); margin-bottom: 10px; }
.cover-index ol { list-style: none; counter-reset: idx; }
.cover-index li { counter-increment: idx; font-size: 12.5px; color: rgba(199,210,254,.85); padding: 5px 0; }
.cover-index li::before { content: counter(idx) "."; color: #93c5fd; font-weight: 700; margin-right: 8px; }

.section-tag { font-size: 8.5px; font-weight: 700; letter-spacing: 2.5px; text-transform: uppercase; color: #94a3b8; margin-bottom: 5px; }
.section-h2  { font-size: 22px; font-weight: 800; color: var(--hdv-navy); line-height: 1.2; letter-spacing: -.3px; margin-bottom: 7px; }
.accent-bar  { width: 28px; height: 3px; background: var(--hdv-accent); border-radius: 2px; margin-bottom: 20px; }
p { color: #475569; font-size: 12.5px; line-height: 1.75; margin-bottom: 11px; }
strong { color: #1e293b; }
h3.sub { font-size: 13px; font-weight: 700; color: var(--hdv-navy); margin: 14px 0 6px; }

.steps { list-style: none; margin: 12px 0; }
.steps li { padding: 9px 0 9px 38px; position: relative; border-bottom: 1px solid #f1f5f9; color: #475569; font-size: 12.5px; }
.steps li:last-child { border-bottom: none; }
.step-n { position: absolute; left: 0; top: 7px; width: 24px; height: 24px; border-radius: 50%; background: var(--hdv-navy); color: #fff; font-size: 10.5px; font-weight: 700; display: flex; align-items: center; justify-content: center; }

.blist { list-style: none; margin: 10px 0 16px; }
.blist li { padding: 8px 0 8px 22px; position: relative; border-bottom: 1px solid #f1f5f9; color: #475569; font-size: 12.5px; line-height: 1.5; }
.blist li:last-child { border-bottom: none; }
.blist li::before { content: ''; position: absolute; left: 0; top: 15px; width: 6px; height: 6px; border-radius: 50%; background: var(--hdv-accent); }

.mkt-box { background: #f8fafc; border-left: 3px solid var(--hdv-accent); border-radius: 0 8px 8px 0; padding: 14px 18px; margin: 12px 0; }
.mkt-box h4 { font-size: 11.5px; font-weight: 700; color: var(--hdv-navy); margin-bottom: 4px; }
.mkt-box p { font-size: 12px; color: #334155; line-height: 1.7; margin: 0; }

.insight-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 10px 14px; margin-top: 12px; }
.insight-box p { font-size: 11.5px; color: #78350f; margin: 0; line-height: 1.5; }
.insight-box strong { color: #92400e; }

.warn-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px 16px; margin: 12px 0; }
.warn-box p { font-size: 11.5px; color: #991b1b; margin: 0 0 6px; line-height: 1.5; }
.warn-box p:last-child { margin-bottom: 0; }

.cmp-table { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 0; }
.cmp-table th { padding: 7px 10px; text-align: left; font-size: 8.5px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.cmp-table th:first-child { color: #94a3b8; background: #f8fafc; border-radius: 6px 0 0 0; width: 38%; }
.cmp-table th:last-child  { color: #fff; background: var(--hdv-navy); border-radius: 0 6px 0 0; }
.cmp-table td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; color: #475569; vertical-align: top; line-height: 1.5; }
.cmp-table tr:last-child td { border-bottom: none; }

.err-list { list-style: none; margin: 10px 0; counter-reset: err; }
.err-list li { counter-increment: err; padding: 8px 0 8px 30px; position: relative; border-bottom: 1px solid #f1f5f9; color: #475569; font-size: 12px; line-height: 1.5; }
.err-list li:last-child { border-bottom: none; }
.err-list li::before { content: counter(err); position: absolute; left: 0; top: 7px; width: 20px; height: 20px; border-radius: 50%; background: #fef2f2; color: #dc2626; font-size: 10px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
</style>
</head>
<body>

{{-- ═══════════ PORTADA ═══════════ --}}
<div class="page">
  <div class="cover-body">
    @if(!empty($brandLogoSrcLight))
      <img src="{{ $brandLogoSrcLight }}" class="cover-logo" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))
      <img src="{{ $brandLogoSrc }}" class="cover-logo" alt="Home del Valle">
    @else
      <div class="cover-logo-text">Home del Valle · Bienes Raíces</div>
    @endif

    <div class="cover-tag">Uso Interno · Confidencial</div>
    <h1 class="cover-title">Manual del Broker<br>Proceso de Captación</h1>
    <p class="cover-sub">Qué hacer, en qué momento y con qué herramienta del sistema — desde que llega un lead de propietario hasta que firma el Acuerdo de Representación.</p>

    <div class="cover-spacer"></div>

    <div class="cover-index">
      <div class="label">Contenido</div>
      <ol>
        <li>Principios generales</li>
        <li>Etapa: Lead</li>
        <li>La primera llamada</li>
        <li>Seguimiento de leads: primer contacto y secuencias</li>
        <li>Casos legales: modo llamada y panorama</li>
        <li>Etapa: Contacto</li>
        <li>Etapa: Visita</li>
        <li>Opinión de valor y documentos</li>
        <li>Etapa: Acuerdo de Representación</li>
        <li>Manejo de objeciones comunes</li>
        <li>Qué NO prometer y errores comunes</li>
      </ol>
    </div>
  </div>
  <div class="cover-foot">
    <strong>Home del Valle</strong>
    <span>Pocos inmuebles. Más control. Mejores resultados.</span>
  </div>
</div>

{{-- ═══════════ PRINCIPIOS GENERALES ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Antes de cualquier otra cosa</div>
    <h2 class="section-h2">Principios generales</h2>
    <div class="accent-bar"></div>
    <p>Tu meta en cada caso es una sola: <strong>llegar al Acuerdo de Representación firmado</strong>, lo más rápido y con la mejor experiencia posible para el propietario.</p>
    <ul class="steps">
      <li><span class="step-n">1</span><strong>La velocidad de respuesta es tu ventaja #1.</strong> Un propietario que recibe una llamada en los primeros 30-60 minutos percibe profesionalismo automáticamente. Uno que espera un día ya empezó a llamar a otras inmobiliarias.</li>
      <li><span class="step-n">2</span><strong>Nunca llegues a una llamada o visita sin prepararte.</strong> El sistema te da los datos (precio de referencia de la zona, historial del cliente) — úsalos antes de marcar.</li>
      <li><span class="step-n">3</span><strong>Nunca termines una interacción sin dejar la siguiente acción agendada.</strong> Un lead sin próximo paso definido es un lead que se enfría.</li>
      <li><span class="step-n">4</span><strong>Cada etapa que avanzas en el kanban debe reflejar la realidad</strong>, no lo que esperas que pase. Si no ha pasado, no lo muevas.</li>
    </ul>
    <div class="mkt-box">
      <h4>La Cabina de Etapa</h4>
      <p>Cuando entras a la ficha de una captación no vas a encontrar solo una lista de checkboxes sueltos — cada etapa tiene su propia cabina con los botones de acción directa (llamar, WhatsApp, agendar), el objetivo de esa etapa, y lo que ya lograste a un lado de lo que sigue. Resuelve todo desde ahí.</p>
    </div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ LEAD ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Etapa 1 de 6</div>
    <h2 class="section-h2">Lead</h2>
    <div class="accent-bar"></div>
    <p><strong>Qué hacer:</strong> entra a <code>/admin/captaciones/pipeline</code>. Los leads nuevos están en la columna LEAD. Antes de marcar, revisa la tarjeta: tiene la dirección, tipo de inmueble y (si ya está disponible) una referencia de precio de la zona.</p>
    <h3 class="sub">Acción</h3>
    <p>Botón "Llamar" en la tarjeta. Objetivo de la llamada: confirmar interés real, entender la urgencia del propietario (¿por qué vende/renta?, ¿tiene prisa?), y agendar la visita.</p>
    <div class="insight-box"><p><strong>Tiempo objetivo:</strong> contactar en menos de 1 hora desde que el lead entra.</p></div>
    <h3 class="sub">Al terminar la llamada</h3>
    <p>Botón "Crear captación" — esto abre el wizard de 3 pasos (Cliente → Inmueble → Intención). Complétalo ahí mismo, con el cliente todavía en la línea si es posible — los datos son más precisos. <strong>La dirección exacta del inmueble se necesita desde este primer momento</strong>: es la que se usa para generar la portada de la Presentación.</p>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ LA PRIMERA LLAMADA (2026-12-21, Ayuda: primera-llamada) ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">La misma estructura para todo el equipo</div>
    <h2 class="section-h2">La primera llamada</h2>
    <div class="accent-bar"></div>
    <p><strong>Antes de marcar (5 min):</strong> lee en la ficha el <strong>Camino de este lead</strong> y <strong>Su situación</strong>, lo que pidió y lo que ya vio; ten un dato de su inmueble (SEDUVI, precio por m² de su zona). Caso legal: abre el <strong>Modo llamada</strong>. Si van dos o más, decidan quién conduce y quién anota.</p>
    <ul class="steps">
      <li><span class="step-n">1</span><strong>Saludo y por qué llamas.</strong> «Buenas tardes, Juan. Te saluda Alejandro, de Home del Valle. Te llamo por el análisis de tu predio. ¿Tienes unos 20 minutos?» Si no puede, agenda la hora.</li>
      <li><span class="step-n">2</span><strong>Quiénes somos.</strong> «Somos una firma boutique en Benito Juárez: pocos inmuebles, atención completa. Nos especializamos en predios para constructoras y acompañamos la venta, la renta y lo legal.» Presenta a cada quien: «Me acompaña Ana Laura Monsivais, de legal y fiscal». La llamada no tiene costo.</li>
      <li><span class="step-n">3</span><strong>Acordar cómo va.</strong> «Me cuentas tu situación, te hago unas preguntas y al final te digo lo que vemos y el siguiente paso.»</li>
      <li><span class="step-n">4</span><strong>Escuchar y preguntar (10 a 15 min).</strong> «¿Qué te gustaría lograr con el inmueble?» Luego, una a la vez: dirección exacta o cuenta catastral, quiénes deciden (escritura, dueños, herederos), para cuándo, por qué ahora, qué ha intentado, dónde vive. Anota en la ficha mientras habla.</li>
      <li><span class="step-n">5</span><strong>Lo que vemos.</strong> «Si entendí bien…», una idea útil con un dato real (SEDUVI, cómo compran las constructoras, su camino legal) y el camino en pasos cortos.</li>
      <li><span class="step-n">6</span><strong>Cierre:</strong> algo que le mandas <strong>hoy</strong> (panorama de su caso, resumen de su predio u opinión de valor preliminar) y un siguiente paso <strong>con fecha</strong> (visita de diagnóstico, segunda llamada, papeles).</li>
    </ul>
    <p><strong>Al colgar:</strong> marca «Contestó» con un resumen, completa el inmueble, agenda el siguiente paso y manda lo prometido el mismo día.</p>
    <table class="cmp-table">
      <tr><th style="color:#94a3b8;background:#f8fafc;">Lead</th><th>Objetivo de la llamada</th><th>Le mandas al cerrar</th></tr>
      <tr><td><strong>Casa o predio</strong></td><td>Visita de diagnóstico de 30 min</td><td>Resumen de su predio o panorama de valor</td></tr>
      <tr><td><strong>Departamento</strong></td><td>Datos para la opinión de valor</td><td>Opinión de valor preliminar</td></tr>
      <tr><td><strong>Herencia o juicio</strong></td><td>Entender el caso con Ana Laura</td><td>Panorama de su caso</td></tr>
      <tr><td><strong>Comprador o inquilino</strong></td><td>Presupuesto, zona, crédito, cuándo</td><td>Opciones que le cuadran y una visita</td></tr>
    </table>
    <div class="warn-box">
      <p><strong>No decimos:</strong> precios sin opinión de valor, «avalúo», honorarios legales (se cotizan por caso), promesas de tiempo ni nada de otras inmobiliarias. La comisión de venta es del 5 %, solo al cierre. De tú por default; de usted si la persona lo prefiere.</p>
    </div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ SEGUIMIENTO DE LEADS (2026-12-21, docs/funcionalidades/secuencias-predio.md) ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Entre el Lead y el Contacto</div>
    <h2 class="section-h2">Seguimiento de leads: primer contacto y secuencias</h2>
    <div class="accent-bar"></div>
    <p><strong>Lo que le prometimos:</strong> el correo le dice que lo llamamos en <strong>menos de 24 horas hábiles</strong>, por llamada, videollamada o en persona, como prefiera. Cúmplelo siempre.</p>
    <ul class="steps">
      <li><span class="step-n">1</span><strong>Primer mensaje en menos de 2 horas hábiles: que vea que ya trabajamos en su caso.</strong> «Estoy revisando el análisis de tu predio… me gustaría complementar algunos aspectos del terreno para prepararte una opinión de valor más precisa», y una pregunta fácil («Catastro registra 351 m² de 1972: ¿la casa sigue así?»). Sin pedirle una llamada: buscamos su confianza.</li>
      <li><span class="step-n">2</span><strong>La llamada, videollamada o cita se ofrecen, no se imponen.</strong> Van en los toques siguientes o cuando responde. Puede vivir en otro estado. El botón verde ya trae cada toque como un avance del análisis: un dato de su predio, su resumen o su panorama de valor. Nunca pesos.</li>
      <li><span class="step-n">3</span><strong>Registra cada intento</strong> («Llamé, no contestó», «Le escribí»). Así el sistema programa el siguiente toque y te lo muestra en «Seguimiento hoy».</li>
    </ul>
    <div class="insight-box"><p><strong>Avisos al celular:</strong> a las 2 horas hábiles sin primer contacto, y a las 24 («le prometimos menos de 24 h»). La ficha muestra «N h hábiles esperando». Horario hábil: lunes a viernes de 9 a 19 y sábado de 9 a 14.</p></div>
    <h3 class="sub">Secuencias de «Analiza tu predio» y «Vende a desarrolladora» (según lo que dijo)</h3>
    <table class="cmp-table">
      <tr><th style="color:#94a3b8;background:#f8fafc;">Dijo</th><th style="color:#94a3b8;background:#f8fafc;">Toques (días)</th><th>Al terminar sin respuesta</th></tr>
      <tr><td><strong>Vende en los próximos 6 meses</strong></td><td>0 · 1 · 3 · 7 · 14</td><td>Nutrición y recordatorio a 2 meses</td></tr>
      <tr><td><strong>Más adelante</strong> (6 a 12 meses)</td><td>0 · 4 · 10 · 21</td><td>Nutrición y recordatorio a 3 meses</td></tr>
      <tr><td><strong>Solo quiere saber</strong></td><td>0 · 7 · 21</td><td>Nutrición y recordatorio a 6 meses</td></tr>
      <tr><td><strong>Curiosidad o asesor</strong></td><td>0 · 7</td><td>Cerrar (al asesor, ofrecerle colaborar)</td></tr>
    </table>
    <p style="margin-top:10px;">Material de cada toque: un dato de <strong>su</strong> predio («tu terreno de 668 m² permite hasta 7 departamentos»), su resumen en línea, cómo compran las constructoras (contado o permuta) y su panorama de valor. El último toque es un cierre amable.</p>
    <div class="warn-box">
      <p><strong>Manda lo que pidió.</strong> Si usó «Analiza tu predio» y es heredero, se le atiende por su predio. La sucesión solo si él la menciona o cuando ya hablen de vender (para saber quiénes firman); ahí entra Ana Laura.</p>
      <p><strong>Si su predio no salió en SEDUVI</strong>, te llega una tarea para hoy: pídele la boleta del predial y consulta con la cuenta catastral.</p>
    </div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ CASOS LEGALES (2026-12-21, docs/funcionalidades/panorama-legal.md) ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Herencias, regularización y juicios</div>
    <h2 class="section-h2">Casos legales: modo llamada y «Panorama de tu caso»</h2>
    <div class="accent-bar"></div>
    <p>Las llamadas de orientación legal casi siempre son de <strong>Alejandro y Ana Laura con el cliente</strong>. En la ficha del lead está <strong>Modo llamada · Panorama de su caso</strong>. Ábranlo los dos, cada quien en su computadora, y llénenlo mientras hablan.</p>
    <ul class="steps">
      <li><span class="step-n">1</span><strong>Tipo de caso:</strong> sucesión sin testamento, con testamento, doble sucesión, regularizar la escritura o juicio en curso (desalojo o despojo). En herencias se elige solo.</li>
      <li><span class="step-n">2</span><strong>El inmueble, siempre:</strong> de preferencia la dirección exacta (calle, número, colonia y alcaldía). Fuera de Benito Juárez, la <strong>cuenta catastral</strong> de la boleta del predial. Con <strong>Consultar SEDUVI</strong> se obtiene el uso de suelo, el terreno y lo construible.</li>
      <li><span class="step-n">3</span><strong>Las preguntas del caso:</strong> familia y papeles, o la etapa del juicio y su próxima fecha. Si faltan 15 días o menos, se marca en rojo.</li>
      <li><span class="step-n">4</span><strong>Notas de cada quien</strong> (internas) y <strong>«Nuestra lectura de tu caso»</strong>, que escribe Ana Laura y sale en el PDF.</li>
      <li><span class="step-n">5</span><strong>Al cerrar la llamada:</strong> «hoy te mando el panorama de tu caso». Revisa con «Ver PDF» y envíalo por WhatsApp o correo. Si lo abre, queda en su historial.</li>
    </ul>
    <div class="mkt-box">
      <h4>Juntos en la misma ficha</h4>
      <p>Lo que marca uno le aparece al otro en unos segundos, sin borrar lo que estás escribiendo. Arriba se ve quién más está en la ficha y qué cambió.</p>
    </div>
    <div class="warn-box">
      <p><strong>Cotización abierta:</strong> el PDF nunca trae cifras de dinero. Lo que le cotizamos se anota solo en el recuadro interno de cotización, para medir cuánto cobrar por tipo de caso.</p>
      <p><strong>Textos legales validados:</strong> los pasos de cada tipo de caso los valida Ana Laura una vez. Mientras tanto, el PDF sale como BORRADOR y no se puede enviar.</p>
    </div>
    <div class="insight-box"><p><strong>Si tú abres sus ligas para revisarlas,</strong> no cuenta como que el cliente las abrió.</p></div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ CONTACTO ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Etapa 2 de 6</div>
    <h2 class="section-h2">Contacto</h2>
    <div class="accent-bar"></div>
    <p><strong>Qué hacer:</strong> envía la Presentación de Home del Valle (botón "Presentación" en la tarjeta, o desde la ficha de la captación) por WhatsApp o email — el sistema genera un link que puedes rastrear.</p>
    <h3 class="sub">Acción</h3>
    <p>Agenda la visita ahí mismo, mientras tienes el interés fresco. No dejes "te aviso" sin fecha concreta.</p>
    <div class="mkt-box">
      <h4>🔑 Portal del Cliente — se activa aquí</h4>
      <p>Junto con la Presentación, invita al propietario a su Portal del Cliente — no esperes al Acuerdo de Representación firmado. Ver que ya existe un espacio propio con su proceso reduce su duda más común ("¿esto va en serio?") antes de que lleguemos a la visita — es la ventana de mayor ansiedad de todo el proceso.</p>
    </div>
    <div class="warn-box"><p><strong>Qué NO hacer:</strong> no mandes la presentación sin haber hablado primero por teléfono — pierde el toque personal y baja la tasa de respuesta.</p></div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ VISITA ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Etapa 3 de 6 · La más importante de todo el proceso</div>
    <h2 class="section-h2">Visita</h2>
    <div class="accent-bar"></div>
    <p>Esta es la etapa que decide si firma el Acuerdo de Representación o no. Prepárate en serio.</p>
    <h3 class="sub">Antes de ir</h3>
    <ul class="blist">
      <li>Revisa el precio de referencia de la colonia en el Observatorio (<code>/precios</code>).</li>
      <li>Revisa el historial de interacciones del cliente (llamadas, notas previas).</li>
      <li>Confirma la cita el día anterior.</li>
      <li>Lleva el checklist de documentos impreso — deja algo tangible en la mesa, y evita el "se me olvidó qué pedían" de la próxima llamada.</li>
    </ul>
    <h3 class="sub">Qué llevar</h3>
    <p>Laptop o tablet con acceso al CRM, cámara para fotos preliminares, tu criterio para dar una primera impresión de precio.</p>
    <h3 class="sub">Durante la visita</h3>
    <ul class="steps">
      <li><span class="step-n">1</span>Recorre el inmueble y documenta su estado (fotos preliminares, notas).</li>
      <li><span class="step-n">2</span><strong>Da una Opinión de Valor en el momento</strong>, usando Valor Rápido o Valuación Constructor desde tu dispositivo — no te vayas prometiendo "te aviso en unos días".</li>
      <li><span class="step-n">3</span>Presenta la <strong>Propuesta de Servicios</strong> ahí mismo: explica el plan de comercialización, apóyate en comparables reales de la zona.</li>
      <li><span class="step-n">4</span><strong>Si el propietario está listo, ofrece firmar el Acuerdo de Representación en el momento.</strong> No hay mejor momento que cuando el interés está al máximo.</li>
    </ul>
    <div class="warn-box"><p><strong>Qué NO hacer:</strong> no salgas de la visita sin haber intentado cerrar o, como mínimo, sin una fecha concreta de decisión.</p></div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ REVISIÓN DE DOCUMENTOS / AVALÚO ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Etapa 4 de 6</div>
    <h2 class="section-h2">Opinión de valor y documentos</h2>
    <div class="accent-bar"></div>
    <p><strong>Qué hacer:</strong> el sistema organiza el expediente del propietario en 4 grupos — pídelos a su ritmo, no todos de golpe. No dejes que esto frene la negociación: puede correr en paralelo mientras cierras el precio con el propietario.</p>
    <ul class="blist">
      <li><strong>Personales</strong> — identificación oficial, CURP, comprobante de domicilio (no mayor a 3 meses), constancia de situación fiscal, y estado de cuenta o carátula bancaria con CLABE.</li>
      <li><strong>Según estado civil</strong> — el sistema pide el documento correcto automáticamente: Acta de Matrimonio (casado/unión libre), Acta de Divorcio + Convenio (divorciado), Testamento o Declaratoria de Herederos si heredó el inmueble.</li>
      <li><strong>Del inmueble</strong> — escritura, cancelación de hipoteca si aplica, carta finiquito si aplica, predial y agua (boleta + pago), no adeudo de mantenimiento, reglamento de condominio. El propietario puede subir todo desde su Portal.</li>
      <li><strong>Notariales</strong> — libertad de gravámenes, no adeudo de contribuciones, avalúo notarial/fiscal, cálculo de impuestos. Estos <strong>no se le piden al propietario</strong> — los tramita la notaría, tú solo das seguimiento.</li>
    </ul>
    <div class="insight-box"><p>Vincula la Opinión de valor a la captación desde la ficha en cuanto la tengas: no espera a los documentos.</p></div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ ACUERDO DE REPRESENTACIÓN ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Etapa 5 de 6</div>
    <h2 class="section-h2">Acuerdo de Representación</h2>
    <div class="accent-bar"></div>
    <p><strong>Qué hacer:</strong> una vez acordado el precio, genera el Acuerdo de Representación desde el botón correspondiente en la ficha de la captación. Envíalo al propietario y da seguimiento activo hasta la firma — no lo dejes "esperando a que firme solo".</p>
    <div class="mkt-box">
      <h4>Al entregar el Acuerdo</h4>
      <p>Explica con claridad qué va a pasar después (fecha estimada de fotos, de publicación, primer reporte) — esto reduce la duda más común: "¿y si firmo y no hacen nada?"</p>
    </div>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ OBJECIONES ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Referencia rápida</div>
    <h2 class="section-h2">Manejo de objeciones comunes</h2>
    <div class="accent-bar"></div>
    <table class="cmp-table">
      <thead><tr><th>Objeción del propietario</th><th>Cómo responder</th></tr></thead>
      <tbody>
        <tr><td>"Su precio me parece bajo"</td><td>Muestra los comparables reales del Observatorio de Precios de su colonia — datos, no opinión.</td></tr>
        <tr><td>"Quiero pensarlo"</td><td>Pregunta qué le genera duda específicamente y resuélvelo ahí (precio, plazo, confianza). No presiones, pero tampoco te vayas sin agendar cuándo te va a dar respuesta.</td></tr>
        <tr><td>"Otra inmobiliaria me ofrece un precio más alto"</td><td>Explica que un precio inflado sin respaldo de mercado solo alarga el tiempo en venta — un inmueble sobrevaluado se queda sin visitas. Usa datos, no discurso genérico.</td></tr>
        <tr><td>"No quiero exclusividad, prefiero varias inmobiliarias"</td><td>Explica el modelo boutique: pocas propiedades = más atención, mejor comercialización, sin competir contigo mismo bajando precio. No es que "no pueda" trabajar con otros — es que representarlo de verdad requiere que trabajemos juntos, no en competencia con otras 5 inmobiliarias bajando el precio entre ellas.</td></tr>
      </tbody>
    </table>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

{{-- ═══════════ QUÉ NO PROMETER + ERRORES ═══════════ --}}
<div class="page">
  <div class="page-header-inner">
    @if(!empty($brandLogoSrcLight))<img src="{{ $brandLogoSrcLight }}" alt="Home del Valle">
    @elseif(!empty($brandLogoSrc))<img src="{{ $brandLogoSrc }}" alt="Home del Valle">
    @else<span class="phi-text">Home del Valle</span>@endif
    <span class="phi-tag">Manual del Broker · Uso Interno</span>
  </div>
  <div class="page-body"><div class="inner">
    <div class="section-tag">Cierre</div>
    <h2 class="section-h2">Qué NO prometer</h2>
    <div class="accent-bar"></div>
    <ul class="blist">
      <li>No prometas un plazo específico de venta o renta — da rangos basados en datos del Observatorio, nunca una fecha fija.</li>
      <li>No prometas un precio final antes de tener la Opinión de Valor completa.</li>
      <li>No prometas resultados de marketing específicos (número de interesados, ofertas) — promete el proceso y el reporte periódico, no el resultado.</li>
    </ul>

    <h3 class="sub" style="margin-top:22px;">Errores comunes a evitar</h3>
    <ol class="err-list">
      <li>Mandar la Presentación sin haber llamado antes.</li>
      <li>Dejar pasar más de un día sin dar seguimiento a un lead.</li>
      <li>Ir a la visita sin revisar el precio de referencia de la zona.</li>
      <li>Dar la Opinión de Valor "después" en vez de en el momento de la visita.</li>
      <li>Salir de la visita sin intentar cerrar o sin fecha concreta de decisión.</li>
      <li>Mover una tarjeta de etapa en el kanban antes de que la acción real haya sucedido.</li>
      <li>Prometer plazos o resultados que no dependen de ti.</li>
      <li>Pedirle al propietario documentación notarial (libertad de gravámenes, no adeudo de contribuciones, avalúo fiscal) — eso lo tramita la notaría, no él.</li>
    </ol>
  </div></div>
  <div class="page-foot"><strong>Home del Valle</strong><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Manual del Broker</span></div>
</div>

</body>
</html>
