@extends('layouts.public')

@section('title', 'Análisis de tu predio · Home del Valle')

@section('meta')
    <meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
@php
    // Reporte en línea (2026-12-21, lead 386: «no contiene mucha información»): es una liga personal firmada, así que
    // trae el análisis COMPLETO que vio en pantalla, sin dirección exacta. NUNCA pesos.
    $p = $submission->payload ?? [];
    $conPotencial = str_contains($p['potencial'] ?? '', 'alto') || str_contains($p['potencial'] ?? '', 'medio');
    $nivelesP = preg_match('#(\d+)\s*/\s*(\d+)#', (string) ($p['zonificacion'] ?? ''), $mz) ? [(int) $mz[1], (int) $mz[2]] : null;
    $veces = isset($p['veces_lo_construido']) ? (float) str_replace(',', '', (string) $p['veces_lo_construido']) : null;
    $filas = array_filter([
        'Zonificación' => $p['zonificacion'] ?? null,
        'Lo que permite' => $nivelesP ? "hasta {$nivelesP[0]} niveles, {$nivelesP[1]} % de área libre" : null,
        'Terreno' => ! empty($p['terreno_m2']) ? $p['terreno_m2'] . ' m²' : null,
        'Construcción que permite (estimado)' => ($conPotencial && ! empty($p['m2_construibles'])) ? $p['m2_construibles'] . ' m²' : null,
        'Construcción actual (catastro)' => ! empty($p['construccion_actual_m2']) ? $p['construccion_actual_m2'] . ' m²' . (! empty($p['anio_construccion']) ? ', de ' . (int) $p['anio_construccion'] : '') : null,
        'Frente a lo construido hoy' => ($conPotencial && $veces && $veces >= 1.5) ? 'se podría construir ' . $p['veces_lo_construido'] . ' veces lo que hay' : null,
        'Departamentos (estimado)' => ($conPotencial && isset($p['viviendas_permitidas'])) ? 'hasta ' . $p['viviendas_permitidas'] : null,
        'Potencial' => $p['potencial'] ?? null,
    ]);
@endphp
<section class="py-14 bg-gray-50/60">
    <div class="mx-auto max-w-2xl px-4">
        <div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Home del Valle · {{ $folio }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Análisis de tu predio</h1>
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
                <p class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 leading-relaxed"><strong>Estimado preliminar</strong> con la zonificación oficial (antes SEDUVI) y el catastro. Lo que tu predio permite de verdad depende del frente, la forma del terreno y sus restricciones: lo confirmamos en la revisión, sin costo.</p>
            @else
                <p class="mt-4 text-sm text-gray-600">Estamos revisando tu predio a mano con la cuenta catastral. Te escribimos con el análisis.</p>
            @endif

            {{-- ¿Qué sigue? (2026-12-17): los pasos que va a vivir, sin pesos; y otro camino para quien no quiere escribir --}}
            @php $asesorP = \App\Support\AnalizaPredioSeguimiento::asesor($submission); @endphp
            <div style="margin-top:22px;">
                <p class="text-sm font-bold text-gray-900">¿Qué sigue?</p>
                @foreach([
                    ['Platicamos', 'Te llamamos o nos escribes por WhatsApp' . ($asesorP ? ' (te atiende ' . $asesorP . ')' : '') . '. Lo vemos por llamada, videollamada o en persona, como prefieras.'],
                    ['Revisión de tu predio', 'Confirmamos lo que permite construir (frente, forma del terreno y restricciones): en una visita de 30 minutos o, si estás lejos, por videollamada con unas fotos.'],
                    ['Tus números y tus opciones', 'Te entregamos cuánto vale como casa y cuánto como terreno, y tus caminos: venderla así, de contado a una constructora o a cambio de departamentos.'],
                ] as $i => [$t, $d])
                <div style="display:flex;gap:12px;margin-top:12px;">
                    <div style="width:26px;height:26px;border-radius:50%;background:#1d4ed8;color:#fff;font-weight:700;font-size:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">{{ $i + 1 }}</div>
                    <div><p class="text-sm font-semibold text-gray-900">{{ $t }}</p><p class="text-sm text-gray-500">{{ $d }}</p></div>
                </div>
                @endforeach
                <p class="mt-3 text-xs text-gray-500">Sin costo y sin compromiso. Tú decides si seguimos.</p>
            </div>

            @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="analiza_predio_reporte"
                   class="mt-6 flex items-center justify-center w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                    Quiero mi revisión por WhatsApp
                </a>
            @endif

            @if(session('predio_llamada'))
                <p style="margin-top:12px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;padding:12px 16px;font-size:14px;color:#1e3a8a;">✓ Listo. {{ $asesorP ? $asesorP . ' te llama' : 'Te llamamos' }} {{ session('predio_llamada') === 'a cualquier hora' ? 'hoy' : 'hoy ' . session('predio_llamada') }} al número que nos dejaste.</p>
            @else
                <form method="POST" action="{{ URL::signedRoute('landing.analiza-predio.llamar', $submission) }}" data-form-name="analiza_predio_llamar" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:center;">
                    @csrf
                    <span class="text-sm text-gray-600">¿Prefieres que te llamemos?</span>
                    <select name="turno" style="font-size:16px;padding:6px 10px;border:1px solid #d1d5db;border-radius:10px;background:#fff;">
                        <option value="cualquiera">Cuando puedan</option>
                        <option value="manana">En la mañana</option>
                        <option value="tarde">En la tarde</option>
                    </select>
                    <button type="submit" style="font-size:14px;font-weight:700;padding:8px 14px;border-radius:10px;border:1.5px solid #1d4ed8;color:#1d4ed8;background:#fff;cursor:pointer;">Llámenme</button>
                </form>
                <div style="margin-top:6px;text-align:center;"><x-public.aviso-corto /></div>
            @endif
            <p class="mt-4 text-xs text-gray-400">No sustituye el Certificado Único de Zonificación.</p>
        </div>
    </div>
</section>
@endsection
