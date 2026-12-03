@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{-- Guía "Herencia sin testamento" (2026-12-02, docs/funcionalidades/nutricion-leads.md). Contenido general de
     derecho sucesorio mexicano (Código Civil, art. 1602 y 1635; vía notarial si todos son mayores y están de acuerdo).
     Los puntos que cambian por caso o por estado se presentan como "tu notario te indicará": orientación, no asesoría. --}}
@php
    $tel = $siteSetting?->whatsapp_number ?: $siteSetting?->contact_phone;
    $mail = $siteSetting?->contact_email;
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Herencia sin testamento · Guía paso a paso · Home del Valle</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)@font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); }@endif
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1e293b; font-size: 10px; line-height: 1.45; }
.pagina { width: 816px; height: 1056px; overflow: hidden; padding: 0 0 34px; position: relative; page-break-after: always; }
.pagina:last-child { page-break-after: auto; }
.franja { background: var(--hdv-navy); color: #fff; padding: 20px 52px 16px; }
.franja h1 { font-size: 24px; margin: 4px 0 3px; line-height: 1.12; }
.franja .k { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; opacity: .6; }
.cuerpo { padding: 10px 52px 0; }
h2 { font-size: 13px; color: var(--hdv-navy); margin: 11px 0 5px; display: flex; align-items: center; gap: 8px; }
h2 .n { display: inline-flex; width: 22px; height: 22px; border-radius: 50%; background: var(--hdv-accent); color: #fff; font-size: 11px; align-items: center; justify-content: center; flex-shrink: 0; }
.dos { display: flex; gap: 12px; }
.tarjeta { flex: 1; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 11px; }
.tarjeta.azul { background: #eff6ff; border-color: #bfdbfe; }
.tarjeta b.t { display: block; font-size: 11.5px; color: var(--hdv-navy); margin-bottom: 3px; }
ol, ul { margin: 4px 0; padding-left: 18px; }
li { margin-bottom: 2px; }
.check li { list-style: none; margin-left: -18px; }
.check li:before { content: "☐  "; color: var(--hdv-accent); font-weight: 700; }
.nota { font-size: 9.5px; color: #475569; }
.pie { position: absolute; bottom: 16px; left: 52px; right: 52px; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; display: flex; justify-content: space-between; }
.cta { background: var(--hdv-navy); color: #fff; border-radius: 12px; padding: 11px 15px; margin-top: 10px; }
.cta b { font-size: 13px; }
</style></head><body>

<div class="pagina">
    <div class="franja">
        @if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" style="height:26px;">@else<div style="font-weight:700;letter-spacing:1px;">HOME DEL VALLE</div>@endif
        <div class="k" style="margin-top:10px;">Guía práctica · Ciudad de México</div>
        <h1>Herencia sin testamento:<br>qué hacer, paso a paso</h1>
        <div style="font-size:11.5px;opacity:.8;">Quién hereda, qué papeles necesitas, cuánto tarda y cómo ahorrar en el trámite.</div>
    </div>
    <div class="cuerpo">

        <h2><span class="n">1</span>¿Quién hereda si no hay testamento?</h2>
        <p style="margin:0 0 4px;">La ley establece un orden. Los más cercanos excluyen a los más lejanos y, en un mismo grado, se reparte en partes iguales:</p>
        <ol>
            <li><b>Hijos y cónyuge.</b> El cónyuge recibe una parte igual a la de un hijo.</li>
            <li><b>Si no hay hijos:</b> padres, junto con el cónyuge.</li>
            <li><b>Si no hay ninguno de los anteriores:</b> hermanos y demás parientes cercanos.</li>
            <li><b>Concubinato:</b> también hereda la pareja que vivió con la persona como si fueran esposos los últimos 5 años, o con quien tuvo hijos, si ninguno estaba casado con otra persona.</li>
        </ol>

        <h2><span class="n">2</span>¿Ante notario o en juicio?</h2>
        <div class="dos">
            <div class="tarjeta azul"><b class="t">Ante notario · lo más rápido</b>
                Si <b>todos los herederos son mayores de edad y están de acuerdo</b> en quiénes heredan y en quién llevará el trámite (albacea). Suele resolverse en <b>2 a 4 meses</b>.</div>
            <div class="tarjeta"><b class="t">En juicio</b>
                Si hay menores de edad, desacuerdo entre los herederos o dudas sobre quién hereda. Puede tardar <b>un año o más</b>.</div>
        </div>
        <p class="nota" style="margin:6px 0 0;">Ponerse de acuerdo desde el principio es lo que más tiempo y dinero ahorra.</p>

        <h2><span class="n">3</span>Papeles que vas a necesitar</h2>
        <div class="dos">
            <ul class="check" style="flex:1;">
                <li>Acta de defunción</li>
                <li>Actas de nacimiento de los herederos</li>
                <li>Acta de matrimonio (o prueba del concubinato)</li>
                <li>INE y CURP de cada heredero</li>
            </ul>
            <ul class="check" style="flex:1;">
                <li>Escritura del inmueble y de otros bienes</li>
                <li>Boletas de predial y agua</li>
                <li>Comprobante del último domicilio de la persona fallecida</li>
                <li>Testigos, si tu notario los pide: <span class="nota">dos personas que la conocieran y no sean familiares</span></li>
            </ul>
        </div>
        <p class="nota" style="margin:4px 0 0;">El notario se encarga de confirmar que no exista un testamento, consultando los registros oficiales.</p>

        <h2><span class="n">4</span>Los pasos ante notario</h2>
        <ol>
            <li><b>Primera cita:</b> llevas los papeles; el notario revisa tu caso y confirma que no hay testamento.</li>
            <li><b>Declaración de herederos y albacea:</b> todos firman de acuerdo quiénes heredan y quién llevará el trámite.</li>
            <li><b>Avisos en el periódico:</b> se publican dos, con unos días de separación; tu notario te indicará las fechas.</li>
            <li><b>Inventario y avalúo</b> de los bienes.</li>
            <li><b>Adjudicación:</b> el inmueble se escritura a nombre de los herederos. Desde ahí <b>ya se puede vender</b>.</li>
        </ol>

        <div class="dos" style="margin-top:9px;">
            <div class="tarjeta"><b class="t">Ahorra con la Jornada Notarial</b>
                La Ciudad de México tiene un programa con descuentos en impuestos y honorarios notariales; en sucesiones el descuento en honorarios puede ser importante, según el valor del inmueble. Pregunta en tu notaría si aplica.</div>
            <div class="tarjeta azul"><b class="t">¿Piensan vender el inmueble?</b>
                Conviene que una persona lleve el trámite y que todos firmen de acuerdo desde el inicio. Mientras avanza la sucesión, podemos preparar la <b>opinión de valor</b> del inmueble para que decidan con números.</div>
        </div>

        <div class="cta">
            <b>Cada sucesión tiene sus particularidades.</b>
            <div style="font-size:10.5px;opacity:.9;margin-top:3px;">Esta guía te da el panorama completo; en la primera cita, tu notario revisará tus documentos y te dirá exactamente qué sigue en tu caso. Si quieres, te recomendamos uno de confianza.</div>
            <div style="font-size:11px;margin-top:8px;">Home del Valle · Especialistas en Benito Juárez @if($tel) · WhatsApp {{ $tel }} @endif @if($mail) · {{ $mail }} @endif · homedelvalle.mx</div>
        </div>
    </div>
    <div class="pie"><span>Home del Valle · Herencia sin testamento · Guía práctica</span><span>Información general con fines de orientación; no sustituye la asesoría de un notario.</span></div>
</div>
</body></html>
