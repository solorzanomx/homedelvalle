{{-- Análisis completo de "Analiza tu predio": SOLO en pantalla (el correo y el reporte en línea llevan el resumen).
     NUNCA pesos. Todo se presenta como ESTIMADO PRELIMINAR (decisión de Alejandro 2026-11-28: evitar expectativas infladas). --}}
@php
    // $usted: quien llega por la carta (QR) — la carta le habla de "usted" (2026-12-09)
    $su = ($usted ?? false) ? 'su' : 'tu';
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : '—';
    $nivel = $a['nivel'] ?? 'sin_datos';
    $filas = array_filter([
        ['Zonificación', $a['clave'] ? $a['clave'] . ($a['niveles'] ? " · hasta {$a['niveles']} niveles, {$a['area_libre']}% de área libre" : '') : 'Por confirmar'],
        ['Terreno', $n($a['terreno']) . ' m²'],
        $a['desplante'] ? ['Superficie de desplante', $n($a['desplante']) . ' m²'] : null,
        ['m² que se podrían construir (estimado)', $a['construible'] ? $n($a['construible']) . ' m²' : 'Por confirmar'],
        ['Departamentos (estimado)', $a['viviendas'] ? 'hasta ' . $a['viviendas'] . ' viviendas' : 'Por confirmar'],
        $a['m2_por_unidad'] ? ['Tamaño promedio por depto (estimado)', 'unos ' . $n($a['m2_por_unidad']) . ' m²'] : null,
        $a['existente'] ? ['Construcción registrada en catastro', $n($a['existente']) . ' m²' . ($a['anio'] ? ' (de ' . $a['anio'] . ')' : '')] : null,
        $a['multiplo'] ? ['Se podría construir', 'unas ' . $a['multiplo'] . ' veces lo que hay hoy'] : null,
    ]);
@endphp
<p class="mt-5 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 leading-relaxed"><strong>Estimado preliminar.</strong> Sale de la zonificación oficial (antes SEDUVI) y del catastro (2021). No considera frente, forma del terreno, restricciones ni normas que pueden subir o bajar lo permitido: eso lo confirmamos en la revisión de {{ $su }} predio.</p>
<div class="mt-3 divide-y divide-gray-100 rounded-xl border border-gray-100">
    @foreach($filas as [$k, $v])
        <div class="flex justify-between gap-4 px-4 py-3 text-sm">
            <span class="text-gray-500">{{ $k }}</span>
            <span class="font-semibold text-gray-900 text-right">{{ $v }}</span>
        </div>
    @endforeach
</div>
<div class="mt-4 rounded-xl px-4 py-3 text-sm {{ $nivel === 'alto' ? 'bg-emerald-50 text-emerald-900' : ($nivel === 'medio' ? 'bg-amber-50 text-amber-900' : 'bg-gray-50 text-gray-700') }}">
    <p class="font-bold">{{ \App\Support\AnalisisPredio::etiquetaNivel($nivel) }}</p>
    <p class="mt-1">
        @switch($nivel)
            @case('alto') Según estos datos, {{ $su }} predio permitiría bastante más de lo que tiene construido hoy. Es el tipo de predio que buscan las constructoras: suelen pagar por lo que se puede construir, no por la casa. @break
            @case('medio') Según estos datos, {{ $su }} predio permitiría construir más de lo que hay hoy. Puede interesarle a una constructora; depende del frente, la forma del terreno y la zona. @break
            @case('bajo') Lo que hay construido ya se acerca a lo que permite la zonificación. Probablemente vale más vendido como casa que como terreno. @break
            @case('condominio') En condominio, la venta como terreno necesita a todos los condóminos. Normalmente conviene venderlo como departamento o casa. @break
            @default Necesitamos revisar {{ $su }} predio a mano para {{ ($usted ?? false) ? 'darle' : 'darte' }} el análisis.
        @endswitch
    </p>
</div>
<p class="mt-3 text-xs text-gray-400">No sustituye el Certificado Único de Zonificación. Departamentos según la densidad de la zonificación (Norma 11); tamaño por depto con el 80% de lo construible como área vendible.</p>
