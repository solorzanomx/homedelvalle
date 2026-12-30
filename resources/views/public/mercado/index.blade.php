@extends('layouts.public')

@section('meta')
@php
    $seoTitle = 'Precio por m² en Benito Juárez ' . date('Y') . ' · Por colonia | Home del Valle';
    $seoDesc  = 'Consulta el precio por m² en Narvarte, Del Valle, Portales y más colonias de Benito Juárez. Referencias por zona, revisadas cada mes · Home del Valle.';
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ url('/precios') }}">

{{-- Open Graph --}}
@php $preciosOg = file_exists(storage_path('app/public/og/precios-og.jpg')) ? asset('storage/og/precios-og.jpg') : null; @endphp
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ url('/precios') }}">
@if($preciosOg)
<meta property="og:image" content="{{ $preciosOg }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@endif
<meta property="og:locale" content="es_MX">
<meta property="og:site_name" content="Home del Valle">
<meta name="twitter:card" content="{{ $preciosOg ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDesc }}">
@if($preciosOg)<meta name="twitter:image" content="{{ $preciosOg }}">@endif

{{-- Dataset Schema --}}
<x-public.json-ld type="Dataset" :data="[
    'name'        => 'Precios por m² en Benito Juárez, CDMX — ' . date('Y'),
    'description' => 'Precio por metro cuadrado (mediana y mitad central del mercado) de departamentos, casas, locales y terrenos por zona de la alcaldía Benito Juárez, Ciudad de México, con anuncios reales comprobados, sin repetidos ni remates, revisados cada mes. Metodología: ' . route('precios.metodologia'),
    'url'         => url('/precios'),
    'creditText'  => 'Observatorio de Precios de Home del Valle',
    'isAccessibleForFree' => true,
    'creator'     => ['@type'=>'Organization','name'=>'Home del Valle','url'=>url('/')],
    'temporalCoverage' => date('Y'),
    'spatialCoverage'  => ['@type'=>'Place','name'=>'Alcaldía Benito Juárez, Ciudad de México, México'],
    'license'          => url('/legal/terminos-y-condiciones'),
    'variableMeasured' => 'Precio por metro cuadrado (MXN)',
    'measurementTechnique' => 'Mediana de anuncios publicados en portales inmobiliarios, comprobados, sin repetidos ni atípicos, con revisión humana',
    'dateModified' => optional(\App\Support\ObservatorioResumen::cifras()['corte'])->toIso8601String() ?? now()->startOfMonth()->toIso8601String(),
]" />
@endsection

@section('content')

{{-- Hero --}}
<section style="background:linear-gradient(135deg,#0f172a,#1e3a5f);color:#fff;padding:4rem 1.5rem 3rem;">
    <div style="max-width:900px;margin:0 auto;text-align:center;">
        <div style="font-size:.75rem;text-transform:uppercase;letter-spacing:2px;color:rgba(255,255,255,.5);margin-bottom:.75rem;">
            Benito Juárez · Ciudad de México
        </div>
        <h1 style="font-size:clamp(1.75rem,4vw,2.75rem);font-weight:700;line-height:1.2;margin-bottom:1rem;">
            Precio por m² en Benito Juárez
        </h1>
        <p style="font-size:1rem;color:rgba(255,255,255,.7);max-width:560px;margin:0 auto 2rem;line-height:1.6;">
            Referencias de mercado por zona de la alcaldía Benito Juárez, CDMX, con anuncios reales comprobados.
        </p>
        <a href="{{ route('landing.calculadora-valor') }}" style="display:inline-block;background:#10b981;color:#fff;padding:.75rem 1.75rem;border-radius:8px;font-weight:600;font-size:.9rem;text-decoration:none;margin:0 .5rem .5rem 0;">Calcula cuánto vale tu inmueble →</a>
        <a href="{{ route('precios.opinion') }}"
           style="display:inline-block;background:#2563eb;color:#fff;padding:.75rem 1.75rem;border-radius:8px;font-weight:600;font-size:.9rem;text-decoration:none;">
            Solicitar opinión de valor personalizada →
        </a>
    </div>
</section>

{{-- Zonas --}}
<section style="max-width:960px;margin:0 auto;padding:3rem 1.5rem;">
    <h2 style="font-size:1.25rem;font-weight:700;margin-bottom:.4rem;">Zonas de Benito Juárez</h2>
    <p style="color:#6b7280;font-size:.9rem;margin-bottom:2rem;">
        Selecciona una zona para ver los precios por colonia, tipo de inmueble y antigüedad.
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:1.25rem;">
        @foreach($zones as $zone)
        <a href="{{ route('precios.zone', $zone->slug) }}"
           style="display:block;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:1.5rem;text-decoration:none;transition:box-shadow .15s,transform .15s;"
           onmouseover="this.style.boxShadow='0 8px 24px rgba(0,0,0,.08)';this.style.transform='translateY(-2px)'"
           onmouseout="this.style.boxShadow='';this.style.transform=''">

            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.75rem;">
                <h3 style="font-size:1rem;font-weight:700;color:#111827;">{{ $zone->name }}</h3>
                @if($zone->avg_price_m2)
                <span style="font-size:.75rem;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:20px;padding:.15rem .6rem;font-weight:600;white-space:nowrap;">
                    ${{ number_format($zone->avg_price_m2) }}/m²
                </span>
                @endif
            </div>

            @if($zone->avg_price_m2)
            <p style="font-size:.7rem;color:#9ca3af;margin:-.5rem 0 .6rem;">Depto seminuevo · venta · {{ $zone->snap_listings && $zone->snap_source === 'portales' ? $zone->snap_listings . ' anuncios' : 'estimado' }} · {{ ucfirst(\Carbon\Carbon::parse($zone->snap_period)->translatedFormat('M Y')) }}</p>
            @endif
            <p style="font-size:.83rem;color:#6b7280;margin-bottom:1rem;line-height:1.5;">
                {{ $zone->short_description }}
            </p>

            <div style="font-size:.78rem;color:#9ca3af;">
                {{ $zone->publishedColonias->count() }} colonias
                <span style="float:right;color:#2563eb;font-weight:500;">Ver precios →</span>
            </div>
        </a>
        @endforeach
    </div>
</section>

{{-- Tendencia oficial del valor: Índice SHF (avalúos). BJ a 5 años junto al último año; nunca el nacional (2026-12-30,
     docs/funcionalidades/indice-shf.md). Única fuente de precios que se nombra: es oficial y pública. --}}
@php $shf = \App\Support\IndiceShfDatos::paraClientes(); @endphp
@if($shf)
<section style="max-width:960px;margin:0 auto;padding:0 1.5rem 3rem;">
    <div style="border:1px solid #e5e7eb;border-radius:14px;padding:1.5rem;display:flex;gap:1.5rem;flex-wrap:wrap;align-items:center;">
        <div style="flex:1 1 280px;">
            <h2 style="font-size:1.15rem;font-weight:700;margin-bottom:.35rem;">¿Cuánto ha subido el valor en Benito Juárez?</h2>
            <p style="font-size:.9rem;color:#4b5563;line-height:1.6;margin:0;">Dato oficial de la Sociedad Hipotecaria Federal: se calcula con avalúos, o sea valor de cierre (no precio de anuncio).
                Al {{ $shf['periodo'] }}.</p>
        </div>
        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <div style="background:#eff6ff;border-radius:12px;padding:.9rem 1.2rem;min-width:150px;">
                <div style="font-size:1.6rem;font-weight:700;color:#1e3a5f;">{{ $shf['bj5'] >= 0 ? '+' : '' }}{{ number_format($shf['bj5'], 1) }}%</div>
                <div style="font-size:.8rem;color:#4b5563;">en cinco años</div>
            </div>
            <div style="background:#f8fafc;border-radius:12px;padding:.9rem 1.2rem;min-width:150px;">
                <div style="font-size:1.6rem;font-weight:700;color:#1e3a5f;">{{ $shf['bj1'] >= 0 ? '+' : '' }}{{ number_format($shf['bj1'], 1) }}%</div>
                <div style="font-size:.8rem;color:#4b5563;">en el último año</div>
            </div>
        </div>
        <div style="flex-basis:100%;font-size:.75rem;color:#9ca3af;">Fuente: <a href="https://www.gob.mx/shf/articulos/indice-de-precios-de-la-vivienda-shf" target="_blank" rel="noopener" style="color:#6b7280;">Índice SHF de Precios de la Vivienda</a>, Sociedad Hipotecaria Federal.@if($shf['cdmx5'] !== null) Ciudad de México: {{ $shf['cdmx5'] >= 0 ? '+' : '' }}{{ number_format($shf['cdmx5'], 1) }}% en cinco años.@endif</div>
    </div>
</section>
@endif

{{-- Disclaimer --}}
<section style="background:#f8fafc;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;padding:1.5rem;">
    <div style="max-width:800px;margin:0 auto;font-size:.8rem;color:#9ca3af;text-align:center;line-height:1.6;">
        <strong style="color:#6b7280;">Nota metodológica:</strong>
        Los precios son la mediana de anuncios publicados en portales (precios de oferta; el de cierre suele ser menor), revisados cada mes. <a href="{{ route('precios.metodologia') }}" style="color:#2563eb;font-weight:600;">Ver metodología completa →</a>
        No constituyen un avalúo formal. Para una opinión de valor precisa sobre tu inmueble,
        <a href="{{ route('precios.opinion') }}" style="color:#2563eb;">contáctanos</a>.
    </div>
</section>

{{-- CTA final --}}
<section style="padding:3.5rem 1.5rem;text-align:center;">
    <div style="max-width:600px;margin:0 auto;">
        <h2 style="font-size:1.4rem;font-weight:700;margin-bottom:.75rem;">
            ¿Cuánto vale tu inmueble en Benito Juárez?
        </h2>
        <p style="color:#6b7280;margin-bottom:1.5rem;line-height:1.6;">
            En Home del Valle preparamos una opinión de valor personalizada con análisis de mercado,
            ajustes por las características de tu inmueble y un precio sugerido de salida.
        </p>
        <a href="{{ route('precios.opinion') }}"
           style="display:inline-block;background:#111827;color:#fff;padding:.8rem 2rem;border-radius:8px;font-weight:600;font-size:.9rem;text-decoration:none;">
            Quiero mi opinión de valor →
        </a>
    </div>
</section>

@endsection
