{{-- Cifra dentro de la franja (texto blanco). <x-ui.cifra etiqueta="Por cobrar" :valor="31794" prefijo="$" color="#fcd34d" /> --}}
@props(['etiqueta', 'valor' => 0, 'prefijo' => '', 'sufijo' => '', 'color' => '#fff'])
<div class="ui-franja-cifra">
    <div class="ui-lbl">{{ $etiqueta }}</div>
    <div class="ui-num sm" style="color:{{ $color }}"><x-ui.numero :valor="$valor" :prefijo="$prefijo" :sufijo="$sufijo" /></div>
    @if($slot->isNotEmpty())<div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $slot }}</div>@endif
</div>
