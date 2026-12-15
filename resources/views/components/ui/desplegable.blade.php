{{-- «Ver de qué está hecho»: lista que se abre. <x-ui.desplegable titulo="Ver tratos"> <div class="ui-fila">…</div> </x-ui.desplegable> --}}
@props(['titulo' => 'Ver detalle', 'abierto' => false])
<details {{ $attributes }} @if($abierto) open @endif><summary class="ui-liga">{{ $titulo }}</summary>{{ $slot }}</details>
