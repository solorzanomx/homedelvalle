@extends('pdf.guias.layout')
@section('titulo', 'Documentos de la sucesión')
@section('h1')
Documentos de la sucesión<br>según tu caso
@endsection
@section('subtitulo', 'Qué reunir antes de la primera cita con el notario, y qué hacer si no encuentras la escritura.')
@section('contenido')
    <h2><span class="n">1</span>Siempre</h2>
    <div class="dos">
        <ul class="check" style="flex:1;">
            <li>Acta de defunción</li>
            <li>Actas de nacimiento de los herederos</li>
            <li>INE, CURP y RFC de cada heredero</li>
        </ul>
        <ul class="check" style="flex:1;">
            <li>Comprobante del último domicilio de la persona fallecida</li>
            <li>Boletas de predial y agua (al corriente)</li>
            <li>Escritura del inmueble (ver punto 4 si no la tienes)</li>
        </ul>
    </div>

    <h2><span class="n">2</span>Según cómo dejó las cosas</h2>
    <div class="dos">
        <div class="tarjeta"><b class="t">Si hay testamento</b>
            <ul class="check"><li>El testamento o sus datos (el notario lo localiza en los registros oficiales)</li></ul></div>
        <div class="tarjeta"><b class="t">Si no hay testamento</b>
            <ul class="check"><li>Actas que prueben el parentesco de cada heredero</li><li>Testigos, si tu notario los pide</li></ul></div>
    </div>

    <h2><span class="n">3</span>Según la familia</h2>
    <div class="dos">
        <div class="tarjeta"><b class="t">Si había esposa o esposo</b>
            <ul class="check"><li>Acta de matrimonio</li></ul>
            <span class="nota">El régimen del matrimonio (bienes mancomunados o separados) cambia qué parte se hereda.</span></div>
        <div class="tarjeta"><b class="t">Si vivía en concubinato</b>
            <ul class="check"><li>Prueba de la vida en pareja o de los hijos en común</li></ul>
            <span class="nota">Tu notario te dirá qué documentos sirven en tu caso.</span></div>
    </div>

    <h2><span class="n">4</span>Si no encuentras la escritura</h2>
    <ol>
        <li><b>Pide una copia</b> en la notaría que la firmó (aparece en boletas o papeles viejos) o búscala en el Registro Público de la Propiedad con la dirección o el folio real.</li>
        <li><b>Junta lo que exista:</b> boleta de predial con la cuenta catastral, contratos de compraventa, recibos, cualquier papel a nombre de la persona.</li>
        <li><b>Si nunca se escrituró,</b> hay que regularizar la propiedad antes o durante la sucesión. El camino depende de cada caso: un notario o un abogado te dirá cuál es el tuyo.</li>
    </ol>

    <div class="dos" style="margin-top:9px;">
        <div class="tarjeta azul"><b class="t">Si después piensan vender</b>
            También se necesitarán predial y agua al corriente, constancia de no adeudo de mantenimiento (si es condominio) y la escritura de adjudicación inscrita.</div>
        <div class="tarjeta"><b class="t">Tip</b>
            Escanea todo y guárdalo en una carpeta compartida con los demás herederos: ahorra citas y vueltas.</div>
    </div>
@endsection
