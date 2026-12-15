{{-- Barra apilada con leyenda. partes = [['nombre' => 'Contrato', 'valor' => 120000, 'color' => '#4338ca'], …]
     <x-ui.barra :partes="$partes" :leyenda="true" formato="$" /> --}}
@props(['partes' => [], 'leyenda' => true, 'formato' => '', 'alto' => 10])
@php $total = max(1, collect($partes)->sum('valor')); @endphp
<div class="ui-barra" style="height:{{ $alto }}px">
    @foreach($partes as $p)<div title="{{ $p['nombre'] }}: {{ $formato }}{{ number_format((float) $p['valor']) }}" style="width:{{ $p['valor'] / $total * 100 }}%;background:{{ $p['color'] }}"></div>@endforeach
</div>
@if($leyenda)
<div class="ui-leyenda">@foreach($partes as $p)<span><i style="background:{{ $p['color'] }}"></i>{{ $p['nombre'] }}@if(! empty($p['mostrar'])) · {{ $p['mostrar'] }}@endif</span>@endforeach</div>
@endif
