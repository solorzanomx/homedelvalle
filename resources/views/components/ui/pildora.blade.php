{{-- Píldora de estado. <x-ui.pildora color="verde">Cobrada</x-ui.pildora>  (verde · ambar · indigo · rojo · null) --}}
@props(['color' => null])
<span {{ $attributes->merge(['class' => 'ui-pildora ' . ($color ?? '')]) }}>{{ $slot }}</span>
