@extends('layouts.public')

{{-- Metodología pública del Observatorio (2026-12-02, docs/funcionalidades/observatorio-y-valuacion.md).
     Las cifras salen de App\Support\ObservatorioResumen: lo mismo que se publica en /precios. --}}
@section('meta')
@php
    $seoTitle = 'Metodología del Observatorio de Precios · Benito Juárez | Home del Valle';
    $seoDesc  = 'Cómo calculamos el precio por m² en Benito Juárez: anuncios reales comprobados, sin repetidos ni remates, mediana por zona, tipo y antigüedad, y revisión humana antes de publicar.';
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ route('precios.metodologia') }}">
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ route('precios.metodologia') }}">
<meta property="og:locale" content="es_MX">
<meta property="og:site_name" content="Home del Valle">
@endsection

@section('content')
@php
    $corte = $cifras['corte'] ? ucfirst($cifras['corte']->translatedFormat('j \d\e F Y')) : null;
    $h2 = 'font-size:1.2rem;font-weight:700;color:#111827;margin:2.25rem 0 .6rem;';
    $p = 'font-size:.95rem;color:#374151;line-height:1.7;margin:0 0 .8rem;';
    $li = 'font-size:.95rem;color:#374151;line-height:1.7;margin-bottom:.35rem;';
@endphp

<section style="background:linear-gradient(135deg,#0f172a,#1e3a5f);color:#fff;padding:3.5rem 1.5rem 2.75rem;">
    <div style="max-width:820px;margin:0 auto;">
        <div style="font-size:.75rem;text-transform:uppercase;letter-spacing:2px;color:rgba(255,255,255,.5);margin-bottom:.6rem;">
            <a href="{{ route('precios.index') }}" style="color:inherit;text-decoration:none;">Observatorio de Precios</a> · Metodología
        </div>
        <h1 style="font-size:clamp(1.6rem,4vw,2.4rem);font-weight:700;line-height:1.2;margin:0 0 .8rem;">Cómo calculamos el precio por m² en Benito Juárez</h1>
        <p style="font-size:1rem;color:rgba(255,255,255,.75);line-height:1.6;margin:0;max-width:640px;">
            Publicamos solo lo que podemos respaldar: anuncios reales comprobados, sin repetidos, con su antigüedad, y revisados por una persona antes de salir.
        </p>
    </div>
</section>

<section style="max-width:820px;margin:0 auto;padding:2rem 1.5rem 3rem;">

    {{-- Cifras en vivo --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;margin-bottom:1rem;">
        @foreach([
            [number_format($cifras['anuncios']), 'anuncios vigentes analizados'],
            [$cifras['colonias'], 'colonias con anuncios'],
            [$cifras['casillas_publicadas'], 'precios publicados con anuncios reales'],
            [$corte ?? '—', 'fecha de corte de los datos'],
        ] as [$num, $txt])
        <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:.9rem 1rem;">
            <div style="font-size:1.35rem;font-weight:700;color:#1e3a5f;">{{ $num }}</div>
            <div style="font-size:.78rem;color:#6b7280;margin-top:.15rem;">{{ $txt }}</div>
        </div>
        @endforeach
    </div>

    <h2 style="{{ $h2 }}">1. De dónde salen los datos</h2>
    <p style="{{ $p }}">Monitoreamos de forma continua {{ $cifras['fuente'] }}, colonia por colonia, en las {{ $cifras['zonas'] }} zonas de la alcaldía Benito Juárez. De cada inmueble revisamos su ficha completa: precio, superficie, recámaras, baños, estacionamientos y antigüedad.</p>
    <p style="{{ $p }}">Cada anuncio se registra de forma individual y solo cuenta si sus datos se pudieron verificar tal cual se publicaron: <strong>ningún precio lo calcula, completa ni inventa una inteligencia artificial</strong>. Con el tiempo damos seguimiento a cada inmueble (bajadas de precio, tiempo en el mercado), lo que nos permite acercarnos al precio real de cierre.</p>

    <h2 style="{{ $h2 }}">2. Qué limpiamos antes de calcular</h2>
    <ul style="padding-left:1.2rem;margin:0 0 .8rem;">
        <li style="{{ $li }}"><strong>Repetidos:</strong> la misma propiedad publicada en varios sitios o por varios asesores cuenta una sola vez.</li>
        <li style="{{ $li }}"><strong>Anuncios mal ubicados</strong>: cada inmueble debe demostrar su colonia; los de otras zonas se descartan.</li>
        <li style="{{ $li }}"><strong>Precios que no son de mercado:</strong> remates bancarios, adjudicadas y cesiones de derechos.</li>
        <li style="{{ $li }}"><strong>Precios en dólares</strong> y anuncios sin m² o con un precio por m² imposible.</li>
        <li style="{{ $li }}"><strong>Valores atípicos</strong> dentro de cada grupo (método del rango intercuartílico).</li>
    </ul>

    <h2 style="{{ $h2 }}">3. Cómo calculamos</h2>
    <p style="{{ $p }}">Agrupamos por zona, operación (venta o renta), tipo de inmueble y antigüedad, con los anuncios vigentes de los últimos {{ \App\Services\Market\ObservatorioV3::VENTANA_DIAS }} días. Publicamos la <strong>mediana</strong> del precio por m² de construcción (en terrenos, por m² de terreno) y la <strong>mitad central del mercado</strong>: del 25% al 75% de los anuncios.</p>
    <p style="{{ $p }}">Usamos la mediana y no el promedio porque un solo anuncio muy caro o muy barato no la mueve.</p>
    <p style="{{ $p }}"><strong>Antigüedad:</strong> nuevo (0–5 años), seminuevo (6–20 años) y antiguo (más de 20 años), según la ficha del anuncio; si el anuncio dice preventa o "a estrenar", cuenta como nuevo.</p>

    <h2 style="{{ $h2 }}">4. Reglas para publicar</h2>
    <ul style="padding-left:1.2rem;margin:0 0 .8rem;">
        <li style="{{ $li }}">Mínimo <strong>{{ \App\Models\MarketZoneSnapshot::MIN_PUBLICAR }} anuncios</strong> por precio publicado.</li>
        <li style="{{ $li }}">Un rango demasiado disperso no se publica.</li>
        <li style="{{ $li }}"><strong>Revisión humana:</strong> el primer dato de cada casilla y cualquier cambio de más de 8% contra el mes anterior los revisa un asesor de Home del Valle antes de publicarse. Mientras tanto se muestra el dato anterior.</li>
        <li style="{{ $li }}">Cada precio indica cuántos anuncios lo respaldan y de qué mes es. Lo marcado como <em>estimado</em> es una estimación anterior, sin conteo de anuncios, que se reemplaza en cuanto hay datos suficientes.</li>
    </ul>

    <h2 style="{{ $h2 }}">5. Qué significan (y qué no) estos precios</h2>
    <ul style="padding-left:1.2rem;margin:0 0 .8rem;">
        <li style="{{ $li }}">Son <strong>precios de oferta</strong> (lo que piden los anuncios). El precio final de una compraventa suele ser menor por la negociación.</li>
        <li style="{{ $li }}">Son referencias por zona, no un avalúo. El valor de un inmueble concreto depende de su ubicación exacta, estado, piso, estacionamientos y amenidades.</li>
        <li style="{{ $li }}">Una colonia dentro de la zona puede estar por arriba o por abajo de la referencia de su zona.</li>
    </ul>

    <h2 style="{{ $h2 }}">6. Cómo citarnos</h2>
    <p style="{{ $p }}">Puedes usar estos datos citando la fuente: <strong>«Fuente: Observatorio de Precios de Home del Valle, {{ $corte ?? now()->translatedFormat('F Y') }}»</strong>, con liga a {{ route('precios.index') }}. Para prensa o datos a mayor detalle, escríbenos.</p>

    <h2 style="{{ $h2 }}">7. Cambios en la metodología</h2>
    <ul style="padding-left:1.2rem;margin:0 0 .8rem;">
        <li style="{{ $li }}"><strong>Diciembre 2026:</strong> sumamos la tendencia oficial del valor en Benito Juárez con el Índice SHF de Precios de la Vivienda (Sociedad Hipotecaria Federal), que se calcula con avalúos. No cambia los precios por m², que siguen saliendo de anuncios.</li>
        <li style="{{ $li }}"><strong>Diciembre 2026:</strong> anuncios reales de varios portales con su ficha, sin repetidos entre portales, mediana por antigüedad y revisión humana antes de publicar. Antes, buena parte de los precios eran estimaciones; las que siguen así están marcadas como <em>estimado</em>.</li>
    </ul>

    <div style="margin-top:2.5rem;padding:1.25rem 1.4rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;">
        <div style="font-weight:700;color:#1e3a5f;margin-bottom:.35rem;">¿Quieres saber cuánto vale tu inmueble?</div>
        <p style="{{ $p }}margin-bottom:.8rem;">La referencia de zona es el punto de partida. Para tu inmueble preparamos una opinión de valor con sus características.</p>
        <a href="{{ route('precios.opinion') }}" style="display:inline-block;background:#2563eb;color:#fff;padding:.6rem 1.3rem;border-radius:8px;font-weight:600;font-size:.88rem;text-decoration:none;">Solicitar opinión de valor →</a>
        <a href="{{ route('precios.index') }}" style="display:inline-block;margin-left:.75rem;font-size:.88rem;color:#1d4ed8;font-weight:600;text-decoration:none;">Ver precios por zona</a>
    </div>
</section>
@endsection
