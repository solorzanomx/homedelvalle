{{-- Anillo de avance (para la franja). marca = dónde deberías ir hoy (0–100), opcional.
     <x-ui.anillo :pct="46" :marca="96" texto="de la meta 2026" /> --}}
@props(['pct' => 0, 'marca' => null, 'texto' => null, 'tam' => 170, 'color' => '#34d399'])
@php $c = 2 * M_PI * 52; $pct = max(0, min(100, (float) $pct)); @endphp
<div style="position:relative;width:{{ $tam }}px;height:{{ $tam }}px;margin:0 auto">
    <svg viewBox="0 0 120 120" width="{{ $tam }}" height="{{ $tam }}" style="transform:rotate(-90deg)">
        <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="11"/>
        <circle cx="60" cy="60" r="52" fill="none" stroke="{{ $color }}" stroke-width="11" stroke-linecap="round" stroke-dasharray="{{ $c }}" stroke-dashoffset="{{ $c * (1 - $pct / 100) }}"/>
        @if($marca !== null)<circle cx="60" cy="60" r="52" fill="none" stroke="#fff" stroke-width="13" stroke-dasharray="1.6 {{ $c }}" stroke-dashoffset="{{ -$c * $marca / 100 }}" opacity=".9"/>@endif
    </svg>
    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff">
        <div style="font-size:2.1rem;font-weight:800;line-height:1;font-variant-numeric:tabular-nums"><x-ui.numero :valor="round($pct)" sufijo="%" /></div>
        @if($texto)<div style="font-size:.7rem;opacity:.75;margin-top:.25rem">{{ $texto }}</div>@endif
    </div>
</div>
