@extends('layouts.public')

@section('title', 'Panorama de valor de tu casa · Home del Valle')

@section('meta')
    <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
{{-- Panorama de valor (App\Support\PanoramaValor, 2026-12-17): rango AMPLIO con datos públicos; no es la opinión de valor, es el
     gancho para pedirla. Nunca nombrar portales; cifras solo aquí (nunca en el chat). --}}
@php $fmt = fn ($n) => '$' . number_format((float) $n); @endphp
<section class="py-14 bg-gray-50/60">
    <div class="mx-auto max-w-2xl px-4">
        <div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Home del Valle · {{ $ref }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Panorama de valor de tu casa</h1>

            @if($d)
                <p class="text-sm text-gray-500">{{ $d['colonia'] }}</p>

                <div style="margin-top:20px;border-radius:14px;background:#0d1d35;color:#fff;padding:20px 22px;text-align:center;">
                    <div style="font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#93c5fd;">Rango amplio de valor como casa</div>
                    <div style="font-size:28px;font-weight:800;margin-top:6px;">{{ $fmt($d['bajo']) }} – {{ $fmt($d['alto']) }}</div>
                    <div style="font-size:12px;color:rgba(255,255,255,.7);margin-top:4px;">En términos de cierre, con lo que hoy se ofrece en tu zona.</div>
                </div>

                <p class="mt-5 text-sm font-bold text-gray-900">Lo que ya sabemos de tu casa (según catastro)</p>
                <div class="mt-2 divide-y divide-gray-100 rounded-xl border border-gray-100">
                    @foreach(array_filter([
                        'Construcción' => number_format($d['m2']) . ' m²',
                        'Terreno' => $d['terreno'] ? number_format($d['terreno']) . ' m²' : null,
                        'Año de construcción' => $d['anio'],
                        'Zonificación' => $d['zonificacion'],
                    ]) as $k => $v)
                        <div class="flex justify-between gap-4 px-4 py-3 text-sm"><span class="text-gray-500">{{ $k }}</span><span class="font-semibold text-gray-900 text-right">{{ $v }}</span></div>
                    @endforeach
                </div>

                <p class="mt-5 text-sm font-bold text-gray-900">Qué la mueve dentro del rango</p>
                <ul style="margin:6px 0 0;padding-left:18px;font-size:14px;color:#4b5563;line-height:1.6;">
                    <li>El estado de la casa y si está remodelada.</li>
                    <li>Recámaras, baños y estacionamiento.</li>
                    <li>El frente, la luz y la calle (tranquila o con tráfico).</li>
                </ul>

                <div style="margin-top:18px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;padding:14px 16px;font-size:14px;color:#1e3a8a;line-height:1.5;">
                    <strong>Catastro registra {{ number_format($d['m2']) }} m² de construcción.</strong> Si tu casa tiene más metros, ampliaciones o remodelación, el valor sube. Mándanos recámaras, baños, cómo está y unas fotos, y te preparamos tu <strong>opinión de valor específica</strong>, sin costo. O la vemos juntos en 30 minutos.
                </div>
            @else
                <p class="mt-4 text-sm text-gray-600">Para tu casa preferimos revisarlo con más datos: con unas fotos y los metros te preparamos tu opinión de valor, sin costo.</p>
            @endif

            @if($wa)
                <a href="{{ $wa }}" target="_blank" rel="noopener" data-track-location="panorama_valor"
                   class="mt-6 flex items-center justify-center w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                    Quiero mi opinión de valor específica
                </a>
            @endif
            <p class="mt-4 text-xs text-gray-400">Panorama general con datos públicos (catastro) y precios publicados del Observatorio de Precios de Home del Valle. No es una opinión de valor ni un avalúo.</p>
        </div>
    </div>
</section>
@endsection
