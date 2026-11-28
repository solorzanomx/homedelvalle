@extends('layouts.public')

@section('title', 'Análisis de tu predio · Home del Valle')

@section('meta')
    <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
@php
    $p = $submission->payload ?? [];
    $filas = array_filter([
        'Zonificación' => $p['zonificacion'] ?? null,
        'Terreno' => isset($p['terreno_m2']) ? $p['terreno_m2'] . ' m²' : null,
        'm² que se pueden construir' => isset($p['m2_construibles']) ? $p['m2_construibles'] . ' m²' : null,
        'Departamentos que permite' => isset($p['viviendas_permitidas']) ? $p['viviendas_permitidas'] . ' viviendas' : null,
        'Construcción actual' => isset($p['construccion_actual_m2']) ? $p['construccion_actual_m2'] . ' m²' . (isset($p['anio_construccion']) ? ' (de ' . $p['anio_construccion'] . ')' : '') : null,
        'Se podría construir' => isset($p['veces_lo_construido']) ? $p['veces_lo_construido'] . ' veces lo que hay hoy' : null,
    ]);
@endphp
<section class="py-14 bg-gray-50/60">
    <div class="mx-auto max-w-2xl px-4">
        <div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Análisis de tu predio · {{ $folio }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-gray-900">{{ $p['predio_direccion'] ?? $p['direccion_escrita'] ?? 'Tu predio' }}</h1>
            <p class="text-sm text-gray-500">{{ $p['predio_colonia'] ?? '' }}</p>

            @if($filas)
                <div class="mt-5 divide-y divide-gray-100 rounded-xl border border-gray-100">
                    @foreach($filas as $k => $v)
                        <div class="flex justify-between gap-4 px-4 py-3 text-sm">
                            <span class="text-gray-500">{{ $k }}</span>
                            <span class="font-semibold text-gray-900 text-right">{{ $v }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-4 rounded-xl bg-brand-50 px-4 py-3 text-sm font-bold text-brand-900">{{ $p['potencial'] ?? '' }}</p>
            @else
                <p class="mt-4 text-sm text-gray-600">Estamos revisando tu predio a mano con la cuenta catastral. Te escribimos con el análisis.</p>
            @endif

            @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="analiza_predio_reporte"
                   class="mt-6 flex items-center justify-center w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                    Quiero saber cuánto vale como terreno (WhatsApp)
                </a>
            @endif
            <p class="mt-4 text-xs text-gray-400">Datos informativos de SEDUVI y catastro de Benito Juárez. No sustituyen el Certificado Único de Zonificación.</p>
        </div>
    </div>
</section>
@endsection
