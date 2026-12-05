@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{-- "Desglose de tu sucesión" (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md). Cifras = SuccessionCalculatorConfig
     (validadas por Alejandro con notario). ISR: NUNCA una cifra — decisión de Alejandro: lo cotiza el notario por caso. --}}
@php
    $tel = $siteSetting?->whatsapp_number ?: $siteSetting?->contact_phone;
    $r = $d['r']; $din = $d['dinero'];
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Desglose de tu sucesión · Home del Valle</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)@font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); }@endif
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1e293b; font-size: 10px; line-height: 1.45; }
.pagina { width: 816px; height: 1056px; overflow: hidden; padding: 0 0 34px; position: relative; }
.franja { background: var(--hdv-navy); color: #fff; padding: 20px 52px 16px; }
.franja h1 { font-size: 24px; margin: 4px 0 3px; line-height: 1.12; }
.franja .k { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; opacity: .6; }
.cuerpo { padding: 10px 52px 0; }
h2 { font-size: 13px; color: var(--hdv-navy); margin: 12px 0 5px; }
.caso { display: flex; gap: 8px; flex-wrap: wrap; }
.caso div { border: 1px solid #e2e8f0; border-radius: 8px; padding: 5px 10px; }
.caso b { display: block; font-size: 11.5px; color: var(--hdv-navy); }
table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
td { padding: 5px 6px; border-bottom: 1px solid #eef2f7; }
td.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
tr.total td { font-weight: 700; color: var(--hdv-navy); font-size: 12px; border-top: 2px solid var(--hdv-navy); border-bottom: 0; }
.dos { display: flex; gap: 12px; }
.tarjeta { flex: 1; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 11px; }
.tarjeta.azul { background: #eff6ff; border-color: #bfdbfe; }
.tarjeta.ambar { background: #fffbeb; border-color: #fde68a; }
.tarjeta b.t { display: block; font-size: 11.5px; color: var(--hdv-navy); margin-bottom: 3px; }
ul { margin: 4px 0; padding-left: 16px; } li { margin-bottom: 2px; }
.check li { list-style: none; margin-left: -16px; } .check li:before { content: "☐  "; color: var(--hdv-accent); font-weight: 700; }
.nota { font-size: 9px; color: #64748b; }
.cta { background: var(--hdv-navy); color: #fff; border-radius: 12px; padding: 11px 15px; margin-top: 10px; }
.pie { position: absolute; bottom: 16px; left: 52px; right: 52px; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; display: flex; justify-content: space-between; }
</style></head><body>
<div class="pagina">
    <div class="franja">
        @if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" style="height:26px;">@else<div style="font-weight:700;letter-spacing:1px;">HOME DEL VALLE</div>@endif
        <div class="k" style="margin-top:10px;">Estimado para tu caso · Ciudad de México</div>
        <h1>Desglose de tu sucesión</h1>
        <div style="font-size:11.5px;opacity:.8;">{{ $d['nombre'] ? 'Preparado para ' . $d['nombre'] . ' · ' : '' }}{{ now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div>
    </div>
    <div class="cuerpo">
        <h2>Los datos de tu caso</h2>
        <div class="caso">
            <div>Valor aproximado del inmueble<b>{{ $din($d['valor']) }}</b></div>
            <div>¿Hay testamento?<b>{{ $d['con_testamento'] ? 'Sí' : 'No' }}</b></div>
            <div>Herederos<b>{{ $d['herederos'] }}</b></div>
            <div>¿Escrituras a nombre de la persona que falleció?<b>{{ $d['escrituras'] ? 'Sí' : 'No / no sé' }}</b></div>
            @if($d['colonia'])<div>Colonia<b>{{ $d['colonia'] }}</b></div>@endif
        </div>

        <h2>Cuánto costaría el trámite (rango estimado)</h2>
        <table>
            @foreach($r['items'] as $it)
                <tr><td>{{ $it['label'] }}</td><td class="n">{{ $it['min'] == $it['max'] ? $din($it['min']) : $din($it['min']) . ' – ' . $din($it['max']) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total estimado</td><td class="n">{{ $din($r['total_min']) }} – {{ $din($r['total_max']) }}</td></tr>
        </table>
        <div class="nota" style="margin-top:4px;">Tiempo estimado: <b>{{ $r['tiempo_min'] }} a {{ $r['tiempo_max'] }} meses</b>{{ $d['con_testamento'] ? ' (con testamento, ante notario).' : ' (sin testamento: ante notario si todos los herederos son mayores de edad y están de acuerdo; si no, en juicio, que suele tardar más).' }}
            Cifras de referencia {{ $r['validated'] ? 'revisadas con notario' : 'aproximadas' }}. No es una cotización: el costo final lo confirma la notaría con tus documentos.</div>

        <div class="dos" style="margin-top:12px;">
            <div class="tarjeta azul"><b class="t">Papeles que conviene ir reuniendo</b>
                <ul class="check">
                    <li>Acta de defunción</li>
                    <li>{{ $d['con_testamento'] ? 'Testamento (o los datos de la notaría donde se firmó)' : 'Actas de nacimiento o matrimonio que demuestren el parentesco' }}</li>
                    <li>Identificación oficial de cada heredero</li>
                    <li>Escritura del inmueble{{ $d['escrituras'] ? '' : ' (si no está a nombre de la persona que falleció, hay que regularizarla)' }}</li>
                    <li>Boleta predial y de agua al corriente</li>
                </ul>
                <div class="nota">Lista general: la notaría te confirma lo que pide para tu caso.</div>
            </div>
            <div class="tarjeta ambar"><b class="t">Si después vendes: el ISR</b>
                El ISR por vender un inmueble heredado <b>cambia mucho de un caso a otro</b>: depende del valor con que lo adquirió la persona que falleció, del precio de venta, de si es tu casa habitación (puede haber exención con requisitos), de las mejoras y de cómo se escriture.
                <div style="margin-top:5px;"><b>El monto exacto solo lo calcula el notario</b>, con los documentos de tu caso, al momento de la venta. No hay forma confiable de calcularlo antes.</div>
                <div style="margin-top:5px;">Con gusto te ayudamos a cotizarlo con nuestro notario.</div>
            </div>
        </div>

        <h2>Cómo ahorrar tiempo y dinero</h2>
        <ul>
            <li>Si todos los herederos son mayores de edad y <b>se ponen de acuerdo</b>, la vía ante notario es la más rápida y suele salir más económica que un juicio.</li>
            <li>Reunir los papeles <b>antes</b> de ir a la notaría evita vueltas y cobros extra.</li>
            <li>Si piensan vender, conviene planearlo <b>desde la sucesión</b>: el orden de los trámites influye en los tiempos y en los impuestos.</li>
        </ul>

        <div class="cta"><b style="font-size:13px;">¿Lo revisamos juntos?</b><br>
            Te explicamos tu caso sin costo y, si lo necesitas, te acompañamos con la notaría.@if($tel) WhatsApp: <b>{{ $tel }}</b>@endif</div>
    </div>
    <div class="pie"><span>Home del Valle Bienes Raíces · Benito Juárez, CDMX</span><span>Orientación general; no sustituye la asesoría de un notario.</span></div>
</div>
</body></html>
