@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{-- 📞 «Panorama de tu caso» (PanoramaLegal, 2026-12-21, docs/funcionalidades/panorama-legal.md). De tú, firma Ana Laura
     Monsivais. NUNCA cifras de dinero (cotización abierta por caso). Lo legal son textos fijos validados por tipo de caso. --}}
@php $tel = $siteSetting?->whatsapp_number ?: $siteSetting?->contact_phone; @endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Panorama de tu caso · Home del Valle</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)@font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); }@endif
@page { size: 215.9mm 279.4mm; margin: 14mm 0 16mm; }
@page :first { margin-top: 0; }
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1e293b; font-size: 10.5px; line-height: 1.5; }
.franja { background: var(--hdv-navy); color: #fff; padding: 22px 52px 18px; }
.franja h1 { font-size: 25px; margin: 4px 0 3px; line-height: 1.12; }
.franja .k { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; opacity: .6; }
.cuerpo { padding: 6px 52px 0; }
h2 { font-size: 13.5px; color: var(--hdv-navy); margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #e2e8f0; }
.bloque { break-inside: avoid; }
.chips { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 7px; }
.chips div { border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px 9px; font-size: 9.5px; color: #64748b; }
.chips b { display: block; font-size: 11px; color: var(--hdv-navy); }
.dos { display: flex; gap: 12px; }
.tarjeta { flex: 1; border: 1px solid #e2e8f0; border-radius: 10px; padding: 9px 12px; }
.tarjeta.si { background: #eff6ff; border: 2px solid var(--hdv-accent); }
.tarjeta b.t { display: block; font-size: 12px; color: var(--hdv-navy); margin-bottom: 3px; }
.tag { display: inline-block; font-size: 8.5px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--hdv-accent); margin-bottom: 3px; }
.paso { display: flex; gap: 10px; margin-bottom: 7px; break-inside: avoid; }
.paso .n { flex: 0 0 22px; height: 22px; border-radius: 50%; background: var(--hdv-navy); color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 10.5px; }
.paso b { color: var(--hdv-navy); }
.check { columns: 2; column-gap: 18px; padding: 0; margin: 4px 0; }
.check li { list-style: none; margin-bottom: 4px; break-inside: avoid; }
.check li:before { content: "☐  "; color: var(--hdv-accent); font-weight: 700; }
.check li.ya:before { content: "✓  "; color: #15803d; }
.nota { font-size: 9px; color: #64748b; }
.aviso { background: #f8fafc; border-left: 3px solid var(--hdv-accent); padding: 7px 11px; margin-top: 8px; }
.firma { margin-top: 18px; display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; break-inside: avoid; }
.firma .linea { border-top: 1px solid #94a3b8; padding-top: 4px; min-width: 220px; }
.borrador { position: fixed; top: 40%; left: 0; right: 0; text-align: center; font-size: 70px; font-weight: 800; color: rgba(220, 38, 38, .12); transform: rotate(-24deg); z-index: 10; }
</style></head><body>
@if($v['borrador'])<div class="borrador">BORRADOR</div>@endif
<div class="franja">
    @if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" style="height:26px;">@else<div style="font-weight:700;letter-spacing:1px;">HOME DEL VALLE</div>@endif
    <div class="k" style="margin-top:12px;">{{ $v['tipoTexto'] }}{{ $v['donde'] ? ' · ' . $v['donde'] : '' }}</div>
    <h1>Panorama de tu caso</h1>
    <div style="font-size:11.5px;opacity:.8;">{{ $v['nombre'] ? 'Preparado para ' . $v['nombre'] . ' · ' : '' }}{{ ! empty($v['folio']) ? 'Folio ' . $v['folio'] . ' · ' : '' }}{{ now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div>
</div>
<div class="cuerpo">
    <div class="bloque">
        <h2>Lo que nos contaste</h2>
        <div>{{ $v['resumen'] }}</div>
        <div class="chips">
            <div>Caso<b>{{ $v['tipoTexto'] }}</b></div>
            @if(! empty($v['d']['herederos']))<div>Herederos<b>{{ $v['d']['herederos'] === '6' ? '6 o más' : $v['d']['herederos'] }}</b></div>@endif
            @if(! empty($v['d']['testamento']) && $v['tipo'] !== 'regularizacion')<div>¿Testamento?<b>{{ ['si' => 'Sí', 'no' => 'No', 'no_se' => 'Por confirmar'][$v['d']['testamento']] ?? '—' }}</b></div>@endif
            @if($v['donde'])<div>Inmueble en<b>{{ $v['donde'] }}</b></div>@endif
        </div>
        <div class="nota" style="margin-top:5px;">Si algo no es así, avísanos: con un dato distinto el camino puede cambiar.</div>
    </div>

    @if($v['analisis'])
    <div class="bloque">
        <h2>Nuestra lectura de tu caso</h2>
        <div style="white-space:pre-line;">{{ $v['analisis'] }}</div>
    </div>
    @endif

    @if($v['juicio'])
    <div class="bloque">
        <h2>En qué punto va</h2>
        <div class="chips" style="margin-top:0;">
            @foreach(['Qué es' => $v['juicio']['materia'], 'Su posición' => $v['juicio']['rol'], 'Etapa' => $v['juicio']['etapa'], 'Abogado' => $v['juicio']['abogado']] as $et => $val)
                @if($val)<div>{{ $et }}<b>{{ $val }}</b></div>@endif
            @endforeach
        </div>
        @if($v['juicio']['plazo'])
            <div class="aviso" style="{{ $v['juicio']['dias'] !== null && $v['juicio']['dias'] <= 15 ? 'border-left-color:#dc2626;background:#fef2f2;' : '' }}">
                <b>Tu próxima fecha: {{ $v['juicio']['plazo'] }}{{ $v['juicio']['dias'] !== null && $v['juicio']['dias'] >= 0 ? ' (en ' . $v['juicio']['dias'] . ' ' . ($v['juicio']['dias'] === 1 ? 'día' : 'días') . ')' : '' }}.</b>
                En un juicio los plazos no se recuperan: lo primero es revisar tu expediente antes de esa fecha.
            </div>
        @endif
    </div>
    @endif

    @if(! in_array($v['tipo'], ['regularizacion', 'juicio'], true))
    <div class="bloque">
        <h2>El camino que les toca</h2>
        <div class="dos">
            <div class="tarjeta {{ $v['camino']['clave'] === 'notario' ? 'si' : '' }}">
                @if($v['camino']['clave'] === 'notario')<span class="tag">Su caso</span>@endif
                <b class="t">Ante notario · lo más rápido</b>
                Cuando todos los herederos son mayores de edad y están de acuerdo en quiénes heredan y en quién llevará el trámite.
            </div>
            <div class="tarjeta {{ $v['camino']['clave'] === 'juicio' ? 'si' : '' }}">
                @if($v['camino']['clave'] === 'juicio')<span class="tag">Su caso</span>@endif
                <b class="t">En juicio</b>
                Cuando hay menores de edad, desacuerdo entre los herederos o dudas sobre quién hereda.
            </div>
        </div>
        <div class="aviso">
            @if($v['camino']['clave'] === 'por_confirmar')
                <b>Lo que define su camino:</b> {{ $v['camino']['porque'] }}. Ponerse de acuerdo desde el principio es lo que más tiempo y dinero ahorra.
            @else
                <b>¿Por qué?</b> Porque {{ $v['camino']['porque'] }}. {{ $v['tiempo'] }}
            @endif
        </div>
        @if($v['tipo'] === 'doble')
            <div class="aviso" style="margin-top:6px;"><b>Dos sucesiones.</b> Como fallecieron dos personas, se resuelve primero la sucesión de quien falleció primero y después la de quien falleció después. Si esa segunda persona heredó parte del inmueble en la primera, su parte pasa a sus herederos en la segunda. Por eso importan el orden y las fechas de fallecimiento, y a nombre de quién está la escritura. En muchos casos las dos se llevan en la misma notaría.</div>
        @endif
    </div>
    @endif

    @if($v['tipo'] !== 'juicio')
    <div class="bloque">
        <h2>Paso a paso{{ $v['tipo'] === 'doble' ? ' (en cada sucesión)' : '' }}</h2>
        @foreach($v['pasos'] as $i => $p)
            <div class="paso"><div class="n">{{ $i + 1 }}</div><div><b>{{ $p['titulo'] }}.</b> {{ $p['texto'] }}</div></div>
        @endforeach
        @if($v['camino']['clave'] === 'por_confirmar' || $v['tipo'] === 'regularizacion')<div class="nota">{{ $v['tiempo'] }}</div>@endif
    </div>
    @endif

    <div class="bloque">
        <h2>{{ $v['juicio'] ? 'Lo que necesitamos revisar' : 'Papeles para tu caso' }}</h2>
        <ul class="check">
            @foreach($v['documentos'] as [$doc, $ya])<li class="{{ $ya ? 'ya' : '' }}">{{ $doc }}{{ $ya ? ' (ya la tienen)' : '' }}</li>@endforeach
        </ul>
        <div class="nota">{{ $v['juicio'] ? 'Con lo que tengas empezamos: si te falta algo, te decimos cómo conseguirlo.' : 'El notario puede pedir algo más según el caso. No hace falta juntarlo todo para empezar: lo vamos completando juntos.' }}</div>
    </div>

    <div class="bloque">
        <h2>Qué se paga {{ $v['juicio'] ? 'en un caso así' : 'en un trámite así' }}</h2>
        @if($v['juicio'])
            <div class="dos">
                <div class="tarjeta"><b class="t">Revisión de tu expediente</b>Leemos la demanda o la denuncia y lo que tengas del inmueble para decirte, con claridad, qué opciones hay.</div>
                <div class="tarjeta"><b class="t">Nuestro acompañamiento</b>@if($v['honorarios'])<span style="font-size:15px;font-weight:800;color:var(--hdv-navy);">{{ $v['honorarios'] }}</span><br>Lo que acordamos por la asesoría y por acompañarte {{ $v['juicio'] ? 'en tu caso' : 'en el trámite y en la notaría hasta que concluya' }}. @else Te lo cotizamos según tu caso, ya con todo lo que nos contaste.@endif</div>
            </div>
        @else
        <div class="dos">
            <div class="tarjeta"><b class="t">Notaría</b>Honorarios del notario y derechos del Registro Público.</div>
            <div class="tarjeta"><b class="t">Impuestos</b>Los calcula el notario según el valor del inmueble y su caso. Conviene preguntarlo desde la primera cita.</div>
            <div class="tarjeta"><b class="t">Nuestro acompañamiento</b>@if($v['honorarios'])<span style="font-size:15px;font-weight:800;color:var(--hdv-navy);">{{ $v['honorarios'] }}</span><br>Lo que acordamos por la asesoría y por acompañarte {{ $v['juicio'] ? 'en tu caso' : 'en el trámite y en la notaría hasta que concluya' }}. @else Te lo cotizamos según tu caso, ya con todo lo que nos contaste.@endif</div>
        </div>
        <div class="nota" style="margin-top:5px;">La Ciudad de México tiene la Jornada Notarial, con descuentos en impuestos y honorarios notariales: lo revisamos para tu caso.</div>
        @endif
    </div>

    @if(! $v['juicio'])
    <div class="bloque">
        <h2>Y después, el inmueble</h2>
        <div>{{ $v['despues'] }}</div>
    </div>
    @endif

    <div class="bloque">
        <h2>Cómo te acompañamos</h2>
        <div>{{ $v['juicio'] ? 'Revisamos tu expediente contigo, te explicamos en palabras claras qué está pasando y qué opciones tienes, y te acompañamos en cada fecha importante. Si el inmueble queda libre para venderse o rentarse, también te ayudamos con eso.' : 'Coordinamos el trámite contigo y con la notaría: revisamos los papeles, te decimos qué falta, te acompañamos a las citas y te avisamos de cada avance, hasta que el inmueble quede a nombre de quien corresponde.' }}</div>
        <div class="firma">
            <div class="linea"><b style="color:var(--hdv-navy);font-size:12px;">{{ $v['firma']['nombre'] }}</b><br>{{ $v['firma']['puesto'] }}@if($v['firma']['tel'] ?: $tel)<br>WhatsApp {{ $v['firma']['tel'] ?: $tel }}@endif</div>
            <div class="nota" style="max-width:300px;text-align:right;">Orientación general con base en lo que nos contaste. {{ $v['juicio'] ? 'La estrategia de tu caso depende de lo que diga tu expediente.' : 'Cada sucesión tiene particularidades: el notario o el juez confirma el camino y los requisitos.' }}</div>
        </div>
    </div>
</div>
</body></html>
