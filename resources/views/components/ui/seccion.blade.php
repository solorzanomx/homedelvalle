{{-- Título de sección con su pregunta. <x-ui.seccion titulo="💰 Dinero" ayuda="¿cuánto gano y cuánto viene?" /> --}}
@props(['titulo', 'ayuda' => null])
<div {{ $attributes->merge(['class' => 'ui-seccion']) }}>{{ $titulo }} @if($ayuda)<small>{{ $ayuda }}</small>@endif</div>
