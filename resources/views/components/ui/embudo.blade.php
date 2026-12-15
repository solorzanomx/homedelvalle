{{-- Embudo que se angosta: % que pasa entre pasos y el más débil en rojo.
     <x-ui.embudo :pasos="[['Leads', 309], ['Contestaron', 22], …]" desde="#4f46e5" hasta="#6366f1" /> --}}
@props(['pasos' => [], 'desde' => '#4f46e5', 'hasta' => '#6366f1'])
@php
    $tope = max(1, (int) ($pasos[0][1] ?? 0));
    $tasas = [];
    foreach ($pasos as $i => [$n, $v]) { if ($i > 0) { $tasas[$i] = $pasos[$i - 1][1] ? $v / $pasos[$i - 1][1] : null; } }
    $peor = collect($tasas)->filter(fn ($t) => $t !== null)->sort()->keys()->first();
@endphp
<div {{ $attributes }}>
@foreach($pasos as $i => [$nombre, $n])
    @if($i > 0)
        <div class="ui-embudo-tasa"><x-ui.pildora :color="$i === $peor ? 'rojo' : null" style="font-size:.68rem;padding:.1rem .5rem">{{ $tasas[$i] !== null ? round($tasas[$i] * 100) . ' % pasa' : '—' }}@if($i === $peor) · aquí se pierde más @endif</x-ui.pildora></div>
    @endif
    <div class="ui-embudo-paso" style="width:{{ max(26, round($n / $tope * 100)) }}%;background:linear-gradient(90deg,{{ $desde }},{{ $hasta }})"><span>{{ $nombre }}</span><strong>{{ number_format($n) }}</strong></div>
@endforeach
</div>
