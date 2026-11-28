{{-- Análisis completo de "Analiza tu predio" (pantalla y reporte web). NUNCA pesos. --}}
@php
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : '—';
    $nivel = $a['nivel'] ?? 'sin_datos';
    $filas = array_filter([
        ['Zonificación', $a['clave'] ? $a['clave'] . ($a['niveles'] ? " · hasta {$a['niveles']} niveles, {$a['area_libre']}% de área libre" : '') : 'Por confirmar'],
        ['Terreno', $n($a['terreno']) . ' m²'],
        $a['desplante'] ? ['Superficie de desplante', $n($a['desplante']) . ' m²'] : null,
        ['m² que se pueden construir', $a['construible'] ? $n($a['construible']) . ' m²' : 'Por confirmar'],
        ['Departamentos que permite', $a['viviendas'] ? $a['viviendas'] . ' viviendas' : 'Por confirmar'],
        $a['m2_por_unidad'] ? ['Tamaño promedio por depto', 'unos ' . $n($a['m2_por_unidad']) . ' m² vendibles'] : null,
        $a['existente'] ? ['Construcción actual', $n($a['existente']) . ' m²' . ($a['anio'] ? ' (de ' . $a['anio'] . ')' : '')] : null,
        $a['multiplo'] ? ['Se podría construir', $a['multiplo'] . ' veces lo que hay hoy'] : null,
    ]);
@endphp
<div class="mt-5 divide-y divide-gray-100 rounded-xl border border-gray-100">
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
            @case('alto') Tu predio permite bastante más de lo que tiene construido hoy. Es el tipo de predio que buscan las constructoras: suelen pagar por lo que se puede construir, no por la casa. @break
            @case('medio') Tu predio permite construir más de lo que hay hoy. Puede interesarle a una constructora; depende del frente, la forma del terreno y la zona. @break
            @case('bajo') Lo que hay construido ya se acerca a lo que permite la zonificación. Probablemente vale más vendido como casa que como terreno. @break
            @case('condominio') En condominio, la venta como terreno necesita a todos los condóminos. Normalmente conviene venderlo como departamento o casa. @break
            @default Necesitamos revisar tu predio a mano para darte el análisis.
        @endswitch
    </p>
</div>
<p class="mt-3 text-xs text-gray-400">Datos informativos de SEDUVI y catastro de Benito Juárez. No sustituyen el Certificado Único de Zonificación. Departamentos según la densidad (Norma 11); m² vendibles al 80% de lo construible.</p>
