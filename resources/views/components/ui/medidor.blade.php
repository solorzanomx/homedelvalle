{{-- Medidor semicircular (como velocímetro). Valor en horas por default; zonas verde/ámbar/rojo.
     <x-ui.medidor :valor="$horas" :escala="8" :verde="1" :ambar="4" texto="9 h" sub="mediana de primera respuesta" /> --}}
@props(['valor' => null, 'escala' => 8, 'verde' => 1, 'ambar' => 4, 'texto' => null, 'sub' => null])
@php
    $ang = $valor === null ? null : -90 + min(180, $valor / $escala * 180);
    $col = $valor === null ? 'var(--ui-tenue)' : ($valor <= $verde ? 'var(--ui-verde)' : ($valor <= $ambar ? 'var(--ui-ambar)' : 'var(--ui-rojo)'));
@endphp
<div {{ $attributes->merge(['class' => 'ui-tarjeta', 'style' => 'text-align:center']) }}>
    <svg viewBox="0 0 200 112" width="100%" style="max-width:230px">
        <path d="M20,100 A80,80 0 0,1 47.6,39.6" fill="none" stroke="var(--ui-verde)" stroke-width="15" stroke-linecap="round"/>
        <path d="M52,36 A80,80 0 0,1 148,36" fill="none" stroke="var(--ui-ambar)" stroke-width="15"/>
        <path d="M152.4,39.6 A80,80 0 0,1 180,100" fill="none" stroke="var(--ui-rojo)" stroke-width="15" stroke-linecap="round"/>
        @if($ang !== null)
        <g transform="rotate({{ $ang }} 100 100)"><line x1="100" y1="100" x2="100" y2="36" stroke="#0f172a" stroke-width="4" stroke-linecap="round"/></g>
        <circle cx="100" cy="100" r="7" fill="#0f172a"/>
        @endif
    </svg>
    <div class="ui-num" style="color:{{ $col }};margin-top:-.1rem">{{ $texto ?? '—' }}</div>
    @if($sub)<div class="ui-sub">{{ $sub }}</div>@endif
</div>
