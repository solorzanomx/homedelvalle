{{-- Presentación Inicial (VENTA) — 3 páginas que contestan lo que un dueño pregunta antes de firmar (2026-12-17,
     docs/funcionalidades/presentacion-datos-reales.md). Caso real: un propietario que evaluaba cambiarse de inmobiliaria pidió
     por escrito equipo, plan del primer mes, seguimiento con ejemplo de reporte, metas y revisión, precio, condiciones y
     acompañamiento hasta la escritura. Reglas de Alejandro: metas REALISTAS (nunca prometer la venta: se promete el trabajo
     bien hecho), vigencia 90 días, home staging incluido, sin fotos del equipo. Ana Laura = legal y fiscal; Alejandro = venta,
     publicidad y sistema. Sin cifras inventadas: el reporte es un EJEMPLO marcado como tal. --}}
@php
    $cab = function () use ($brandLogoSrcLight, $brandLogoSrc) {
        $logo = ! empty($brandLogoSrcLight) ? '<img src="' . e($brandLogoSrcLight) . '" alt="Home del Valle">'
            : (! empty($brandLogoSrc) ? '<img src="' . e($brandLogoSrc) . '" alt="Home del Valle">' : '<span class="phi-text">Home del Valle</span>');

        return '<div class="page-header-inner">' . $logo . '<span class="phi-tag">Presentación · Uso Confidencial</span></div>';
    };
    $pie = '<div class="page-foot"><strong>Home del Valle</strong><span>' . e($sloganHDV) . '</span><span>' . e($fechaPresentacion) . '</span></div>';
    $card = 'border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;background:#fff;';
    $lbl = 'font-size:8.5px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#2563eb;margin-bottom:4px;';
@endphp

{{-- ══ A · TU EQUIPO Y CÓMO VENDEMOS ══ --}}
<div class="page">
  {!! $cab() !!}
  <div class="page-body">
    <div class="inner">
      <div class="section-tag">Quién lleva tu venta</div>
      <h2 class="section-h2">Tu equipo y<br>cómo vendemos</h2>
      <div class="accent-bar"></div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Legal y fiscal</div>
          <div style="font-size:14px;font-weight:700;color:var(--hdv-navy);">Ana Laura Monsivais Flores</div>
          <div style="font-size:10.5px;color:#475569;margin-bottom:6px;">Directora</div>
          <p style="font-size:10.5px;margin:0;">Revisa tu expediente antes de salir al mercado, lleva los contratos y la relación con la notaría, y te orienta para pagar solo los impuestos que te corresponden.</p>
        </div>
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Venta y publicidad</div>
          <div style="font-size:14px;font-weight:700;color:var(--hdv-navy);">Alejandro Solórzano</div>
          <div style="font-size:10.5px;color:#475569;margin-bottom:6px;">Socio · Estrategia comercial</div>
          <p style="font-size:10.5px;margin:0;">Define contigo el precio, la estrategia para el comprador correcto, la publicidad, las visitas y los reportes.</p>
        </div>
      </div>
      {{-- El contacto es el asesor asignado al cliente (el mismo de la tarjeta final), no siempre Alejandro --}}
      <p style="font-size:11px;margin:-4px 0 14px;"><strong style="color:var(--hdv-navy);">Tu contacto directo de principio a fin:</strong> {{ $nombreAgente }}{{ $telefonoAgente ? ' · ' . $telefonoAgente : '' }}</p>

      <div class="section-tag" style="margin-top:2px;">Nuestro método, en este orden</div>
      <div style="display:flex;flex-direction:column;gap:8px;">
        <div style="{{ $card }}display:flex;gap:10px;">
          <div class="tl-circle active" style="flex-shrink:0;">1</div>
          <div><strong style="color:var(--hdv-navy);">Expediente en orden.</strong>
            <span style="font-size:10.5px;">Antes de publicar revisamos escritura, predial, agua, mantenimiento, identificaciones y, si la hay, la hipoteca. Un comprador serio —y sobre todo su banco— se detiene si algo no cuadra; tenerlo listo evita que una oferta se caiga a media negociación.</span></div>
        </div>
        <div style="{{ $card }}display:flex;gap:10px;">
          <div class="tl-circle active" style="flex-shrink:0;">2</div>
          <div><strong style="color:var(--hdv-navy);">El precio correcto.</strong>
            <span style="font-size:10.5px;">Partimos de tu opinión de valor y de cómo buscan los compradores: en los portales filtran por rango («hasta $X»). Si el precio, más lo que el comprador paga de escrituración, se sale de su búsqueda, el inmueble ni siquiera le aparece. Un precio bien puesto te pone frente a más compradores reales desde el primer día.</span></div>
        </div>
        <div style="{{ $card }}display:flex;gap:10px;">
          <div class="tl-circle active" style="flex-shrink:0;">3</div>
          <div><strong style="color:var(--hdv-navy);">Todo enfocado en el comprador correcto.</strong>
            <span style="font-size:10.5px;">Definimos quién es el comprador ideal de tu inmueble y todo va hacia él: <strong>home staging</strong> (acomodamos y decoramos para transmitir la forma de vivir que busca), fotos y video pensados para él, y anuncios dirigidos a ese perfil en portales, redes y nuestra cartera de compradores activos.</span></div>
        </div>
      </div>

      <div class="insight-box" style="margin-top:12px;">
        <p><strong>Lo que sí prometemos:</strong> hacer bien cada paso de este método. Vender depende del mercado y del precio; con el precio correcto, <strong>nuestra meta es tener una oferta aceptada en 45 días</strong>.</p>
      </div>
    </div>
  </div>
  {!! $pie !!}
</div>

{{-- ══ B · SEGUIMIENTO, REPORTES Y REVISIÓN ══ --}}
<div class="page">
  {!! $cab() !!}
  <div class="page-body">
    <div class="inner">
      <div class="section-tag">Siempre sabrás cómo va</div>
      <h2 class="section-h2">Seguimiento, reportes<br>y revisión</h2>
      <div class="accent-bar"></div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Antes de cada visita</div>
          <p style="font-size:10.5px;margin:0;">Confirmamos cómo va a pagar el interesado (contado, crédito bancario, Infonavit o Fovissste) y, si es con crédito, si ya tiene preaprobación. Para presentar una oferta pide identificación y comprobante de fondos o carta del banco. Así no pierdes tiempo con quien no puede comprar.</p>
        </div>
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Después de cada visita</div>
          <p style="font-size:10.5px;margin:0;">Le pedimos al visitante su opinión: qué le gustó, qué lo frena y qué le parece el precio. Tú la recibes sin sus datos personales. Esas opiniones son la mejor señal de qué ajustar.</p>
        </div>
      </div>

      <div style="{{ $card }}margin-bottom:12px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;">
          <div style="{{ $lbl }}">Tu reporte de cada semana · por correo y en tu Portal</div>
          <div style="font-size:8.5px;color:#b45309;font-weight:700;">EJEMPLO ILUSTRATIVO — no es un cliente real</div>
        </div>
        <table style="width:100%;font-size:10.5px;border-collapse:collapse;margin-top:4px;">
          <tr><td style="padding:3px 0;color:#475569;">Consultas de la semana</td><td style="text-align:right;font-weight:700;">7 <span style="font-weight:400;color:#64748b;">(portales 4 · cartera 2 · sitio 1)</span></td></tr>
          <tr><td style="padding:3px 0;color:#475569;">Visitas</td><td style="text-align:right;font-weight:700;">3 <span style="font-weight:400;color:#64748b;">(2 con crédito preaprobado)</span></td></tr>
          <tr><td style="padding:3px 0;color:#475569;">Lo que dijeron</td><td style="text-align:right;">«Muy buena luz» · «Se escucha la avenida» · «Precio en línea»</td></tr>
          <tr><td style="padding:3px 0;color:#475569;">Vistas del anuncio</td><td style="text-align:right;font-weight:700;">1,240</td></tr>
        </table>
        <p style="font-size:10px;margin:6px 0 0;color:#1e3a5f;"><strong>Nuestra lectura:</strong> el precio está generando visitas; la objeción es el ruido. Esta semana agendamos las visitas por la tarde y reforzamos las fotos del interior.</p>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Nuestro compromiso de trabajo</div>
          <ul style="font-size:10.2px;margin:0;padding-left:14px;line-height:1.55;">
            <li><strong>Semana 1:</strong> expediente revisado y precio definido contigo.</li>
            <li><strong>Semanas 1–2:</strong> home staging, fotos y video.</li>
            <li><strong>Semana 2:</strong> lanzamiento en portales, sitio, redes y envío a nuestra cartera.</li>
            <li><strong>Siempre:</strong> respuesta a consultas el mismo día hábil, visitas acompañadas y reporte cada semana.</li>
            <li><strong>Días 15 y 30:</strong> revisión contigo, con datos.</li>
          </ul>
        </div>
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Lo que esperamos ver si el precio es correcto</div>
          <ul style="font-size:10.2px;margin:0;padding-left:14px;line-height:1.55;">
            <li>Consultas desde la primera semana de publicación.</li>
            <li>Visitas en las primeras dos semanas.</li>
            <li>Ofertas dentro de las primeras 4 a 6 semanas.</li>
          </ul>
          <p style="font-size:10px;margin:6px 0 0;color:#475569;">Si no lo vemos, en la revisión ajustamos con datos lo que depende de nosotros —enfoque, canales, presentación— y, solo si las opiniones de los visitantes lo señalan, platicamos el precio.</p>
        </div>
      </div>

      {{-- Línea de tiempo de la venta (antes en la página «Nuestro proceso», que ahora es solo de renta) --}}
      <div class="tl" style="margin-top:14px;">
        @foreach([['Expediente<br>y precio', 'Semana 1'], ['Home staging,<br>fotos y video', 'Semanas 1–2'], ['Publicación<br>y difusión', 'Semana 2'], ['Visitas<br>y ofertas', 'Semanas 2–6'], ['Escritura<br>y entrega', '3–6 semanas<br>tras la oferta']] as $i => [$nom, $cuando])
        <div class="tl-step">
          <div class="tl-circle {{ $i === 0 ? 'active' : '' }}">{{ $i + 1 }}</div>
          <div class="tl-name">{!! $nom !!}</div>
          <div class="tl-days">{!! $cuando !!}</div>
        </div>
        @endforeach
      </div>
    </div>
  </div>
  {!! $pie !!}
</div>

{{-- ══ C · ESTRATEGIA LEGAL Y FISCAL ══ --}}
<div class="page">
  {!! $cab() !!}
  <div class="page-body">
    <div class="inner">
      <div class="section-tag">A cargo de Ana Laura Monsivais, directora</div>
      <h2 class="section-h2">Estrategia legal<br>y fiscal</h2>
      <div class="accent-bar"></div>

      <p>Vender bien no es solo conseguir buen precio: es llegar a la firma sin sorpresas y quedarte con lo que te corresponde.</p>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Legal</div>
          <ul style="font-size:10.3px;margin:0;padding-left:14px;line-height:1.55;">
            <li>Revisamos tu expediente antes de publicar: escritura, predial, agua, mantenimiento e identificaciones.</li>
            <li>Si tu inmueble tiene <strong>hipoteca</strong>, tramitamos con tu banco la carta de saldo: el crédito se liquida el día de la firma con el dinero de la venta y la notaría cancela el gravamen.</li>
            <li>Si tu comprador usa crédito, nos coordinamos con su banco y su avalúo.</li>
            <li>Contrato de compraventa revisado y coordinación con la notaría hasta la escritura.</li>
          </ul>
        </div>
        <div style="{{ $card }}">
          <div style="{{ $lbl }}">Fiscal</div>
          <ul style="font-size:10.3px;margin:0;padding-left:14px;line-height:1.55;">
            <li><strong>Exención por casa habitación:</strong> si es tu casa y lo puedes comprobar, la venta puede quedar exenta de ISR hasta el límite de ley.</li>
            <li>Para calcular la ganancia cuenta lo que pagaste, <strong>actualizado por inflación</strong>, más las mejoras con factura.</li>
            <li>Gastos notariales y nuestra comisión también se descuentan de la ganancia.</li>
            <li>Si heredaste el inmueble, cuenta la fecha y el costo de quien te lo heredó.</li>
          </ul>
        </div>
      </div>

      <div class="insight-box">
        <p><strong>Lo planeamos antes de vender</strong>, porque después ya no se puede: quién vende, cómo se comprueba la casa habitación y qué papeles juntar. El cálculo definitivo del ISR lo hace el notario; nosotros te ayudamos a llegar con todo listo para pagar solo lo que te corresponde.</p>
      </div>

      <div style="{{ $card }}margin-top:10px;">
        <div style="{{ $lbl }}">Hasta la entrega de llaves</div>
        <p style="font-size:10.5px;margin:0;">Coordinamos todo el proceso: oferta, contrato, expediente, notaría, banco, firma de la escritura y entrega del inmueble con su acta. No tienes que andar de un lado a otro.</p>
      </div>
    </div>
  </div>
  {!! $pie !!}
</div>
