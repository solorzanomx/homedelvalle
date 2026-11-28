@extends('layouts.public')

@section('title', 'Análisis de tu predio · Home del Valle')

@section('meta')
    <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
@php
    // Reporte en línea = MISMO RESUMEN que el correo (la liga va en el correo y se puede reenviar).
    // El análisis completo solo se ve en pantalla al desbloquear. NUNCA pesos.
    $p = $submission->payload ?? [];
    $conPotencial = str_contains($p['potencial'] ?? '', 'alto') || str_contains($p['potencial'] ?? '', 'medio');
    $filas = array_filter([
        'Zonificación' => $p['zonificacion'] ?? null,
        'Departamentos (estimado)' => ($conPotencial && isset($p['viviendas_permitidas'])) ? 'hasta ' . $p['viviendas_permitidas'] : null,
        'Potencial' => $p['potencial'] ?? null,
    ]);
@endphp
<section class="py-14 bg-gray-50/60">
    <div class="mx-auto max-w-2xl px-4">
        <div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Home del Valle · {{ $folio }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Resumen de tu predio</h1>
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
                <p class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 leading-relaxed"><strong>Estimado preliminar</strong> con datos públicos de SEDUVI y catastro. Lo que tu predio permite de verdad depende del frente, la forma del terreno y sus restricciones: lo confirmamos en la revisión, sin costo.</p>
            @else
                <p class="mt-4 text-sm text-gray-600">Estamos revisando tu predio a mano con la cuenta catastral. Te escribimos con el análisis.</p>
            @endif

            @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="analiza_predio_reporte"
                   class="mt-6 flex items-center justify-center w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                    Quiero mi revisión por WhatsApp
                </a>
            @endif
            <p class="mt-4 text-xs text-gray-400">No sustituye el Certificado Único de Zonificación.</p>
        </div>
    </div>
</section>
@endsection
