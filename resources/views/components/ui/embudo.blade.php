{{-- Embudo que se angosta: % que pasa entre pasos y el más débil en rojo.
     <x-ui.embudo :pasos="[['Leads', 309], ['Contestaron', 22], …]" desde="#1d4ed8" hasta="#2563eb" /> --}}
@props(['pasos' => [], 'desde' => '#1d4ed8', 'hasta' => '#2563eb', 'minimo' => 5])
{{-- 2026-12-23: entre pasos dice «3 de 8 pasan» (con números chicos un % engaña) y solo marca «aquí se pierde más»
     cuando el paso anterior tiene al menos $minimo personas. --}}
@php
    $tope = max(1, (int) ($pasos[0][1] ?? 0));
    $tasas = [];
    foreach ($pasos as $i => [$n, $v]) { if ($i > 0) { $tasas[$i] = $pasos[$i - 1][1] ? $v / $pasos[$i - 1][1] : null; } }
    $peor = collect($tasas)->filter(fn ($t, $i) => $t !== null && $pasos[$i - 1][1] >= $minimo)->sort()->keys()->first();
@endphp
<div {{ $attributes }}>
@foreach($pasos as $i => [$nombre, $n])
    @if($i > 0)
        <div class="ui-embudo-tasa"><x-ui.pildora :color="$i === $peor ? 'rojo' : null" style="font-size:.68rem;padding:.1rem .5rem">{{ $tasas[$i] !== null ? number_format($n) . ' de ' . number_format($pasos[$i - 1][1]) . ' · ' . round($tasas[$i] * 100) . ' %' : '—' }}@if($i === $peor) · aquí se pierde más @endif</x-ui.pildora></div>
    @endif
    <div class="ui-embudo-paso" style="width:{{ max(26, round($n / $tope * 100)) }}%;background:linear-gradient(90deg,{{ $desde }},{{ $hasta }})"><span>{{ $nombre }}</span><strong>{{ number_format($n) }}</strong></div>
@endforeach
</div>
