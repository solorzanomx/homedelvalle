{{-- Aviso con borde de color. <x-ui.aviso color="rojo">⚠ Falta capturar… <a href="…">Capturar →</a></x-ui.aviso> --}}
@props(['color' => 'ambar'])
<div {{ $attributes->merge(['class' => 'ui-aviso ' . $color]) }}>{{ $slot }}</div>
