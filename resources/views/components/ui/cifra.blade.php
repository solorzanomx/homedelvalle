{{-- Cifra dentro de la franja (texto blanco). Con href se vuelve un botón que lleva a su lista.
     <x-ui.cifra etiqueta="Por cobrar" :valor="31794" prefijo="$" color="#fcd34d" :href="route(...)" /> --}}
@props(['etiqueta', 'valor' => 0, 'prefijo' => '', 'sufijo' => '', 'color' => '#fff', 'href' => null])
@if($href)<a href="{{ $href }}" class="ui-franja-cifra">@else<div class="ui-franja-cifra">@endif
    <div class="ui-lbl">{{ $etiqueta }}</div>
    <div class="ui-num sm {{ is_numeric($valor) ? '' : 'texto' }}" style="color:{{ $color }}" @unless(is_numeric($valor)) title="{{ $valor }}" @endunless>@if(is_numeric($valor))<x-ui.numero :valor="$valor" :prefijo="$prefijo" :sufijo="$sufijo" />@else{{ $valor }}@endif</div>
    @if($slot->isNotEmpty())<div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $slot }}</div>@endif
@if($href)</a>@else</div>@endif
