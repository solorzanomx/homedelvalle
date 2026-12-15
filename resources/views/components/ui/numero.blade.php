{{-- Número que cuenta hacia arriba. <x-ui.numero :valor="236000" prefijo="$" /> --}}
@props(['valor' => 0, 'prefijo' => '', 'sufijo' => ''])
<span data-count="{{ (float) $valor }}" data-prefijo="{{ $prefijo }}" data-sufijo="{{ $sufijo }}">{{ $prefijo }}{{ number_format((float) $valor, 0) }}{{ $sufijo }}</span>
@include('components.ui._contador')
