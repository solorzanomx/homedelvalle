{{-- Tarjeta de un número. color: verde (entró) · ambar (pendiente) · indigo (en camino) · rojo (alerta) · null.
     <x-ui.kpi etiqueta="Por cobrar" :valor="31794" prefijo="$" color="ambar" sub="ganado, no pagado"> …extra (barras, lista)… </x-ui.kpi>
     Si :valor es texto (ej. "9 h"), se muestra tal cual. --}}
@props(['etiqueta', 'valor' => 0, 'prefijo' => '', 'sufijo' => '', 'color' => null, 'sub' => null, 'href' => null, 'liga' => null])
<div {{ $attributes->merge(['class' => 'ui-tarjeta']) }}>
    <div class="ui-lbl">{{ $etiqueta }}</div>
    <div class="ui-num {{ $color ? 'ui-c-' . $color : '' }}">
        @if(is_numeric($valor))<x-ui.numero :valor="$valor" :prefijo="$prefijo" :sufijo="$sufijo" />@else{{ $valor }}@endif
    </div>
    {{ $slot }}
    @if($sub)<div class="ui-sub">{{ $sub }}</div>@endif
    @if($href)<a href="{{ $href }}" class="ui-liga">{{ $liga ?? 'Ver →' }}</a>@endif
</div>
