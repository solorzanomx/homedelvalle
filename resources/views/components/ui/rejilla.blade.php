{{-- Rejilla que se acomoda sola. <x-ui.rejilla min="230px" gap=".9rem">…tarjetas…</x-ui.rejilla>
     (No pasar style=: pisaría el ancho mínimo. Usa min y gap.) --}}
@props(['min' => '230px', 'gap' => '.9rem'])
<div {{ $attributes->except('style')->merge(['class' => 'ui-rejilla']) }} style="--ui-min:{{ $min }};gap:{{ $gap }};{{ $attributes->get('style') }}">{{ $slot }}</div>
