@extends('pdf.guias.layout')
@section('titulo', 'Herencia con testamento')
@section('h1')
Herencia con testamento:<br>cómo poner el inmueble a tu nombre
@endsection
@section('subtitulo', 'Dónde encontrar el testamento, ante quién se tramita, los pasos y los papeles.')
@section('contenido')
    <h2><span class="n">1</span>Primero: el testamento</h2>
    <p style="margin:0 0 4px;">Si no tienes el documento a la mano, no te preocupes: el notario consulta los registros oficiales de testamentos para saber si existe y cuál es el último que firmó la persona. Si hay más de uno, vale el más reciente.</p>

    <h2><span class="n">2</span>¿Ante notario o en juicio?</h2>
    <div class="dos">
        <div class="tarjeta azul"><b class="t">Ante notario · lo más común</b>
            Si los herederos son mayores de edad y no hay desacuerdo sobre el testamento. Es el camino más rápido.</div>
        <div class="tarjeta"><b class="t">En juicio</b>
            Si hay menores de edad, alguien no está de acuerdo con el testamento o hay dudas sobre su validez.</div>
    </div>

    <h2><span class="n">3</span>Los pasos ante notario</h2>
    <ol>
        <li><b>Inicio del trámite:</b> los herederos aceptan la herencia y el albacea (la persona que nombra el testamento para llevarlo) acepta el cargo.</li>
        <li><b>Avisos en el periódico:</b> se publican dos, con unos días de separación; tu notario te indicará las fechas.</li>
        <li><b>Inventario y avalúo</b> de los bienes que deja la persona.</li>
        <li><b>Partición y adjudicación:</b> se firma la escritura que pone el inmueble a nombre de quien le corresponde según el testamento.</li>
        <li><b>Inscripción en el Registro Público.</b> Desde ahí el inmueble ya es tuyo para conservarlo, rentarlo o venderlo.</li>
    </ol>

    <h2><span class="n">4</span>Papeles que vas a necesitar</h2>
    <div class="dos">
        <ul class="check" style="flex:1;">
            <li>Acta de defunción</li>
            <li>Testamento (o los datos para localizarlo)</li>
            <li>Actas de nacimiento y, si aplica, de matrimonio</li>
            <li>INE, CURP y RFC de cada heredero</li>
        </ul>
        <ul class="check" style="flex:1;">
            <li>Escritura del inmueble</li>
            <li>Boletas de predial y agua al corriente</li>
            <li>Constancia de no adeudo de mantenimiento, si es condominio</li>
            <li>Lo que tu notario pida según tu caso</li>
        </ul>
    </div>

    <h2><span class="n">5</span>Conviene saber</h2>
    <div class="dos">
        <div class="tarjeta"><b class="t">Impuestos y derechos</b>
            Los calcula tu notario al final, según el valor del inmueble y tu caso. Pregúntale desde la primera cita para que no haya sorpresas.</div>
        <div class="tarjeta"><b class="t">Jornada Notarial</b>
            La Ciudad de México tiene un programa con descuentos en impuestos y honorarios notariales. Pregunta en tu notaría si aplica a tu caso.</div>
    </div>
    <div class="tarjeta azul" style="margin-top:9px;"><b class="t">¿Piensan vender el inmueble?</b>
        Mientras avanza la adjudicación, podemos preparar la venta: revisar papeles y hacer la <b>opinión de valor</b> del inmueble para que decidan con números, sin perder meses.</div>
@endsection
