{{-- Contenedor base: esquinas redondas, sombra suave. <x-ui.tarjeta>…</x-ui.tarjeta> --}}
<div {{ $attributes->merge(['class' => 'ui-tarjeta']) }}>{{ $slot }}</div>
